<?php

namespace Tests\Feature\Evaluateur;

use App\Models\Demandeur;
use App\Models\ExamenMedical;
use App\Models\Examinateur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Non-régression (cahier SGDLA, point 3) : l'évaluateur médical valide les visites
 * transmises par les centres médicaux et les examinateurs médicaux sans erreur.
 */
class ValidationRapportMedicalTest extends TestCase
{
    use DatabaseTransactions;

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

    private function rapportTransmis(): ExamenMedical
    {
        $titulaire = Demandeur::forceCreate([
            'np' => 'Titulaire Test', 'date_naissance' => '1990-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);
        $examinateur = Examinateur::forceCreate(['np' => 'Dr Examinateur', 'user_id' => $this->compte('examinateur')->id, 'statut_validation' => 'valide']);

        return ExamenMedical::forceCreate([
            'demandeur_id' => $titulaire->id, 'examinateur_id' => $examinateur->id,
            'date_examen' => now()->subDays(2)->toDateString(), 'validite' => 12, 'aptitude' => 'Apte',
            'rapport' => 'examens_medicaux/rapports/r.pdf', 'attestation' => 'examens_medicaux/attestations/a.pdf',
            'valider_examinateur' => true,
        ]);
    }

    /** Cas du serveur : un compte « evaluateur » créé sans fiche évaluateur. */
    public function test_un_evaluateur_sans_fiche_peut_donner_son_avis_puis_valider(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $examen = $this->rapportTransmis();

        $this->actingAs($evaluateur)
            ->post(route('evaluateur.avis', $examen), ['avis_evaluateur' => 'valide'])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $examen->refresh();
        $this->assertSame('valide', $examen->avis_evaluateur);
        $this->assertNotNull($examen->evaluateur_id, 'La fiche évaluateur doit être rattachée au rapport.');
        $this->assertSame(12, (int) $examen->validite_evaluateur, 'La validité reste celle de l\'examinateur.');

        $this->actingAs($evaluateur)
            ->patch(route('evaluateur.valider', ['table' => 'examens_medicaux', 'id' => $examen->id]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($examen->fresh()->valider_evaluateur);
    }

    public function test_valider_sans_avis_renvoie_un_message_et_non_une_page_d_erreur(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $examen = $this->rapportTransmis();

        $this->actingAs($evaluateur)
            ->patch(route('evaluateur.valider', ['table' => 'examens_medicaux', 'id' => $examen->id]))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertFalse($examen->fresh()->valider_evaluateur);
    }

    public function test_un_rapport_deja_valide_renvoie_un_message_et_non_une_page_d_erreur(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $examen = $this->rapportTransmis();
        $examen->update(['avis_evaluateur' => 'valide', 'validite_evaluateur' => 12, 'valider_evaluateur' => true]);

        $this->actingAs($evaluateur)
            ->post(route('evaluateur.avis', $examen), ['avis_evaluateur' => 'reserve', 'observations_evaluateur' => 'x'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('valide', $examen->fresh()->avis_evaluateur);
    }

    public function test_une_reserve_sans_observations_est_refusee(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $examen = $this->rapportTransmis();

        $this->actingAs($evaluateur)
            ->post(route('evaluateur.avis', $examen), ['avis_evaluateur' => 'reserve'])
            ->assertSessionHasErrors('observations_evaluateur');

        $this->assertNull($examen->fresh()->avis_evaluateur);
    }
}
