<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Auth\CreeComptes;
use Tests\TestCase;

/**
 * Connexion des agents à l'API : adresse confirmée et jeton limité à 12 heures.
 */
class ConnexionAgentTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    private function connecter($agent)
    {
        return $this->postJson('/api/login', ['email' => $agent->email, 'password' => 'secret-123']);
    }

    public function test_un_agent_a_l_adresse_non_confirmee_est_refuse(): void
    {
        $agent = $this->compte('agent', false);

        $this->connecter($agent)->assertForbidden()->assertJson(['message' => __('auth.email_non_confirme')]);
        $this->assertSame(0, $agent->tokens()->count());
    }

    public function test_le_jeton_expire_apres_douze_heures(): void
    {
        $jeton = $this->connecter($this->compte('agent'))->assertOk()->json('token');

        // Seul le jeton doit authentifier : l'API n'a pas de session en dehors des tests.
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->travel(719)->minutes();
        $this->withToken($jeton)->get('/api/demandeurs')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->travel(2)->minutes();
        // Sans en-tête « Accept » : l'application reçoit tout de même du JSON.
        $this->withToken($jeton)->get('/api/demandeurs')
            ->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
    }
}
