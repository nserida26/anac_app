<?php

namespace Tests\Feature\Licence;

use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\Licence;
use App\Models\TypeLicence;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Espace demandeur : un titulaire ne choisit que ses types de licence pour une demande
 * portant sur une licence détenue, et que les autres en délivrance initiale.
 */
class TypesLicenceTitulaireTest extends TestCase
{
    use DatabaseTransactions;

    private TypeLicence $ppl;

    private TypeLicence $cpl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ppl = TypeLicence::where('nom', 'PPL(A)')->firstOrFail();
        $this->cpl = TypeLicence::where('nom', 'CPL(A)')->firstOrFail();
    }

    private function compte(string $role): User
    {
        $user = User::forceCreate([
            'email' => $role . '.' . uniqid() . '@example.invalid',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function demandeur(): Demandeur
    {
        return Demandeur::forceCreate([
            'np' => 'Titulaire ' . uniqid(), 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);
    }

    /** Brouillon de demande (non soumis), donc encore modifiable. */
    private function demande(Demandeur $demandeur, int $typeDemande, TypeLicence $typeLicence): Demande
    {
        $demande = Demande::forceCreate([
            'demandeur_id' => $demandeur->id, 'code' => 'T-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => $typeDemande,
            'type_licence_id' => $typeLicence->id, 'status' => 'En attente',
        ]);
        EtatDemande::forceCreate(['demande_id' => $demande->id]);

        return $demande;
    }

    /** Titulaire d'une PPL(A) expirée : elle compte quand même comme détenue. */
    private function titulairePpl(): Demandeur
    {
        $demandeur = $this->demandeur();
        Licence::forceCreate([
            'demande_id' => $this->demande($demandeur, 1, $this->ppl)->id, 'demandeur_id' => $demandeur->id,
            'categorie_licence' => 'Private Pilot Licence', 'machine_licence' => '-', 'type_licence' => 'PPL(A)',
            'numero_licence' => 'TE-' . uniqid(), 'np' => $demandeur->np, 'date_naissance' => '1985-01-01',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'signature_dg' => 'sig.png',
            'signature_dsv' => 'sig.png', 'cachet' => 'cachet.png',
            'date_deliverance' => now()->subYears(3)->toDateString(),
            'date_expiration' => now()->subYear()->toDateString(), 'licence_valide' => true,
        ]);

        return $demandeur;
    }

    private function creer(Demandeur $demandeur, int $typeDemande, TypeLicence $typeLicence)
    {
        return $this->flushSession()->actingAs($demandeur->user)->postJson(route('user.store'), [
            'type_demande_id' => $typeDemande, 'type_licence_id' => $typeLicence->id,
        ]);
    }

    public function test_un_titulaire_ne_renouvelle_que_ses_types(): void
    {
        $titulaire = $this->titulairePpl();

        $this->creer($titulaire, 4, $this->cpl)->assertStatus(422)
            ->assertJsonFragment(['message' => __('trans.type_licence_non_detenue', ['types' => 'PPL(A)'])]);
        $this->creer($titulaire, 4, $this->ppl)->assertOk()->assertJson(['success' => true]);
    }

    public function test_en_delivrance_initiale_un_titulaire_ne_choisit_que_les_autres_types(): void
    {
        $titulaire = $this->titulairePpl();

        $this->creer($titulaire, 1, $this->ppl)->assertStatus(422);
        $this->creer($titulaire, 1, $this->cpl)->assertOk();
    }

    public function test_validation_et_demandeur_sans_licence_ne_sont_pas_limites(): void
    {
        $this->creer($this->titulairePpl(), 7, $this->cpl)->assertOk();
        $this->creer($this->demandeur(), 4, $this->cpl)->assertOk();
    }

    public function test_la_modification_du_type_respecte_la_meme_regle(): void
    {
        $titulaire = $this->titulairePpl();
        $renouvellement = $this->demande($titulaire, 4, $this->ppl);
        $initiale = $this->demande($titulaire, 1, $this->cpl);

        $this->flushSession()->actingAs($titulaire->user)
            ->post(route('user.licences.update-type-licence', $renouvellement->id), ['type_licence_id' => $this->cpl->id])
            ->assertSessionHas('error');
        $this->post(route('user.licences.update-type', $initiale->id), ['type_demande_id' => 4])
            ->assertSessionHas('error');

        $this->assertSame((int) $this->ppl->id, (int) $renouvellement->fresh()->type_licence_id);
        $this->assertSame(1, (int) $initiale->fresh()->type_demande_id);
    }

    public function test_l_administration_n_est_pas_limitee_aux_types_detenus(): void
    {
        $renouvellement = $this->demande($this->titulairePpl(), 4, $this->ppl);
        $admin = $this->compte('admin');
        $admin->givePermissionTo(User::PERMISSION_PEL);

        $this->flushSession()->actingAs($admin)
            ->postJson(route('admin.update-type-licence', $renouvellement->id), ['type_licence_id' => $this->cpl->id])
            ->assertOk();
        $this->assertSame((int) $this->cpl->id, (int) $renouvellement->fresh()->type_licence_id);
    }

    public function test_la_liste_transmet_les_types_detenus_aux_modales(): void
    {
        $titulaire = $this->titulairePpl();

        $this->flushSession()->actingAs($titulaire->user)->get(route('user.licences.index'))->assertOk()
            ->assertSee('window.reglesTypesLicence = {"detenus":[' . $this->ppl->id . ']', false);
    }
}
