<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Visite guidée de l'espace demandeur.
 */
class VisiteGuideeTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    /** @dataProvider listes */
    public function test_la_liste_des_demandes_propose_la_visite(string $type, string $route): void
    {
        $user = $this->compte();
        $user->forceFill(['user_type' => $type])->save();

        $this->actingAs($user)->get(route($route))->assertOk()
            ->assertSee('data-cle="anac.visite.v1.' . $user->id . '"', false)
            ->assertSee('data-visite="statut"', false)
            ->assertSee('data-visite="actions"', false)
            ->assertSee(__('aide.visite.replay'));
    }

    public function listes(): array
    {
        return [
            'autorisations' => ['autorisation', 'user.autorisations.index'],
            'licences' => ['licence', 'user.licences.index'],
        ];
    }

    public function test_les_autres_pages_ne_proposent_pas_la_visite(): void
    {
        $this->actingAs($this->compte())->get(route('user.profile'))->assertOk()
            ->assertDontSee('visiteGuidee')->assertDontSee(__('aide.visite.replay'));
    }

    public function test_les_etapes_sont_traduites_a_l_identique(): void
    {
        $this->assertSame(
            array_keys(trans('aide.visite.steps', [], 'fr')),
            array_keys(trans('aide.visite.steps', [], 'en'))
        );
    }
}
