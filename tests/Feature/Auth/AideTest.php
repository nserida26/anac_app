<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

/**
 * Guide d'utilisation et textes d'aide des pages d'authentification.
 */
class AideTest extends TestCase
{
    public function test_le_guide_est_public(): void
    {
        $this->get(route('aide'))->assertOk()
            ->assertSee(__('aide.sections')['demande']['title'])
            ->assertSee('Après 30 minutes')
            ->assertSee('<video', false);
    }

    public function test_le_guide_est_traduit_a_l_identique(): void
    {
        $fr = trans('aide', [], 'fr');
        $en = trans('aide', [], 'en');

        $this->assertSame(array_keys($fr), array_keys($en));
        foreach ($fr['sections'] as $cle => $section) {
            $this->assertCount(count($section['steps']), $en['sections'][$cle]['steps']);
        }

        app()->setLocale('en');
        $this->view('aide.index')->assertSee('User guide')->assertSee('After 30 minutes');
    }

    /** @dataProvider pages */
    public function test_les_formulaires_affichent_leurs_textes_d_aide(string $route, array $aides): void
    {
        $response = $this->get(route($route, $route === 'password.reset' ? ['token' => 'x'] : []))
            ->assertOk()->assertSee(route('aide'));

        foreach ($aides as $aide) {
            $response->assertSee(__('auth.hints.' . $aide));
        }
    }

    public function pages(): array
    {
        return [
            'connexion' => ['login', ['login_email', 'login_password']],
            'inscription' => ['register', ['register_email', 'strong_password', 'password_confirmation', 'user_type']],
            'oubli' => ['password.request', ['forgot_email']],
            'réinitialisation' => ['password.reset', ['reset_email', 'strong_password']],
        ];
    }

    public function test_l_accueil_renvoie_au_guide(): void
    {
        $this->get(route('welcome'))->assertOk()->assertSee(route('aide'));
    }

    public function test_l_aide_du_numero_whatsapp_est_en_francais(): void
    {
        $this->get(route('register'))->assertOk()
            ->assertSee('Numéro de téléphone, avec ou sans indicatif international')
            ->assertDontSee('Phone number with optional international prefix');
    }
}
