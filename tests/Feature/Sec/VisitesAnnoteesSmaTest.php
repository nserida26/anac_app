<?php

namespace Tests\Feature\Sec;

use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\ImputationDemande;
use App\Models\TypeLicence;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Section « Visites annotées » de l'espace SMA : les visites médicales que le PEL
 * a annotées à la section (imputation `sma` ou ancien circuit `pel_annoter`),
 * avec filtres et annotation vers un évaluateur.
 */
class VisitesAnnoteesSmaTest extends TestCase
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

    private function titulaire(string $nom): Demandeur
    {
        return Demandeur::forceCreate([
            'np' => $nom, 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);
    }

    /** Visite médicale de l'ancien circuit : annotée par le PEL, sans imputation. */
    private function visiteAnnoteeAuPel(Demandeur $titulaire, bool $validee = false): Demande
    {
        $demande = Demande::forceCreate([
            'demandeur_id' => $titulaire->id, 'code' => 'SMA-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => Demande::TYPE_VISITE_MEDICALE,
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'En cours',
        ]);
        EtatDemande::forceCreate([
            'demande_id' => $demande->id, 'demandeur_cree_demande' => true,
            'pel_annoter' => true, 'sm_valider' => $validee,
        ]);

        return $demande;
    }

    /** Visite réannotée par le PEL à un évaluateur : elle quitte la section. */
    private function visiteAnnoteeAEvaluateur(Demandeur $titulaire, User $sma): Demande
    {
        $demande = $this->visiteAnnoteeAuPel($titulaire);
        ImputationDemande::create([
            'demande_id' => $demande->id, 'auteur_id' => $sma->id, 'role_auteur' => ImputationDemande::ROLE_PEL,
            'type' => ImputationDemande::VERS_EVALUATEUR, 'destinataire_id' => $this->compte('evaluateur')->id,
            'active' => true,
        ]);

        return $demande;
    }

    public function test_la_sma_voit_les_visites_annotees_au_pel_et_seulement_celles_qui_lui_reviennent(): void
    {
        $sma = $this->compte('sma');
        $visible = $this->visiteAnnoteeAuPel($this->titulaire('Titulaire Sma Visible'));
        $partie = $this->visiteAnnoteeAEvaluateur($this->titulaire('Titulaire Sma Partie'), $sma);

        $this->en($sma)->get(route('sma.visites-annotees'))->assertOk()
            ->assertSee($visible->code)
            ->assertDontSee($partie->code)
            ->assertSee('visitesAnnoteesFiltersModal', false)
            // Le bouton « Annoter » de la SMA n'offre que la destination évaluateur.
            ->assertSee('js-imputer', false)
            ->assertSee('data-choix="evaluateur"', false);
    }

    public function test_les_filtres_statut_et_recherche_portent_sur_les_visites_annotees(): void
    {
        $sma = $this->compte('sma');
        $attente = $this->visiteAnnoteeAuPel($this->titulaire('Zz Sma Filtre Attente'));
        $validee = $this->visiteAnnoteeAuPel($this->titulaire('Zz Sma Filtre Validee'), true);

        $this->en($sma)->get(route('sma.visites-annotees', ['statut' => 'a_traiter']))->assertOk()
            ->assertSee($attente->code)->assertDontSee($validee->code);
        $this->en($sma)->get(route('sma.visites-annotees', ['statut' => 'validee']))->assertOk()
            ->assertSee($validee->code)->assertDontSee($attente->code);
        $this->en($sma)->get(route('sma.visites-annotees', ['search' => 'Zz Sma Filtre']))->assertOk()
            ->assertSee($attente->code)->assertSee($validee->code);
        $this->en($sma)->get(route('sma.visites-annotees', ['search' => 'Titulaire Absent']))->assertOk()
            ->assertDontSee($attente->code);
    }

    public function test_la_section_est_reservee_a_la_sma(): void
    {
        $this->visiteAnnoteeAuPel($this->titulaire('Titulaire Sma Acces'));

        $this->en($this->compte('sma'))->get(route('sma.visites-annotees'))->assertOk();
        $this->en($this->compte('evaluateur'))->get(route('sma.visites-annotees'))->assertForbidden();
        $this->en($this->compte('sla'))->get(route('sma.visites-annotees'))->assertForbidden();
    }
}
