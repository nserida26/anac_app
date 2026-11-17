<?php

namespace Tests\Feature\Evaluateur;

use App\Models\Demandeur;
use App\Models\ExamenMedical;
use App\Models\Examinateur;
use App\Models\User;
use App\Services\RapportsTransmisService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Indicateurs du tableau de bord de l'évaluateur : rapports en retard d'avis et
 * production du mois, plus le filtre « en attente depuis plus de 15 jours ».
 */
class DashboardEvaluateurStatsTest extends TestCase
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

    private function en(User $user): self
    {
        return $this->flushSession()->actingAs($user);
    }

    private function rapport(string $nom, string $date, bool $avisRendu = false): ExamenMedical
    {
        $demandeur = Demandeur::forceCreate([
            'np' => $nom, 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);
        $examinateur = Examinateur::forceCreate([
            'np' => 'Dr Stats Test', 'user_id' => $this->compte('examinateur')->id, 'statut_validation' => 'valide',
        ]);

        return ExamenMedical::forceCreate([
            'demandeur_id' => $demandeur->id, 'examinateur_id' => $examinateur->id, 'date_examen' => $date,
            'validite' => 12, 'aptitude' => 'Apte', 'rapport' => 'r.pdf', 'attestation' => 'a.pdf',
            'valider_examinateur' => true, 'valider_evaluateur' => $avisRendu, 'valider_sma' => false,
        ]);
    }

    public function test_le_tableau_de_bord_expose_le_retard_et_la_production_du_mois(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $ancien = $this->rapport(
            'Zz Stats Retard Ancien',
            today()->subDays(RapportsTransmisService::DELAI_AVIS_JOURS + 10)->toDateString()
        );
        $recent = $this->rapport('Zz Stats Retard Recent', today()->subDays(2)->toDateString());

        $this->en($evaluateur)->get(route('evaluateur'))->assertOk()
            ->assertSee('anac-kpi--red', false)
            ->assertSee(__('trans.rapports_en_retard'))
            ->assertSee(__('trans.rapports_traites_ce_mois'))
            ->assertSee(route('evaluateur.rapports.index', ['onglet' => 'a_traiter', 'retard' => 1]));

        $this->assertSame(
            1,
            app(RapportsTransmisService::class)->compterEnRetard() >= 1 ? 1 : 0,
            'Le rapport ancien doit compter comme en retard.'
        );

        // Le filtre ne garde que les rapports hors délai.
        $this->en($evaluateur)
            ->get(route('evaluateur.rapports.index', ['search' => 'Zz Stats Retard', 'retard' => 1]))->assertOk()
            ->assertSee($ancien->demandeur->np)
            ->assertDontSee($recent->demandeur->np);

        // Sans le filtre, les deux rapports sont visibles.
        $this->en($evaluateur)
            ->get(route('evaluateur.rapports.index', ['search' => 'Zz Stats Retard']))->assertOk()
            ->assertSee($ancien->demandeur->np)
            ->assertSee($recent->demandeur->np);
    }

    public function test_les_rapports_valides_ce_mois_sont_comptes(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $rapport = $this->rapport('Zz Stats Mois', today()->subDays(1)->toDateString(), true);
        $rapport->update(['valider_sma' => true, 'updated_at' => now()]);

        $this->assertGreaterThanOrEqual(
            1,
            app(RapportsTransmisService::class)->compterValidesCeMois(),
            'Un rapport validé ce mois doit être compté.'
        );

        $this->en($evaluateur)->get(route('evaluateur'))->assertOk()
            ->assertSee(__('trans.rapports_traites_ce_mois'));
    }
}
