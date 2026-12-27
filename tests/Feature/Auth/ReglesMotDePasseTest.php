<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Règle unique des mots de passe et réinitialisation par e-mail.
 */
class ReglesMotDePasseTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    private const FORT_ET_LONG = 'Nouveau-Mot2Passe-Long!';

    /** @dataProvider motsDePasseFaibles */
    public function test_l_inscription_refuse_un_mot_de_passe_faible(string $faible, string $message): void
    {
        $this->post(route('register'), ['password' => $faible, 'password_confirmation' => $faible])
            ->assertSessionHasErrors(['password' => $message]);
    }

    public function motsDePasseFaibles(): array
    {
        return [
            'sans majuscule' => ['secret-123', 'Le champ mot de passe doit contenir au moins une majuscule et une minuscule.'],
            'sans chiffre' => ['Secret-abc', 'Le champ mot de passe doit contenir au moins un chiffre.'],
            'sans symbole' => ['Secret1234', 'Le champ mot de passe doit contenir au moins un symbole.'],
        ];
    }

    /** @dataProvider profils */
    public function test_les_profils_appliquent_la_meme_regle(string $role, string $route): void
    {
        $user = $this->compte($role);
        $changer = function (string $nouveau) use ($user, $route) {
            return $this->actingAs($user)->put(route($route), [
                'current_password' => 'secret-123', 'new_password' => $nouveau, 'password_confirmation' => $nouveau,
            ]);
        };

        $changer('motdepasse')->assertSessionHasErrors('new_password');
        // Plus de 12 caractères : refusé auparavant.
        $changer(self::FORT_ET_LONG)->assertSessionHasNoErrors()->assertRedirect(route('login'));
        $this->assertTrue(Hash::check(self::FORT_ET_LONG, $user->fresh()->password));
    }

    public function profils(): array
    {
        return [
            'direction' => ['dta', 'dir.profile.password'],
            'évaluateur' => ['evaluateur', 'evaluateur.profile.password'],
            'SMA' => ['sma', 'sec.profile.password'],
        ];
    }

    public function test_la_reinitialisation_demande_de_se_connecter(): void
    {
        $user = $this->compte();
        $champs = ['token' => Password::createToken($user), 'email' => $user->email];

        $this->post(route('password.update'), $champs + ['password' => 'motdepasse', 'password_confirmation' => 'motdepasse'])
            ->assertSessionHasErrors('password');

        $this->post(route('password.update'), $champs + ['password' => self::FORT_ET_LONG, 'password_confirmation' => self::FORT_ET_LONG])
            ->assertRedirect(route('login'))->assertSessionHas('status', __('passwords.reset'));

        $this->assertGuest();
        $this->get(route('login'))->assertSee(__('passwords.reset'));
        $this->assertTrue(Hash::check(self::FORT_ET_LONG, $user->fresh()->password));
    }

    public function test_l_ancienne_adresse_de_reinitialisation_redirige(): void
    {
        $this->get('/fr/reset-password/abc?email=a@example.invalid')
            ->assertRedirect(route('password.reset', ['token' => 'abc', 'email' => 'a@example.invalid']));
    }
}
