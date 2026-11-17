<?php

namespace Tests\Feature\Sec;

use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\TypeLicence;
use App\Models\User;
use App\Services\CircuitDemandeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Tableaux de bord SMA et SLA : cartes d'indicateurs uniquement, les listes sont
 * sur des pages séparées (plus aucun DataTable sur le tableau de bord).
 */
class TableauDeBordSmaSlaTest extends TestCase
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

    private function demande(array $attributs = []): Demande
    {
        $demandeur = Demandeur::forceCreate([
            'np' => 'Titulaire Bord ' . uniqid(), 'date_naissance' => '1985-01-01',
            'lieu_naissance' => 'Nouakchott', 'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne',
            'user_id' => $this->compte('user')->id,
        ]);

        $demande = Demande::forceCreate(array_merge([
            'demandeur_id' => $demandeur->id, 'code' => 'BORD-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test',
            'type_demande_id' => CircuitDemandeService::TYPES_SMA[0],
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'En cours',
        ], $attributs));
        EtatDemande::forceCreate(['demande_id' => $demande->id, 'demandeur_cree_demande' => true, 'pel_annoter' => true]);

        return $demande;
    }

    public function test_la_sma_a_sept_cartes_et_plus_aucun_tableau(): void
    {
        $this->demande();

        $reponse = $this->en($this->compte('sma'))->get(route('sma'))->assertOk()
            ->assertSee('anac-kpi--amber', false)
            ->assertSee('anac-kpi--blue', false)
            ->assertSee(route('sma.demandes', ['statut' => 'a_traiter']))
            ->assertSee(route('sma.demandes', ['statut' => 'validee']))
            ->assertSee(route('sma.examens', ['statut' => 'a_valider']))
            ->assertSee(route('sma.examens', ['statut' => 'valide']))
            // Indicateurs de retard et de production.
            ->assertSee('anac-kpi--red', false)
            ->assertSee(__('trans.rapports_en_retard'))
            ->assertSee(route('sma.examens', ['statut' => 'a_valider', 'retard' => 1]))
            ->assertSee(__('trans.rapports_traites_ce_mois'))
            ->assertSee(__('trans.demandes_validees_ce_mois'))
            // Plus de DataTable sur le tableau de bord.
            ->assertDontSee('id="demandes"', false)
            ->assertDontSee('id="exams"', false)
            ->assertDontSee('dataTables', false);

        $this->assertSame(7, substr_count($reponse->getContent(), 'anac-kpi__value'), 'Sept cartes attendues.');
    }

    public function test_la_sla_a_deux_cartes_et_sa_propre_liste(): void
    {
        $reponse = $this->en($this->compte('sla'))->get(route('sla'))->assertOk()
            ->assertSee('anac-kpi--amber', false)
            ->assertSee(route('sla.demandes', ['statut' => 'a_traiter']))
            ->assertSee(route('sla.demandes', ['statut' => 'validee']))
            ->assertDontSee(route('sma.examens'), false)
            ->assertDontSee(__('trans.rapports_en_retard'))
            ->assertDontSee('dataTables', false);

        $this->assertSame(2, substr_count($reponse->getContent(), 'anac-kpi__value'), 'Deux cartes attendues.');
    }

    public function test_un_admin_accede_aux_listes_depuis_les_deux_tableaux_de_bord(): void
    {
        $admin = $this->compte('admin');
        $this->demande();

        // Tableau de bord SMA : cartes SMA, listes SMA accessibles.
        $this->en($admin)->get(route('sma'))->assertOk()
            ->assertSee(route('sma.demandes', ['statut' => 'a_traiter']))
            ->assertSee(route('sma.examens', ['statut' => 'a_valider']));
        $this->en($admin)->get(route('sma.demandes'))->assertOk();
        $this->en($admin)->get(route('sma.examens'))->assertOk();

        // Tableau de bord SLA : l'admin bascule sur les cartes SLA, pas sur celles de la SMA.
        $this->en($admin)->get(route('sla'))->assertOk()
            ->assertSee(route('sla.demandes', ['statut' => 'a_traiter']))
            ->assertDontSee(__('trans.rapports_a_valider'));
        $this->en($admin)->get(route('sla.demandes'))->assertOk();
    }

    public function test_les_tableaux_de_bord_sont_reserves_aux_services(): void
    {
        $this->en($this->compte('user'))->get(route('sma'))->assertForbidden();
        $this->en($this->compte('evaluateur'))->get(route('sla'))->assertForbidden();
    }
}
