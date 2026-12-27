<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Déconnexion : session fermée et pages protégées absentes du cache navigateur.
 */
class DeconnexionTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    public function test_une_page_protegee_n_est_pas_conservee_par_le_navigateur(): void
    {
        $response = $this->actingAs($this->compte())->get(route('user.autorisations.index'));

        $response->assertOk()->assertSee('session-guard.js');
        foreach (['no-store', 'no-cache', 'must-revalidate', 'max-age=0', 'private'] as $directive) {
            $this->assertStringContainsString($directive, $response->headers->get('Cache-Control'));
        }
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
        $this->assertSame('0', $response->headers->get('Expires'));
    }

    public function test_les_pages_publiques_restent_en_cache_pour_un_invite(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()->assertDontSee('session-guard.js');
        $this->assertStringNotContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    /** @dataProvider methodes */
    public function test_la_deconnexion_ferme_l_acces(string $methode): void
    {
        $this->actingAs($this->compte());

        $this->{$methode}(route('logout'))->assertRedirect();

        $this->assertGuest();
        $this->get(route('user.autorisations.index'))->assertRedirect(route('login'));
    }

    public function methodes(): array
    {
        return ['lien' => ['get'], 'formulaire' => ['post']];
    }
}
