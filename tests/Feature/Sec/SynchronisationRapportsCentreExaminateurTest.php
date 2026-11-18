<?php

namespace Tests\Feature\Sec;

use App\Models\CentreMedical;
use App\Models\Demandeur;
use App\Models\ExamenMedical;
use App\Models\Examinateur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Les rapports médicaux sont partagés entre un examinateur (avec compte) et le centre
 * d'expertise auquel l'ANAC l'a rattaché : chacun voit, en lecture seule, ceux saisis par l'autre.
 */
class SynchronisationRapportsCentreExaminateurTest extends TestCase
{
    use DatabaseTransactions;

    private CentreMedical $centre;

    private Examinateur $examinateur;

    private Demandeur $titulaire;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(ExamenMedical::DISQUE);

        $this->centre = $this->centre('Clinique Test');
        $this->examinateur = $this->examinateurAvecCompte($this->centre);
        $this->titulaire = Demandeur::forceCreate([
            'np' => 'Titulaire Synchro', 'date_naissance' => '1990-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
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

    private function centre(string $libelle): CentreMedical
    {
        return CentreMedical::create(['libelle' => $libelle . ' ' . uniqid(), 'user_id' => $this->compte('centre_medical')->id]);
    }

    /** Examinateur avec compte, rattaché au centre par l'ANAC. */
    private function examinateurAvecCompte(?CentreMedical $centre): Examinateur
    {
        return Examinateur::forceCreate([
            'np' => 'Dr Synchro ' . uniqid(), 'user_id' => $this->compte('examinateur')->id,
            'centre_medical_id' => optional($centre)->id, 'statut_validation' => 'valide',
        ]);
    }

    /** Rapport saisi par l'examinateur lui-même (sans centre) ou par le centre en son nom. */
    private function rapport(?CentreMedical $saisiPar = null): ExamenMedical
    {
        foreach (['r.pdf', 'a.pdf'] as $fichier) {
            Storage::disk(ExamenMedical::DISQUE)->put($fichier, '%PDF-1.4 test');
        }

        return ExamenMedical::forceCreate([
            'demandeur_id' => $this->titulaire->id, 'examinateur_id' => $this->examinateur->id,
            'centre_medical_id' => optional($saisiPar)->id, 'date_examen' => now()->subDay()->toDateString(),
            'validite' => 12, 'aptitude' => 'Apte', 'rapport' => 'r.pdf', 'attestation' => 'a.pdf',
        ]);
    }

    private function en(User $user): self
    {
        return $this->flushSession()->actingAs($user);
    }

    private function lienRapport(ExamenMedical $examen): string
    {
        return route('examens-medicaux.document', ['examen' => $examen, 'document' => 'rapport']);
    }

    public function test_un_rapport_de_l_examinateur_apparait_chez_son_centre_en_lecture_seule(): void
    {
        $examen = $this->rapport();
        $centre = $this->centre->user;

        $this->en($centre)->get(route('centre_medical.examens'))->assertOk()
            ->assertSee(route('centre_medical.examens.show', $examen), false)
            ->assertSee(__('trans.saisi_par_examinateur'), false)
            ->assertDontSee(route('centre_medical.examens.edit', $examen), false);

        $this->en($centre)->get(route('centre_medical.examens.show', $examen))->assertOk();
        $this->en($centre)->get($this->lienRapport($examen))->assertOk();   // rapport confidentiel compris

        $this->en($centre)->get(route('centre_medical.examens.edit', $examen))->assertForbidden();
        $this->en($centre)->patch(route('centre_medical.examens.transmettre', $examen))->assertForbidden();
        $this->en($centre)->delete(route('centre_medical.examens.destroy', $examen))->assertForbidden();
        $this->assertFalse($examen->fresh()->valider_examinateur);
    }

    public function test_un_rapport_saisi_par_le_centre_apparait_chez_l_examinateur_en_lecture_seule(): void
    {
        $this->en($this->centre->user)->get(route('centre_medical.examens.create'))->assertOk()
            ->assertSee($this->examinateur->np);

        $this->en($this->centre->user)->post(route('centre_medical.examens.store'), [
            'demandeur_id' => $this->titulaire->id, 'examinateur_id' => $this->examinateur->id,
            'date_examen' => now()->subDay()->toDateString(), 'validite' => 12, 'aptitude' => 'Apte',
            'rapport' => UploadedFile::fake()->create('rapport.pdf', 20, 'application/pdf'),
            'attestation' => UploadedFile::fake()->create('attestation.pdf', 20, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect(route('centre_medical.examens'));

        $examen = ExamenMedical::where('examinateur_id', $this->examinateur->id)->latest('id')->firstOrFail();
        $this->assertSame($this->centre->id, (int) $examen->centre_medical_id);
        $compte = $this->examinateur->user;

        $this->en($compte)->get(route('examinateur'))->assertOk()
            ->assertSee(route('examinateur.show', $examen), false)
            ->assertSee(__('trans.saisi_par_centre', ['centre' => $this->centre->libelle]))
            ->assertDontSee(route('examinateur.edit', $examen), false);

        $this->en($compte)->get(route('examinateur.show', $examen))->assertOk();
        $this->en($compte)->get($this->lienRapport($examen))->assertOk();

        $this->en($compte)->get(route('examinateur.edit', $examen))->assertForbidden();
        $this->en($compte)->patch(route('examinateur.valider', $examen))->assertForbidden();
        $this->en($compte)->delete(route('examinateur.destroy', $examen))->assertForbidden();
    }

    public function test_apres_detachement_le_centre_ne_voit_plus_que_ses_propres_rapports(): void
    {
        $saisiParExaminateur = $this->rapport();
        $saisiParCentre = $this->rapport($this->centre);

        $this->examinateur->update(['centre_medical_id' => null]);

        $this->en($this->centre->user)->get(route('centre_medical.examens'))->assertOk()
            ->assertSee(route('centre_medical.examens.show', $saisiParCentre), false)
            ->assertDontSee(route('centre_medical.examens.show', $saisiParExaminateur), false);
        $this->en($this->centre->user)->get(route('centre_medical.examens.show', $saisiParExaminateur))->assertForbidden();

        // L'examinateur garde tous les rapports de sa fiche.
        $this->en($this->examinateur->user)->get(route('examinateur'))->assertOk()
            ->assertSee(route('examinateur.show', $saisiParExaminateur), false)
            ->assertSee(route('examinateur.show', $saisiParCentre), false);
    }

    public function test_un_autre_centre_et_un_autre_examinateur_ne_voient_rien(): void
    {
        $saisiParExaminateur = $this->rapport();
        $saisiParCentre = $this->rapport($this->centre);
        $autreCentre = $this->centre('Autre centre')->user;
        $autreExaminateur = $this->examinateurAvecCompte($this->centre)->user;   // même centre, autre fiche

        $this->en($autreCentre)->get(route('centre_medical.examens'))->assertOk()
            ->assertDontSee(route('centre_medical.examens.show', $saisiParExaminateur), false)
            ->assertDontSee(route('centre_medical.examens.show', $saisiParCentre), false);
        $this->en($autreCentre)->get($this->lienRapport($saisiParExaminateur))->assertForbidden();

        $this->en($autreExaminateur)->get(route('examinateur'))->assertOk()
            ->assertDontSee(route('examinateur.show', $saisiParExaminateur), false)
            ->assertDontSee(route('examinateur.show', $saisiParCentre), false);
        $this->en($autreExaminateur)->get($this->lienRapport($saisiParCentre))->assertForbidden();
    }

    public function test_la_sma_garde_ses_droits_habituels(): void
    {
        $examen = $this->rapport($this->centre);
        $examen->update(['valider_examinateur' => true]);
        $sma = $this->compte('sma');

        $this->en($sma)->get($this->lienRapport($examen))->assertForbidden();
        $this->en($sma)->get(route('examens-medicaux.document', ['examen' => $examen, 'document' => 'attestation']))->assertOk();
    }
}
