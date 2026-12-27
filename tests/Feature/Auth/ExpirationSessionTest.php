<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\ExpireInactiveSession;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Expiration de la session après 30 minutes sans activité réelle.
 */
class ExpirationSessionTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    protected function setUp(): void
    {
        parent::setUp();
        config(['session.inactivity_timeout' => 30]);
    }

    private function signalerActivite(array $entetes = [])
    {
        return $this->postJson(route('session.activite'), [], $entetes);
    }

    public function test_la_session_reste_ouverte_avant_le_delai(): void
    {
        $this->actingAs($this->compte());
        $this->signalerActivite()->assertNoContent();

        // Chaque activité repousse l'échéance : 58 minutes au total.
        $this->travel(29)->minutes();
        $this->signalerActivite()->assertNoContent();
        $this->travel(29)->minutes();
        $this->signalerActivite()->assertNoContent();
    }

    public function test_l_avertissement_est_present_dans_les_espaces(): void
    {
        $this->actingAs($this->compte())->get(route('user.autorisations.index'))
            ->assertSee('id="sessionWarning"', false)
            ->assertSee(__('auth.expiration.stay'));
        $this->assertSame(array_keys(trans('auth.expiration', [], 'fr')), array_keys(trans('auth.expiration', [], 'en')));
    }

    public function test_la_session_expire_avec_un_message(): void
    {
        $this->actingAs($this->compte());
        $this->signalerActivite();
        $this->travel(30)->minutes();

        $this->get(route('user.autorisations.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', __('auth.session_expired'));

        $this->assertGuest();
        $this->get(route('login'))->assertSee(__('auth.session_expired'));
    }

    public function test_un_rafraichissement_automatique_ne_prolonge_pas_la_session(): void
    {
        $this->actingAs($this->compte());
        $this->signalerActivite();

        $this->travel(20)->minutes();
        $this->signalerActivite([ExpireInactiveSession::ENTETE_PASSIF => '1'])->assertNoContent();
        $this->travel(10)->minutes();

        $this->signalerActivite([ExpireInactiveSession::ENTETE_PASSIF => '1'])
            ->assertUnauthorized()
            ->assertJson(['message' => __('auth.session_expired')]);
        $this->assertGuest();
    }

    /** Le navigateur peut atteindre le délai juste avant le serveur. */
    public function test_l_expiration_cote_navigateur_ferme_toujours_la_session(): void
    {
        $this->actingAs($this->compte());
        $this->signalerActivite();
        $this->travel(1799)->seconds();

        $this->get(route('session.expiree'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get(route('login'))->assertSee(__('auth.session_expired'));
    }

    public function test_le_message_reste_affiche_si_une_requete_ajax_expire_en_premier(): void
    {
        $this->actingAs($this->compte());
        $this->signalerActivite();
        $this->travel(31)->minutes();
        $this->signalerActivite()->assertUnauthorized();

        $this->get(route('session.expiree'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertSee(__('auth.session_expired'));
    }

    /** @dataProvider delaisInvalides */
    public function test_un_delai_invalide_revient_a_trente_minutes($delai): void
    {
        config(['session.inactivity_timeout' => $delai]);
        $this->actingAs($this->compte());

        $this->signalerActivite()->assertNoContent();
        $this->signalerActivite()->assertNoContent();
        $this->assertSame(30, ExpireInactiveSession::delaiMinutes());
    }

    public function delaisInvalides(): array
    {
        return ['vide' => [''], 'nul' => [0], 'négatif' => [-5], 'texte' => ['abc'], 'absent' => [null]];
    }
}
