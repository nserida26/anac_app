<?php

namespace Tests\Feature\Admin;

use App\Models\Activity;
use App\Models\Compagnie;
use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\TypeLicence;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use App\Services\CompteService;
use App\Services\ImputationDemandeService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\Feature\Auth\CreeComptes;
use Tests\TestCase;

/**
 * Bloquer un compte sans perdre ses dossiers, et ne jamais perdre l'accès administrateur.
 */
class DesactivationCompteTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function demande(User $titulaire, ?User $evaluateur = null): Demande
    {
        $demandeur = Demandeur::forceCreate([
            'np' => 'Test', 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $titulaire->id,
        ]);

        return Demande::forceCreate([
            'demandeur_id' => $demandeur->id, 'evaluateur_id' => optional($evaluateur)->id, 'code' => 'DES-' . uniqid(),
            'date' => now()->toDateString(), 'description' => 'test', 'nom_responsable' => 'test',
            'type_demande_id' => 1, 'type_licence_id' => TypeLicence::min('id'), 'status' => 'Valider',
        ]);
    }

    private function nouvelleSession(): void
    {
        auth()->logout();
        $this->flushSession();
    }

    public function test_un_compte_desactive_ne_se_connecte_plus_puis_retrouve_son_acces(): void
    {
        $admin = $this->compte('admin');
        $user = $this->compte('sma');
        $this->actingAs($admin)->patch(route('users.desactiver', $user))->assertSessionHas('success');
        $this->assertTrue($user->fresh()->estDesactive());
        $this->get(route('users.index', ['q' => $user->email]))->assertSee(__('trans.user_status_disabled'));

        $this->nouvelleSession();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-123']);
        $this->get('/fr/sec/sma')->assertRedirect(route('login'))
            ->assertSessionHas('error', __('auth.compte_desactive'));
        $this->assertGuest();
        $this->get(route('login'))->assertOk()->assertSee(__('auth.compte_desactive'));

        $this->nouvelleSession();
        $this->actingAs($admin)->patch(route('users.reactiver', $user))->assertSessionHas('success');

        $this->nouvelleSession();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-123']);
        $this->get('/fr/sec/sma')->assertOk();
    }

    public function test_une_session_deja_ouverte_est_fermee(): void
    {
        $user = $this->compte('sma');
        $this->actingAs($user)->get('/fr/sec/sma')->assertOk();

        app(CompteService::class)->desactiver($user);

        $this->getJson('/fr/sec/sma')->assertUnauthorized()->assertJson(['message' => __('auth.compte_desactive')]);
        $this->assertGuest();
    }

    public function test_l_api_des_agents_est_fermee(): void
    {
        $agent = $this->compte('agent');
        $agent->createToken('API Token');

        app(CompteService::class)->desactiver($agent);

        $this->assertSame(0, $agent->tokens()->count());
        $this->postJson('/api/login', ['email' => $agent->email, 'password' => 'secret-123'])
            ->assertForbidden()->assertJsonMissing(['token']);
    }

    public function test_une_compagnie_desactivee_perd_l_acces_aux_comptes_ouverts_en_son_nom(): void
    {
        $compagnie = $this->compte('compagnie');
        $session = ['original_compagnie_user' => $compagnie->id];
        $titulaire = $this->compte();

        $this->actingAs($titulaire)->withSession($session)->getJson(route('user.autorisations.index'))->assertOk();
        app(CompteService::class)->desactiver($compagnie);
        $this->getJson(route('user.autorisations.index'))->assertUnauthorized();
    }

    public function test_une_compagnie_n_ouvre_pas_un_compte_desactive(): void
    {
        $compte = $this->compte('compagnie');
        $compagnie = Compagnie::forceCreate(['nom_entreprise' => 'Compagnie test', 'adresse' => 'Nouakchott', 'panier' => 0, 'user_id' => $compte->id]);
        $titulaire = $this->compte();
        $this->demande($titulaire)->demandeur->forceFill(['compagnie_id' => $compagnie->id])->save();

        $nom = collect(Route::getRoutes())->first(fn ($r) => substr($r->getActionName(), -12) === '@loginAsUser')->getName();
        $lien = \URL::temporarySignedRoute($nom, now()->addHour(), ['user' => $titulaire->id]);

        $this->actingAs($compte)->get($lien)->assertRedirect(route('user'));
        $this->assertAuthenticatedAs($titulaire);

        app(CompteService::class)->desactiver($titulaire);
        $this->nouvelleSession();
        $this->actingAs($compte)->get($lien)->assertForbidden();
        $this->assertAuthenticatedAs($compte);
    }

    public function test_un_evaluateur_desactive_n_est_plus_imputable(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $ids = fn () => app(ImputationDemandeService::class)->evaluateurs()->pluck('id');
        $this->assertContains($evaluateur->id, $ids());

        app(CompteService::class)->desactiver($evaluateur);

        $this->assertNotContains($evaluateur->id, $ids());
    }

    public function test_un_compte_avec_des_dossiers_ne_se_supprime_pas(): void
    {
        $titulaire = $this->compte();
        $evaluateur = $this->compte('evaluateur');
        $demande = $this->demande($titulaire, $evaluateur);
        $this->actingAs($this->compte('admin'));

        foreach ([$titulaire, $evaluateur] as $compte) {
            $this->delete(route('users.destroy', $compte))
                ->assertSessionHas('error', __('trans.user_has_data', ['email' => $compte->email]));
            $this->assertNotNull($compte->fresh());
        }
        $this->assertNotNull($demande->fresh());

        $vide = $this->compte('sma');
        $this->delete(route('users.destroy', $vide))->assertSessionHas('success');
        $this->assertNull($vide->fresh());
    }

    public function test_un_administrateur_ne_perd_pas_son_propre_acces(): void
    {
        $admin = $this->compte('admin');
        $this->actingAs($admin);

        $this->patch(route('users.desactiver', $admin))->assertSessionHas('error', __('trans.user_self_blocked'));
        $this->delete(route('users.destroy', $admin))->assertSessionHas('error', __('trans.user_self_blocked'));
        $this->put(route('users.update', $admin), ['email' => 'x' . $admin->email, 'roles' => ['user']])
            ->assertSessionHas('error', __('trans.user_self_admin'));
        $this->post(route('users.assign-roles', $admin), ['roles' => ['user']])
            ->assertSessionHas('error', __('trans.user_self_admin'));

        $apres = $admin->fresh();
        $this->assertSame($admin->email, $apres->email);
        $this->assertTrue($apres->hasRole('admin'));
        $this->assertFalse($apres->estDesactive());
        $this->get(route('users.index', ['q' => $admin->email]))->assertOk()
            ->assertDontSee(route('users.desactiver', $admin))->assertDontSee('btn anac-action anac-action--red js-delete-user', false);
    }

    public function test_les_roles_de_l_application_ne_changent_pas(): void
    {
        $this->actingAs($this->compte('admin'));
        $admin = Role::findByName('admin', 'web');

        $this->delete(route('roles.destroy', $admin))->assertSessionHas('error', __('trans.role_systeme'));
        $this->put(route('roles.update', $admin), ['name' => 'autre'])->assertSessionHas('error', __('trans.role_systeme'));
        $this->assertSame('admin', $admin->fresh()->name);

        $libre = Role::create(['name' => 'role-libre']);
        $this->put(route('roles.update', $libre), ['name' => 'role-renomme'])->assertSessionMissing('error');
        $this->assertSame('role-renomme', $libre->fresh()->name);
        $this->get(route('roles.index', ['q' => 'role-renomme']))->assertOk()->assertSee('js-delete-record"', false);
        $this->delete(route('roles.destroy', $libre))->assertSessionMissing('error');
        $this->assertNull(Role::where('name', 'role-renomme')->first());
    }

    public function test_tous_les_roles_des_routes_sont_proteges(): void
    {
        $roles = collect(Route::getRoutes())->flatMap(fn ($route) => $route->gatherMiddleware())
            ->filter(fn ($m) => is_string($m) && strpos($m, 'role:') === 0)
            ->flatMap(fn ($m) => explode('|', substr($m, 5)))->unique();

        $this->assertContains('admin', $roles);
        foreach ($roles as $role) {
            $this->assertTrue(Roles::estSysteme($role), "Le rôle {$role} n'a pas de libellé dans lang/roles.php");
        }
    }

    public function test_les_messages_et_le_mot_de_passe_a_la_creation(): void
    {
        $this->actingAs($this->compte('admin'));
        $champs = ['email' => 'n' . uniqid() . '@example.invalid', 'password' => 'abc123', 'password_confirmation' => 'abc123', 'roles' => ['inconnu']];

        $this->post(route('users.store'), $champs)
            ->assertSessionHasErrors(['password', 'roles.0' => "Le rôle choisi n'existe pas."]);
        $this->put(route('users.update', $this->compte('sma')), ['email' => $champs['email']])
            ->assertSessionHasErrors(['roles' => 'Choisissez au moins un rôle.']);
        $this->assertFalse(User::where('email', $champs['email'])->exists());
    }

    public function test_la_desactivation_et_la_reactivation_sont_tracees_une_seule_fois(): void
    {
        $admin = $this->compte('admin');
        $user = $this->compte('sma');
        $this->actingAs($admin);

        foreach (['users.desactiver', 'users.desactiver', 'users.reactiver', 'users.reactiver'] as $route) {
            $this->patch(route($route, $user))->assertSessionHas('success');
        }

        $traces = Activity::where('user_id', $admin->id)->orderBy('id')->get();
        $this->assertSame(['compte_desactive', 'compte_reactive'], $traces->pluck('action')->all());
        $this->assertSame("compte:{$user->id} {$user->email}", $traces[0]->type);
    }

    public function test_un_compte_desactive_ne_recoit_aucun_email_d_acces(): void
    {
        $user = $this->compte('sma', false);
        app(CompteService::class)->desactiver($user);

        foreach (['password.email', 'password.request'] as $route) {
            $this->assertTrue(Route::has($route));
        }
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status')->assertSessionHasNoErrors();

        $this->actingAs($this->compte('admin'));
        $this->post(route('users.resend-verification', $user))->assertSessionHas('warning', __('trans.user_disabled_no_mail'));
        $this->get(route('users.index', ['q' => $user->email]))->assertOk()
            ->assertDontSee(route('users.resend-verification', $user));
        Notification::assertNothingSent();

        app(CompteService::class)->reactiver($user);
        $this->post(route('users.resend-verification', $user))->assertSessionHas('success');
        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
    }

    public function test_l_ecran_des_comptes_est_en_francais(): void
    {
        $page = $this->actingAs($this->compte('admin'))->get(route('users.index'))->assertOk()
            ->assertSee('Créer un compte')->assertSee('Choisir un ou plusieurs rôles');

        foreach (['Create User', 'Edit User', 'Reset password', 'title="Delete"', '>Roles<'] as $anglais) {
            $page->assertDontSee($anglais, false);
        }
    }
}
