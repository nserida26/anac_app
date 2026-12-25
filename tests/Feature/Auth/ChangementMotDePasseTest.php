<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Changement du mot de passe depuis la fenêtre de l'espace demandeur.
 */
class ChangementMotDePasseTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    protected function setUp(): void
    {
        parent::setUp();
        // La règle `uncompromised` interroge un service externe.
        Http::fake(['*' => Http::response('', 200)]);
    }

    private function changer($user, string $nouveau)
    {
        return $this->putJson(route('users.password.update', $user), [
            'current_password' => 'secret-123',
            'new_password' => $nouveau,
            'new_password_confirmation' => $nouveau,
        ]);
    }

    public function test_l_utilisateur_reste_connecte_apres_le_changement(): void
    {
        $user = $this->compte();
        // Vraie connexion : la session porte l'empreinte du mot de passe.
        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-123']);
        $this->app['auth']->forgetGuards();
        $this->get(route('user.autorisations.index'))->assertOk()->assertSee(__('auth.hints.strong_password'));
        $this->app['auth']->forgetGuards();

        $this->changer($user, 'Nouveau-123!')->assertOk();
        $this->assertTrue(Hash::check('Nouveau-123!', $user->fresh()->password));

        $this->app['auth']->forgetGuards();
        $this->get(route('user.autorisations.index'))->assertOk();
    }

    public function test_les_erreurs_sont_en_francais(): void
    {
        $user = $this->compte();

        $erreurs = $this->actingAs($user)->changer($user, 'motdepasse')
            ->assertStatus(422)->json('errors.new_password');

        $this->assertContains('Le champ nouveau mot de passe doit contenir au moins un chiffre.', $erreurs);
        $this->assertStringNotContainsString('The ', implode(' ', $erreurs));
    }

    public function test_nul_ne_change_le_mot_de_passe_d_un_autre(): void
    {
        $this->actingAs($this->compte())->changer($this->compte(), 'Nouveau-123!')->assertForbidden();
    }
}
