<?php

namespace Tests\Feature\Sec;

use App\Models\Demandeur;
use App\Models\ExamenMedical;
use App\Models\Examinateur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Le rapport médical (et celui de l'évaluateur) est un document confidentiel :
 * l'évaluateur médical de l'ANAC et l'auteur l'ouvrent, la SMA ne consulte que l'attestation.
 */
class ConfidentialiteRapportMedicalTest extends TestCase
{
    use DatabaseTransactions;

    private User $auteur;

    private ExamenMedical $examen;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(ExamenMedical::DISQUE);

        $this->auteur = $this->compte('examinateur');
        $titulaire = Demandeur::forceCreate([
            'np' => 'Titulaire Confidentiel', 'date_naissance' => '1990-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);
        $examinateur = Examinateur::forceCreate(['np' => 'Dr Auteur', 'user_id' => $this->auteur->id, 'statut_validation' => 'valide']);

        $fichiers = [
            'rapport' => 'examens_medicaux/rapports/r.pdf',
            'attestation' => 'examens_medicaux/attestations/a.pdf',
            'rapport_evaluateur' => 'examens_medicaux/evaluateur/e.pdf',
        ];
        foreach ($fichiers as $chemin) {
            Storage::disk(ExamenMedical::DISQUE)->put($chemin, '%PDF-1.4 test');
        }

        $this->examen = ExamenMedical::forceCreate($fichiers + [
            'demandeur_id' => $titulaire->id, 'examinateur_id' => $examinateur->id,
            'date_examen' => now()->subDays(2)->toDateString(), 'validite' => 12, 'aptitude' => 'Apte',
            'valider_examinateur' => true, 'valider_evaluateur' => true,
            'avis_evaluateur' => 'reserve', 'validite_evaluateur' => 6,
            'observations_evaluateur' => 'Observation visible par la SMA',
        ]);
    }

    private function compte(string $role): User
    {
        $user = User::forceCreate([
            'email' => $role . '.' . uniqid() . '@example.invalid',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function document(User $user, string $document)
    {
        return $this->flushSession()->actingAs($user)
            ->get(route('examens-medicaux.document', ['examen' => $this->examen, 'document' => $document]));
    }

    private function lien(string $document): string
    {
        return route('examens-medicaux.document', ['examen' => $this->examen, 'document' => $document]);
    }

    public function test_la_sma_n_ouvre_que_l_attestation(): void
    {
        $sma = $this->compte('sma');

        $this->document($sma, 'rapport')->assertForbidden();
        $this->document($sma, 'rapport_evaluateur')->assertForbidden();
        $this->document($sma, 'attestation')->assertOk();
    }

    public function test_l_evaluateur_et_l_auteur_ouvrent_tous_les_documents(): void
    {
        $evaluateur = $this->compte('evaluateur');

        foreach (ExamenMedical::DOCUMENTS as $document) {
            $this->document($evaluateur, $document)->assertOk();
            $this->document($this->auteur, $document)->assertOk();
        }
    }

    public function test_avant_transmission_seul_l_auteur_ouvre_les_documents(): void
    {
        $this->examen->update(['valider_examinateur' => false]);
        $evaluateur = $this->compte('evaluateur');
        $sma = $this->compte('sma');

        foreach (ExamenMedical::DOCUMENTS as $document) {
            $this->document($evaluateur, $document)->assertForbidden();
            $this->document($sma, $document)->assertForbidden();
            $this->document($this->auteur, $document)->assertOk();
        }
    }

    public function test_l_ecran_sma_n_affiche_que_l_attestation_et_garde_les_observations(): void
    {
        $this->flushSession()->actingAs($this->compte('sma'))
            ->get(route('sma.examen.show', $this->examen))
            ->assertOk()
            ->assertSee($this->lien('attestation'), false)
            ->assertDontSee($this->lien('rapport'), false)
            ->assertDontSee($this->lien('rapport_evaluateur'), false)
            ->assertSee('Observation visible par la SMA');
    }

    public function test_l_ecran_evaluateur_porte_la_mention_document_confidentiel(): void
    {
        $this->flushSession()->actingAs($this->compte('evaluateur'))
            ->get(route('evaluateur.show', $this->examen))
            ->assertOk()
            ->assertSee($this->lien('rapport'), false)
            ->assertSee($this->lien('rapport_evaluateur'), false)
            ->assertSee(__('trans.document_confidentiel'));
    }
}
