<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\Feature\Auth\CreeComptes;
use Tests\TestCase;

/**
 * Comptes et rôles : l'administrateur les gère, le DG et le DSV les consultent.
 */
class GestionComptesReserveeTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function directions(): array
    {
        return ['DG' => ['dg'], 'DSV' => ['dsv']];
    }

    /** @dataProvider directions */
    public function test_une_direction_ne_modifie_ni_les_comptes_ni_les_roles(string $role): void
    {
        $direction = $this->compte($role);
        $cible = $this->compte('admin');
        $roleCible = Role::findByName('sma', 'web');
        $this->actingAs($direction);

        $this->put(route('users.update', $direction), ['email' => $direction->email, 'roles' => [$role, 'admin']])->assertForbidden();
        $this->post(route('users.assign-roles', $direction), ['roles' => ['admin']])->assertForbidden();
        $this->put(route('users.update', $cible), ['email' => 'pris@example.invalid', 'roles' => ['admin']])->assertForbidden();
        $this->post(route('users.store'), ['email' => 'n@example.invalid'])->assertForbidden();
        $this->post(route('users.reset-password', $cible))->assertForbidden();
        $this->post(route('users.resend-verification', $cible))->assertForbidden();
        $this->delete(route('users.destroy', $cible))->assertForbidden();
        $this->patch(route('users.desactiver', $cible))->assertForbidden();
        $this->patch(route('users.reactiver', $cible))->assertForbidden();
        $this->post(route('roles.store'), ['name' => 'nouveau'])->assertForbidden();
        $this->put(route('roles.update', $roleCible), ['name' => 'autre'])->assertForbidden();
        $this->delete(route('roles.destroy', $roleCible))->assertForbidden();

        $this->assertFalse($direction->fresh()->hasRole('admin'));
        $this->assertSame($cible->email, $cible->fresh()->email);
        $this->assertNotNull(Role::where('name', 'sma')->first());
    }

    /** @dataProvider directions */
    public function test_une_direction_consulte_les_listes_sans_actions(string $role): void
    {
        $this->actingAs($this->compte($role));

        $this->get(route('users.index'))->assertOk()
            ->assertDontSee('createUserModal"', false)->assertDontSee('data-action=', false);
        $this->get(route('roles.index'))->assertOk()
            ->assertDontSee('createRecordModal"', false)->assertDontSee('data-action=', false);
    }

    public function test_l_administrateur_garde_toutes_les_actions(): void
    {
        $this->actingAs($this->compte('admin'));

        $this->get(route('users.index'))->assertOk()
            ->assertSee('id="createUserModal"', false)->assertSee('id="editUserModal"', false)
            ->assertSee('id="resetUserPasswordModal"', false)->assertSee('id="deleteUserModal"', false)
            ->assertSee('js-edit-user', false)->assertSee('js-reset-password"', false);
        $this->get(route('roles.index'))->assertOk()
            ->assertSee('id="createRecordModal"', false)->assertSee('id="editRecordModal"', false)
            ->assertSee('id="roleFiltersModal"', false)->assertSee('id="deleteRecordModal"', false);

        $this->post(route('roles.store'), ['name' => 'role-test'])->assertRedirect(route('roles.index'));
        $this->assertNotNull(Role::where('name', 'role-test')->first());
    }

    /** @dataProvider rolesRefuses */
    public function test_des_roles_invalides_ne_changent_rien(array $roles, string $erreur): void
    {
        $user = $this->compte('sma');
        $this->actingAs($this->compte('admin'));

        $this->put(route('users.update', $user), ['email' => 'autre.' . uniqid() . '@example.invalid'] + $roles)
            ->assertSessionHasErrors($erreur);
        $this->post(route('users.assign-roles', $user), $roles)->assertSessionHasErrors($erreur);

        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertTrue($user->fresh()->hasRole('sma'));
    }

    public function rolesRefuses(): array
    {
        return [
            'rôle inconnu' => [['roles' => ['inconnu']], 'roles.0'],
            'aucun rôle' => [[], 'roles'],
        ];
    }

    public function test_un_compte_n_est_pas_cree_avec_un_role_inconnu(): void
    {
        $email = 'cree.' . uniqid() . '@example.invalid';

        $this->actingAs($this->compte('admin'))->post(route('users.store'), [
            'email' => $email, 'password' => 'Secret-123', 'password_confirmation' => 'Secret-123', 'roles' => ['inconnu'],
        ])->assertSessionHasErrors('roles.0');

        $this->assertFalse(User::where('email', $email)->exists());
    }

    public function test_la_validation_globale_d_une_demande_n_existe_plus(): void
    {
        $this->assertFalse(Route::has('approve.all.states'));
        $this->actingAs($this->compte('admin'))->post('/fr/admin/approve-all/1')->assertNotFound();
    }
}
