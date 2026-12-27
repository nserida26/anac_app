<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Auth\CreeComptes;
use Tests\TestCase;

/**
 * Comptes gérés par l'administrateur : l'adresse est confirmée par son titulaire,
 * jamais par l'administrateur.
 */
class VerificationEmailComptesTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->actingAs($this->compte('admin'));
    }

    private function modifier(User $user, string $email, string $role): void
    {
        $this->put(route('users.update', $user), ['email' => $email, 'roles' => [$role]])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));
    }

    public function test_un_compte_cree_par_l_admin_doit_confirmer_son_adresse(): void
    {
        $email = 'cree.' . uniqid() . '@example.invalid';

        $this->post(route('users.store'), [
            'email' => $email, 'password' => 'Secret-123', 'password_confirmation' => 'Secret-123',
            'roles' => ['sma'],
        ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

        $user = User::where('email', $email)->firstOrFail();
        $this->assertTrue($user->hasRole('sma'));
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmailNotification::class);

        // Le titulaire peut se connecter, mais son espace reste fermé.
        auth()->logout();
        $this->flushSession();
        $this->post(route('login'), ['email' => $email, 'password' => 'Secret-123']);
        $this->assertAuthenticatedAs($user);
        $this->get('/fr/sec/sma')->assertRedirect(route('verification.notice'));
    }

    public function test_changer_l_adresse_d_un_compte_exige_une_nouvelle_confirmation(): void
    {
        $user = $this->compte('sma');
        $email = 'nouveau.' . uniqid() . '@example.invalid';

        $this->modifier($user, $email, 'sma');

        $this->assertSame($email, $user->fresh()->email);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    /** @dataProvider etatsDeVerification */
    public function test_changer_le_role_ne_modifie_pas_la_verification(bool $verifie): void
    {
        $user = $this->compte('sma', $verifie);

        $this->modifier($user, $user->email, 'sla');

        $this->assertTrue($user->fresh()->hasRole('sla'));
        $this->assertSame($verifie, $user->fresh()->hasVerifiedEmail());
        Notification::assertNothingSent();
    }

    public function etatsDeVerification(): array
    {
        return ['adresse confirmée' => [true], 'adresse non confirmée' => [false]];
    }

    public function test_l_email_ne_suppose_pas_que_le_titulaire_s_est_inscrit(): void
    {
        $user = $this->compte('sma', false);
        $texte = function (bool $inscription) use ($user) {
            return implode(' ', array_merge(...array_values(array_intersect_key(
                (new VerifyEmailNotification($inscription))->toMail($user)->toArray(),
                array_flip(['introLines', 'outroLines'])
            ))));
        };

        $this->assertStringContainsString('Un compte est ouvert avec cette adresse', $texte(false));
        $this->assertStringNotContainsString('inscrit', $texte(false));
        $this->assertStringNotContainsString("pas créé de compte", $texte(false));
        $this->assertStringContainsString('Merci de vous être inscrit', $texte(true));
    }

    public function test_une_panne_d_envoi_est_signalee_a_l_admin(): void
    {
        $this->mettreLaMessagerieEnPanne();
        $email = 'panne.' . uniqid() . '@example.invalid';

        $this->post(route('users.store'), [
            'email' => $email, 'password' => 'Secret-123', 'password_confirmation' => 'Secret-123', 'roles' => ['sma'],
        ])->assertSessionHas('warning', __('trans.user_verification_failed'))->assertSessionMissing('success');

        $user = User::where('email', $email)->firstOrFail();
        $this->put(route('users.update', $user), ['email' => 'x' . $email, 'roles' => ['sma']])
            ->assertSessionHas('warning', __('trans.user_verification_failed'));
        $this->post(route('users.resend-verification', $user))
            ->assertSessionHas('error', __('auth.verification_send_failed'));
    }

    public function test_l_admin_voit_les_adresses_non_confirmees_et_renvoie_le_lien(): void
    {
        $confirme = $this->compte('sma');
        $enAttente = $this->compte('sma', false);

        $this->get(route('users.index', ['q' => $enAttente->email]))->assertOk()
            ->assertSee(__('trans.user_email_unverified'))
            ->assertSee(route('users.resend-verification', $enAttente));
        $this->get(route('users.index', ['q' => $confirme->email]))->assertOk()
            ->assertDontSee(__('trans.user_email_unverified'));

        $this->post(route('users.resend-verification', $confirme))->assertSessionHas('warning');
        Notification::assertNothingSent();

        $this->post(route('users.resend-verification', $enAttente))->assertSessionHas('success');
        Notification::assertSentTo($enAttente, VerifyEmailNotification::class);
        $this->assertFalse($enAttente->fresh()->hasVerifiedEmail());
    }

    private function mettreLaMessagerieEnPanne(): void
    {
        $this->mock(\Illuminate\Contracts\Notifications\Dispatcher::class)
            ->shouldReceive('send')->andThrow(new \RuntimeException('SMTP indisponible'));
    }

    public function test_changer_les_majuscules_ne_demande_pas_de_confirmation(): void
    {
        $user = $this->compte('sma');
        $email = ucfirst($user->email);

        $this->modifier($user, $email, 'sma');

        $this->assertSame($email, $user->fresh()->email);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Notification::assertNothingSent();
    }

    public function test_le_renvoi_est_limite_par_compte_et_non_pour_l_admin(): void
    {
        $comptes = collect(range(1, 8))->map(fn () => $this->compte('sma', false));

        foreach ($comptes as $compte) {
            $this->post(route('users.resend-verification', $compte))->assertSessionHas('success');
        }

        $this->post(route('users.resend-verification', $comptes[0]))
            ->assertRedirect()
            ->assertSessionHas('warning', __('trans.user_verification_too_soon', ['email' => $comptes[0]->email]));
        Notification::assertSentToTimes($comptes[0], VerifyEmailNotification::class, 1);

        $this->travel(61)->seconds();
        $this->post(route('users.resend-verification', $comptes[0]))->assertSessionHas('success');
    }
}
