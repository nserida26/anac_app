<?php

namespace Tests\Feature\Licence;

use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\TypeLicence;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Auth\CreeComptes;
use Tests\TestCase;

/**
 * Imprimer une demande qui n'a pas encore de licence : message clair, jamais d'erreur 500.
 */
class ImpressionSansLicenceTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    private function demandeSansLicence(User $titulaire): Demande
    {
        $demandeur = Demandeur::forceCreate([
            'np' => 'Test', 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $titulaire->id,
        ]);
        $demande = Demande::forceCreate([
            'demandeur_id' => $demandeur->id, 'code' => 'IMP-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => 1,
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'Valider',
        ]);
        EtatDemande::forceCreate(['demande_id' => $demande->id, 'demandeur_cree_demande' => true]);

        return $demande;
    }

    /** @dataProvider impressions */
    public function test_une_demande_sans_licence_renvoie_a_la_liste_avec_un_message(string $role, string $route, string $liste): void
    {
        $compte = $this->compte($role);
        $demande = $this->demandeSansLicence($role === 'user' ? $compte : $this->compte());

        $this->actingAs($compte);

        // Deux ouvertures directes de suite : l'impression ne se redirige pas vers elle-même.
        foreach ([1, 2] as $ouverture) {
            $this->get(route($route, $demande->id))
                ->assertRedirect(route($liste))
                ->assertSessionHas('error', "La licence n'est pas encore valide.");
        }
        $this->get(route($liste))->assertOk()->assertSee("La licence n'est pas encore valide.");
    }

    /** @dataProvider impressions */
    public function test_une_demande_inexistante_renvoie_une_404(string $role, string $route): void
    {
        $this->actingAs($this->compte($role))->get(route($route, 999999999))->assertNotFound();
    }

    public function impressions(): array
    {
        return [
            'licence (admin)' => ['admin', 'licences.imprimer', 'licences'],
            'authentification (admin)' => ['admin', 'authentifications.imprimer', 'licences'],
            'licence (agent)' => ['agent', 'agent.imprimer', 'agent'],
            'authentification (titulaire)' => ['user', 'user.imprimer', 'user.licences.index'],
        ];
    }

    /** @dataProvider actionsAdmin */
    public function test_une_action_admin_sur_une_demande_inexistante_renvoie_une_404(string $action): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        app()->call([app(\App\Http\Controllers\AdminController::class), $action], ['id' => 999999999]);
    }

    public function actionsAdmin(): array
    {
        return [['show'], ['imprimerCarte'], ['annoterDemande'], ['signer'], ['valider']];
    }
}
