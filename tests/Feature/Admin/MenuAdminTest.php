<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Barre du haut de l'espace /admin : les écrans de l'ancienne barre latérale
 * (Demandeurs, Déclarations de formation, Examinateurs ANAC, Examinateurs des
 * centres médicaux) y sont accessibles au compte PEL.
 */
class MenuAdminTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(bool $pel): User
    {
        $user = User::forceCreate([
            'email' => 'admin.' . uniqid() . '@example.invalid',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole('admin');
        if ($pel) {
            $user->givePermissionTo(User::PERMISSION_PEL);
        }

        return $user;
    }

    /** Liens ajoutés au menu, par libellé. */
    private function liens(): array
    {
        return [
            route('demandeurs'),
            route('declarations_formation.index'),
            route('examinateurs_anac.index'),
            route('admin.examinateurs.index', ['type' => 'medical']),
        ];
    }

    public function test_le_pel_voit_les_ecrans_de_l_ancienne_barre_laterale(): void
    {
        $page = $this->flushSession()->actingAs($this->admin(true))->get(route('users.index'))->assertOk();

        foreach ($this->liens() as $lien) {
            $page->assertSee('href="' . e($lien) . '"', false);
        }
        $page->assertSee(__('trans.examinateurs_centres_formation'));
    }

    public function test_un_admin_sans_pel_ne_les_voit_pas(): void
    {
        $page = $this->flushSession()->actingAs($this->admin(false))->get(route('users.index'))->assertOk();

        foreach ($this->liens() as $lien) {
            $page->assertDontSee('href="' . e($lien) . '"', false);
        }
    }

    public function test_l_entree_de_la_page_courante_est_active_et_elle_seule(): void
    {
        $contenu = $this->flushSession()->actingAs($this->admin(true))
            ->get(route('examinateurs_anac.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '#class="dropdown-item active"\s+href="' . preg_quote(route('examinateurs_anac.index'), '#') . '"#',
            $contenu
        );
        $this->assertSame(1, substr_count($contenu, 'class="dropdown-item active"'));
    }
}
