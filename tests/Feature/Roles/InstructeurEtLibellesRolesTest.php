<?php

namespace Tests\Feature\Roles;

use App\Models\CentreFormation;
use App\Models\Demandeur;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Cahier SGDLA, lot 1 : libellés des rôles, rôle « instructeur » (personne physique
 * ayant les fonctionnalités d'un centre de formation, sans instructeurs ni examinateurs).
 */
class InstructeurEtLibellesRolesTest extends TestCase
{
    use DatabaseTransactions;

    private function compte(?string $role = null): User
    {
        $user = User::forceCreate([
            'email' => ($role ?: 'compte') . '.' . uniqid() . '@example.invalid',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        if ($role) {
            $user->assignRole($role);
        }

        return $user;
    }

    private function titulaire(?User $compte = null): Demandeur
    {
        return Demandeur::forceCreate([
            'np' => 'Instructeur Test', 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne',
            'user_id' => optional($compte ?: $this->compte('user'))->id,
        ]);
    }

    /** Change d'acteur : AuthenticateSession déconnecte si la session vient d'un autre compte. */
    private function en(User $user): self
    {
        return $this->flushSession()->actingAs($user);
    }

    private function basculer(Demandeur $demandeur, bool $agree)
    {
        return $this->en($this->compte('admin'))
            ->patchJson(route('demandeurs.toggle-status', $demandeur), ['field' => 'is_instructeur', 'value' => $agree]);
    }

    public function test_les_roles_ont_des_libelles_metier(): void
    {
        app()->setLocale('fr');

        $this->assertSame('Examinateur médical', Roles::libelle('examinateur'));
        $this->assertSame('Examinateur des centres de formation', Roles::libelle('examinateur_centre'));
        $this->assertSame('Examinateur ANAC', Roles::libelle('examinateur_anac'));
        $this->assertSame('Instructeur', Roles::libelle('instructeur'));
        $this->assertSame('role_inconnu', Roles::libelle('role_inconnu'), 'Un rôle sans libellé garde son nom technique.');
    }

    public function test_l_agrement_donne_le_role_et_un_espace_instructeur_sur_le_meme_compte(): void
    {
        $demandeur = $this->titulaire();

        $this->basculer($demandeur, true)->assertOk()->assertJson(['success' => true]);

        $compte = $demandeur->user->fresh();
        $this->assertTrue($compte->hasRole('instructeur'));
        $this->assertTrue($compte->hasRole('user'), 'Le compte titulaire est conservé.');
        $this->assertTrue($demandeur->fresh()->estInstructeur());
        $this->assertSame(CentreFormation::TYPE_INSTRUCTEUR, $compte->centreFormation->type);
    }

    public function test_un_compte_de_centre_de_formation_ne_peut_pas_etre_agree_instructeur(): void
    {
        $compte = $this->compte('centre');
        CentreFormation::create(['libelle' => 'Centre Test', 'user_id' => $compte->id]);
        $demandeur = $this->titulaire($compte);

        $this->basculer($demandeur, true)->assertStatus(422)->assertJson(['success' => false]);
        $this->assertFalse($compte->fresh()->hasRole('instructeur'));
    }

    public function test_l_instructeur_accede_a_l_espace_centre_sans_instructeurs_ni_examinateurs(): void
    {
        $demandeur = $this->titulaire();
        $this->basculer($demandeur, true)->assertOk();
        $instructeur = $demandeur->user->fresh();

        $this->en($instructeur)->get(route('centre.index'))->assertOk()->assertSee('Espace instructeur');
        $this->en($instructeur)->get(route('centre.instructeurs'))->assertNotFound();
        $this->en($instructeur)->get(route('centre.examinateurs'))->assertNotFound();
    }

    public function test_un_centre_de_formation_garde_ses_instructeurs_et_examinateurs(): void
    {
        $centre = $this->compte('centre');
        CentreFormation::create(['libelle' => 'Centre Test', 'user_id' => $centre->id]);

        $this->en($centre)->get(route('centre.instructeurs'))->assertOk();
        $this->en($centre)->get(route('centre.examinateurs'))->assertOk();
    }

    public function test_le_retrait_de_l_agrement_ferme_l_espace_mais_conserve_les_donnees(): void
    {
        $demandeur = $this->titulaire();
        $this->basculer($demandeur, true)->assertOk();
        $this->basculer($demandeur, false)->assertOk();

        $compte = $demandeur->user->fresh();
        $this->assertFalse($compte->hasRole('instructeur'));
        $this->assertNotNull($compte->centreFormation, 'L\'espace et ses formations sont conservés.');
        $this->en($compte)->get(route('centre.index'))->assertForbidden();
    }
}
