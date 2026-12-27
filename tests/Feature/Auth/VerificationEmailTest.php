<?php

namespace Tests\Feature\Auth;

use App\Models\Demandeur;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use App\Services\WhatsAppManager;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Mockery;
use Tests\TestCase;

/**
 * Confirmation de l'adresse e-mail : inscription, lien, renvoi, changement d'adresse.
 */
class VerificationEmailTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function lien(User $user, int $minutes = 60): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
    }

    private function inscription(array $champs = []): array
    {
        return array_merge([
            'country_code' => '222', 'whatsapp' => '36000000',
            'email' => 'inscrit.' . uniqid() . '@example.invalid',
            'password' => 'Secret-123', 'password_confirmation' => 'Secret-123',
            'user_type' => 'autorisation',
        ], $champs);
    }

    /** Remplace WhatsApp : aucun message réel ne part pendant les tests. */
    private function attendreMessageWhatsapp(int $fois): void
    {
        $service = Mockery::mock(WhatsAppService::class);
        $service->shouldReceive('sendMessage')->times($fois)
            ->with(Mockery::any(), Mockery::on(function ($message) {
                return $message === __('register.check_email_whatsapp_message')
                    && $message !== 'register.check_email_whatsapp_message'
                    && strpos($message, 'http') === false;
            }))->andReturn([]);
        $this->mock(WhatsAppManager::class)->shouldReceive('forUserType')->andReturn($service);
    }

    public function test_l_inscription_envoie_le_lien_par_email_et_non_par_whatsapp(): void
    {
        $this->attendreMessageWhatsapp(1);
        $donnees = $this->inscription();

        $this->post(route('register'), $donnees)
            ->assertRedirect(route('login'))->assertSessionHas('success');

        $user = User::where('email', $donnees['email'])->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertGuest();
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_les_erreurs_d_inscription_sont_explicites(): void
    {
        $this->attendreMessageWhatsapp(0);

        $this->post(route('register'), $this->inscription([
            'email' => $this->compte()->email, 'password' => 'court', 'password_confirmation' => 'court',
        ]))->assertSessionHasErrors([
            'email' => __('auth.register')['email.unique'],
            'password' => __('auth.register')['password.min'],
        ]);
    }

    public function test_un_compte_non_verifie_accede_a_la_page_de_confirmation(): void
    {
        $user = $this->compte('user', false);
        $this->actingAs($user);

        $this->get(route('user.autorisations.index'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))
            ->assertOk()->assertSee($user->email)->assertSee(route('verification.resend'));

        $this->post(route('verification.resend'))->assertSessionHas('verification-link-sent');
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_un_lien_valide_confirme_l_adresse_sans_connecter(): void
    {
        $user = $this->compte('user', false);

        $this->get($this->lien($user))->assertRedirect(route('login'))->assertSessionHas('verified');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertGuest();
    }

    public function test_un_lien_expire_falsifie_ou_d_une_ancienne_adresse_est_refuse(): void
    {
        $user = $this->compte('user', false);
        $ancien = $this->lien($user);
        $user->forceFill(['email' => 'nouveau.' . uniqid() . '@example.invalid'])->save();

        foreach ([$this->lien($user, -1), $this->lien($user) . 'x', $ancien] as $lien) {
            $this->get($lien)->assertRedirect(route('login'))
                ->assertSessionHas('error', __('auth.verification_link_invalid'));
        }

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_une_panne_d_envoi_est_signalee_sans_erreur_500(): void
    {
        $user = $this->compte('user', false);
        $this->mock(Dispatcher::class)->shouldReceive('send')->andThrow(new \RuntimeException('SMTP'));

        $this->actingAs($user)->post(route('verification.resend'))
            ->assertRedirect()->assertSessionHas('error', __('auth.verification_send_failed'));
    }

    public function test_changer_d_adresse_exige_une_nouvelle_confirmation(): void
    {
        $user = $this->compte('sma');
        $this->actingAs($user);
        $profil = ['email' => $user->email, 'whatsapp' => '+22236000000'];

        // Même adresse : rien à confirmer.
        $this->put(route('sec.profile.update'), $profil)->assertSessionHasNoErrors();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Notification::assertNothingSent();

        $profil['email'] = 'nouveau.' . uniqid() . '@example.invalid';
        $this->put(route('sec.profile.update'), $profil)->assertSessionHasNoErrors();
        $this->assertSame($profil['email'], $user->fresh()->email);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_un_demandeur_qui_change_d_adresse_doit_la_confirmer(): void
    {
        $user = $this->compte();
        Demandeur::forceCreate([
            'np' => 'Test', 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $user->id,
        ]);

        $this->actingAs($user)->put(route('user.profile.update'), [
            'np' => 'Test', 'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne',
            'email' => 'nouveau.' . uniqid() . '@example.invalid', 'whatsapp' => '+22236000000',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_la_route_test_verify_n_existe_plus(): void
    {
        $user = $this->compte('user', false);

        $this->get('/fr/test-verify/' . $user->id)->assertNotFound();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_un_utilisateur_connecte_voit_la_confirmation_dans_son_espace(): void
    {
        $user = $this->compte('user', false);

        $this->actingAs($user)->get($this->lien($user))->assertSessionHas('success', __('Email verified'));

        // L'espace redirige encore une fois avant la page finale.
        $this->actingAs($user->fresh())->get(route('user'))->assertRedirect(route('user.autorisations.index'));
        $this->get(route('user.autorisations.index'))->assertOk()->assertSee(__('Email verified'));
    }
}
