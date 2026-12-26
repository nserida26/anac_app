<?php

namespace Tests\Feature\Licence;

use App\Models\CentreFormation;
use App\Models\Demande;
use App\Models\Facture;
use App\Models\Paiement;
use App\Models\Qualification;
use App\Models\QualificationDemandeur;
use App\Models\TypeAvion;
use App\Models\User;
use App\Models\ValidationLicence;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Un demandeur n'accède qu'à ses propres demandes de licence : fiche, suppression,
 * paiement, facture et validation.
 */
class AccesDemandeLicenceTest extends TestCase
{
    use DatabaseTransactions;
    use PrepareDemandesLicence;

    private Demande $demande;

    private User $titulaire;

    private User $intrus;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->sansNotification();

        $this->demande = $this->demande();
        $this->titulaire = $this->demande->demandeur->user;
        $this->intrus = $this->demande()->demandeur->user;
    }

    private function paiement(string $statut = 'En attente'): Paiement
    {
        return Paiement::forceCreate([
            'demande_id' => $this->demande->id, 'montant' => 1000, 'statut' => $statut, 'reference' => 'P-' . uniqid(),
        ]);
    }

    private function quittance(): array
    {
        return [
            'date_paiement' => '2026-01-01',
            'quittance' => UploadedFile::fake()->create('quittance.pdf', 20, 'application/pdf'),
        ];
    }

    public function test_la_fiche_est_reservee_a_son_demandeur(): void
    {
        $this->connecter($this->intrus)->get(route('user.licences.edit', $this->demande->id))->assertForbidden();
        $this->connecter($this->titulaire)->get(route('user.licences.edit', $this->demande->id))->assertOk();
    }

    public function test_un_compte_sans_profil_demandeur_n_accede_a_aucune_demande(): void
    {
        $this->connecter($this->compte('user'))->get(route('user.licences.edit', $this->demande->id))->assertForbidden();
    }

    public function test_seul_le_demandeur_supprime_sa_demande_non_soumise(): void
    {
        $this->connecter($this->intrus)->delete(route('user.licences.destroy', $this->demande->id))->assertForbidden();
        $this->assertNotNull(Demande::find($this->demande->id));

        $soumise = $this->demande(['demandeur_cree_demande' => true]);
        $this->connecter($soumise->demandeur->user)->delete(route('user.licences.destroy', $soumise->id))->assertForbidden();
        $this->assertNotNull(Demande::find($soumise->id));

        $this->connecter($this->titulaire)->delete(route('user.licences.destroy', $this->demande->id))->assertRedirect();
        $this->assertNull(Demande::find($this->demande->id));
    }

    public function test_seul_le_demandeur_depose_la_quittance(): void
    {
        $paiement = $this->paiement();

        $this->connecter($this->intrus)->get(route('user.licences.pay', $paiement->id))->assertForbidden();
        $this->post(route('user.licences.update', $paiement->id), $this->quittance())->assertForbidden();
        $this->assertSame('En attente', $paiement->fresh()->statut);

        $this->connecter($this->titulaire)->get(route('user.licences.pay', $paiement->id))->assertOk();
        $this->post(route('user.licences.update', $paiement->id), $this->quittance())
            ->assertRedirect(route('user.licences.index'))->assertSessionHas('success');
        $this->assertSame('Réglée', $paiement->fresh()->statut);
        Storage::disk('public')->assertExists($paiement->fresh()->quittance);
    }

    public function test_un_paiement_regle_n_est_plus_modifiable(): void
    {
        foreach (Paiement::STATUTS_REGLES as $statut) {
            $paiement = $this->paiement($statut);
            $this->connecter($this->titulaire)->post(route('user.licences.update', $paiement->id), $this->quittance())
                ->assertRedirect(route('user.licences.index'))->assertSessionHas('error', __('trans.paiement_deja_regle'));
            $this->assertSame($statut, $paiement->fresh()->statut);
            $this->assertNull($paiement->fresh()->quittance);
        }
    }

    public function test_la_quittance_est_un_pdf(): void
    {
        $paiement = $this->paiement();

        $this->connecter($this->titulaire)->post(route('user.licences.update', $paiement->id), [
            'quittance' => UploadedFile::fake()->createWithContent('quittance.html', '<html></html>'),
        ] + $this->quittance())->assertSessionHasErrors('quittance');
        $this->assertSame('En attente', $paiement->fresh()->statut);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_la_facture_et_la_validation_sont_reservees_au_demandeur(): void
    {
        $facture = Facture::forceCreate([
            'demande_id' => $this->demande->id, 'montant' => 1000, 'statut' => 'En attente',
            'date_facture' => '2026-01-01', 'reference' => 'F-' . uniqid(), 'facture' => 'factures/a.pdf',
        ]);
        $validation = ValidationLicence::forceCreate([
            'demande_id' => $this->demande->id, 'type_licence_id' => $this->demande->type_licence_id,
            'numero_validation' => 'V-' . uniqid(), 'num_licence' => 'L-1',
            'date_delivrance_licence' => '2020-01-01', 'lieu_delivrance_licence' => 'Nouakchott',
            'type_appareil' => 'B737', 'immatriculation_appareil' => '5T-AAA',
            'date_debut_validite' => '2026-01-01', 'date_fin_validite' => '2027-01-01', 'date_emission' => '2026-01-01',
        ]);

        $avion = TypeAvion::forceCreate(['code' => 'B738-TEST']);
        QualificationDemandeur::forceCreate([
            'demande_id' => $this->demande->id, 'type_avion_id' => $avion->id, 'date_examen' => '2020-01-01',
            'qualification_id' => $this->qualificationTypeMachine(), 'lieu' => 'Nouakchott',
            'centre_formation_id' => CentreFormation::forceCreate(['libelle' => 'Centre ' . uniqid()])->id,
        ]);

        $this->connecter($this->intrus)->get(route('user.licences.invoice', $facture->id))->assertForbidden();
        $this->get(route('user.validation', $validation->id))->assertForbidden();

        $this->connecter($this->titulaire)->get(route('user.licences.invoice', $facture->id))->assertOk();
        // Même document que le PEL, avec l'appareil du dossier ; aucune licence antérieure n'est nécessaire.
        $this->get(route('user.validation', $validation->id))->assertOk()
            ->assertSee('B738-TEST')->assertDontSee('ERJ-145')->assertDontSee('5T-CLD');
        $this->connecter($this->compte('admin'))->get(route('admin.validation', $validation->id))->assertOk()
            ->assertSee('B738-TEST');
    }

    private function qualificationTypeMachine(): int
    {
        return Qualification::where('libelle', 'Qualification Type Machine')->value('id')
            ?? Qualification::forceCreate(['libelle' => 'Qualification Type Machine'])->id;
    }

    public function test_l_ancienne_route_de_validation_directe_n_existe_plus(): void
    {
        $this->assertFalse(Route::has('user.validate'));
    }
}
