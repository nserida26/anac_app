<?php

namespace Tests\Feature\Licence;

use App\Models\Autorite;
use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\LicenceDemandeur;
use App\Models\TypeLicence;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Fiche d'une demande de licence : ajout d'une licence détenue, avec ou sans JavaScript.
 */
class EnregistrementLicenceTest extends TestCase
{
    use DatabaseTransactions;

    private Demande $demande;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::forceCreate([
            'email' => 'user.' . uniqid() . '@example.invalid', 'password' => bcrypt('secret'),
            'user_type' => 'licence', 'email_verified_at' => now(),
        ]);
        $user->assignRole('user');
        $demandeur = Demandeur::forceCreate([
            'np' => 'Titulaire', 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $user->id,
        ]);
        // Type 2 : la carte « Licence » n'existe pas pour les délivrances initiales (type 1).
        $this->demande = Demande::forceCreate([
            'demandeur_id' => $demandeur->id, 'code' => 'T-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => 2,
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'En attente',
        ]);
        EtatDemande::forceCreate(['demande_id' => $this->demande->id]);

        $this->actingAs($user);
    }

    private function licence(array $champs = []): array
    {
        return array_merge([
            'demande_id' => $this->demande->id, 'num_licence' => '068/03', 'date_licence' => '2003-08-04',
            'autorite_id' => Autorite::min('id'), 'lieu_delivrance' => 'Casablanca',
        ], $champs);
    }

    private function fiche(): string
    {
        return route('user.licences.edit', $this->demande->id);
    }

    private function nombre(): int
    {
        return LicenceDemandeur::where('demande_id', $this->demande->id)->count();
    }

    public function test_l_envoi_ajax_repond_en_json(): void
    {
        $this->post(route('user.store_licences'), $this->licence(), ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => '*/*'])
            ->assertOk()->assertJsonStructure(['success', 'licence'])
            ->assertJson(['success' => __('trans.licence_added')]);

        $this->assertSame(1, $this->nombre());
    }

    public function test_l_envoi_sans_javascript_enregistre_et_revient_a_la_fiche(): void
    {
        $this->from($this->fiche())->post(route('user.store_licences'), $this->licence())
            ->assertRedirect($this->fiche())->assertSessionHas('success');

        $this->assertSame(1, $this->nombre());
        $this->get($this->fiche())->assertOk()->assertSee('068/03');
    }

    public function test_une_saisie_invalide_est_expliquee_et_conservee(): void
    {
        $this->from($this->fiche())->post(route('user.store_licences'), $this->licence(['lieu_delivrance' => '']))
            ->assertRedirect($this->fiche())->assertSessionHasErrors('lieu_delivrance');

        $this->assertSame(0, $this->nombre());
        $this->get($this->fiche())->assertOk()
            ->assertSee('Le champ lieu est obligatoire')
            ->assertSee('value="068/03"', false);
    }

    public function test_le_formulaire_n_expose_rien_dans_l_url(): void
    {
        $this->assertMatchesRegularExpression(
            '#<form id="licenceForm" action="[^"]*store_licences" method="POST"#',
            $this->get($this->fiche())->assertOk()->getContent()
        );
    }
}
