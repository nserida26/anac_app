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
 * Listes paginées des demandes SMA et SLA : périmètre de chaque circuit, filtres
 * en base et pagination serveur (aucun DataTable).
 */
class DemandesSecTest extends TestCase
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

    private function demande(string $nom, array $attributs = [], bool $annoter = true): Demande
    {
        $demandeur = Demandeur::forceCreate([
            'np' => $nom, 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);

        $demande = Demande::forceCreate(array_merge([
            'demandeur_id' => $demandeur->id, 'code' => 'SEC-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test',
            'type_demande_id' => CircuitDemandeService::TYPES_SMA[0],
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'En cours',
        ], $attributs));
        EtatDemande::forceCreate([
            'demande_id' => $demande->id, 'demandeur_cree_demande' => true, 'pel_annoter' => $annoter,
        ]);

        return $demande;
    }

    public function test_la_liste_sma_ne_contient_que_le_circuit_sma(): void
    {
        $sma = $this->compte('sma');
        $incluse = $this->demande('Zz Circuit Sma Incluse');
        $nonAnnotee = $this->demande('Zz Circuit Sma Non Annotee', [], false);
        $autreType = $this->demande('Zz Circuit Sma Autre Type', ['type_demande_id' => 2]);
        // Une autre demande de licence, annotée par le PEL, ne relève pas de la SMA.
        $delivrance = $this->demande('Zz Circuit Sma Delivrance', ['type_demande_id' => 1]);

        $this->en($sma)->get(route('sma.demandes', ['search' => 'Zz Circuit Sma']))->assertOk()
            ->assertSee($incluse->code)
            ->assertDontSee($nonAnnotee->code)
            ->assertDontSee($autreType->code)
            ->assertDontSee($delivrance->code)
            ->assertSee('demandesSecFiltersModal', false)
            // Un seul type dans le circuit : le filtre de type n'a plus d'objet côté SMA.
            ->assertDontSee('filter_demande_type', false)
            ->assertDontSee('dataTables', false)
            // Le placeholder est bien traduit (pas de directive brute dans l'attribut).
            ->assertSee(__('trans.recherche_demande_placeholder'))
            ->assertDontSee('trans.recherche_demande_placeholder', false);
    }

    public function test_les_filtres_statut_et_type_portent_sur_la_liste(): void
    {
        $sma = $this->compte('sma');
        $attente = $this->demande('Zz Sec Filtre Attente');
        $validee = $this->demande('Zz Sec Filtre Validee');
        $validee->etatDemande->update(['sm_valider' => true]);

        $this->en($sma)->get(route('sma.demandes', ['search' => 'Zz Sec Filtre', 'statut' => 'a_traiter']))->assertOk()
            ->assertSee($attente->code)->assertDontSee($validee->code);
        $this->en($sma)->get(route('sma.demandes', ['search' => 'Zz Sec Filtre', 'statut' => 'validee']))->assertOk()
            ->assertSee($validee->code)->assertDontSee($attente->code);
        $this->en($sma)->get(route('sma.demandes', ['search' => 'Zz Sec Filtre', 'type' => 99]))->assertOk()
            ->assertDontSee($attente->code);
    }

    public function test_la_pagination_est_serveur(): void
    {
        $sma = $this->compte('sma');
        for ($i = 1; $i <= 12; $i++) {
            $this->demande('Zz Sec Pagination');
        }

        $page10 = $this->en($sma)->get(route('sma.demandes', ['search' => 'Zz Sec Pagination', 'per_page' => 10]))
            ->assertOk()->assertSee('anac-pagination-bar', false)->getContent();
        $this->assertSame(10, substr_count($page10, 'anac-code'), 'Dix lignes par page.');

        $page25 = $this->en($sma)->get(route('sma.demandes', ['search' => 'Zz Sec Pagination', 'per_page' => 25]))
            ->assertOk()->getContent();
        $this->assertSame(12, substr_count($page25, 'anac-code'), 'Douze lignes sur une page de 25.');
    }

    public function test_la_liste_sla_exclut_les_visites_medicales(): void
    {
        $sla = $this->compte('sla');
        $licence = $this->demande('Zz Sla Licence', ['type_demande_id' => 1]);
        $visite = $this->demande('Zz Sla Visite', ['type_demande_id' => Demande::TYPE_VISITE_MEDICALE]);

        $this->en($sla)->get(route('sla.demandes', ['search' => 'Zz Sla']))->assertOk()
            ->assertSee($licence->code)
            ->assertDontSee($visite->code)
            ->assertSee('demandesSecFiltersModal', false);
    }

    public function test_les_listes_sont_reservees_a_leur_service(): void
    {
        $this->en($this->compte('sma'))->get(route('sla.demandes'))->assertForbidden();
        $this->en($this->compte('sla'))->get(route('sma.demandes'))->assertForbidden();
        $this->en($this->compte('user'))->get(route('sma.demandes'))->assertForbidden();
    }
}
