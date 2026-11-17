<?php

namespace Tests\Feature\Sec;

use App\Models\Demandeur;
use App\Models\ExamenMedical;
use App\Models\Examinateur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Liste paginée des rapports médicaux transmis, réservée à la SMA.
 */
class ExamensSmaTest extends TestCase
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

    private function rapport(string $nom, string $date, bool $valideSma = false): ExamenMedical
    {
        $demandeur = Demandeur::forceCreate([
            'np' => $nom, 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);
        $examinateur = Examinateur::forceCreate([
            'np' => 'Dr Examen Test', 'user_id' => $this->compte('examinateur')->id, 'statut_validation' => 'valide',
        ]);

        return ExamenMedical::forceCreate([
            'demandeur_id' => $demandeur->id, 'examinateur_id' => $examinateur->id, 'date_examen' => $date,
            'validite' => 12, 'aptitude' => 'Apte', 'rapport' => 'r.pdf', 'attestation' => 'a.pdf',
            'valider_examinateur' => true, 'valider_sma' => $valideSma,
        ]);
    }

    public function test_la_sma_voit_les_rapports_transmis_et_les_filtre(): void
    {
        $sma = $this->compte('sma');
        $attente = $this->rapport('Zz Rapport Sma Attente', '2026-01-15');
        $valide = $this->rapport('Zz Rapport Sma Valide', '2026-02-15', true);

        $this->en($sma)->get(route('sma.examens', ['search' => 'Zz Rapport Sma']))->assertOk()
            ->assertSee($attente->demandeur->np)
            ->assertSee($valide->demandeur->np)
            ->assertSee('examensSmaFiltersModal', false)
            ->assertSee('anac-action--hint', false)
            ->assertDontSee('dataTables', false);

        $this->en($sma)->get(route('sma.examens', ['search' => 'Zz Rapport Sma', 'statut' => 'a_valider']))
            ->assertOk()->assertSee($attente->demandeur->np)->assertDontSee($valide->demandeur->np);
        $this->en($sma)->get(route('sma.examens', ['search' => 'Zz Rapport Sma', 'statut' => 'valide']))
            ->assertOk()->assertSee($valide->demandeur->np)->assertDontSee($attente->demandeur->np);
    }

    public function test_le_filtre_retard_ne_garde_que_les_rapports_hors_delai(): void
    {
        $sma = $this->compte('sma');
        $ancien = $this->rapport('Zz Retard Ancien', today()->subDays(30)->toDateString());
        $recent = $this->rapport('Zz Retard Recent', today()->subDays(2)->toDateString());

        $this->en($sma)->get(route('sma.examens', ['search' => 'Zz Retard', 'retard' => 1]))->assertOk()
            ->assertSee($ancien->demandeur->np)
            ->assertDontSee($recent->demandeur->np);

        $this->en($sma)->get(route('sma.examens', ['search' => 'Zz Retard']))->assertOk()
            ->assertSee($ancien->demandeur->np)
            ->assertSee($recent->demandeur->np);
    }

    public function test_la_liste_est_reservee_a_la_sma(): void
    {
        $this->en($this->compte('sma'))->get(route('sma.examens'))->assertOk();
        $this->en($this->compte('sla'))->get(route('sma.examens'))->assertForbidden();
        $this->en($this->compte('evaluateur'))->get(route('sma.examens'))->assertForbidden();
    }
}
