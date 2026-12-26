<?php

namespace Tests\Feature\Dossier;

use App\Models\Activity;
use App\Models\Autorite;
use App\Models\CentreFormation;
use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\MedicalExamination;
use App\Models\Qualification;
use App\Models\TypeDocument;
use App\Models\TypeLicence;
use App\Models\User;
use App\Services\DossierDemandeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Dossier d'une demande de licence : le demandeur modifie ses propres demandes non soumises,
 * le PEL modifie le dossier à son étape (de l'annotation DSV à sa validation).
 */
class DossierDemandeTest extends TestCase
{
    use DatabaseTransactions;

    private int $centreFormationId;

    private int $centreMedicalId;

    private int $typeDocumentId;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->centreFormationId = CentreFormation::forceCreate(['libelle' => 'Centre ' . uniqid()])->id;
        $this->centreMedicalId = DB::table('centre_medicals')->insertGetId(['libelle' => 'Clinique ' . uniqid()]);
        $this->typeDocumentId = TypeDocument::forceCreate([
            'nom_fr' => 'Pièce', 'nom_en' => 'Document',
            'type_licence_id' => TypeLicence::min('id'), 'type_demande_id' => 1,
        ])->id;
    }

    /** Les onze rubriques du dossier. */
    public function rubriques(): array
    {
        return collect(array_keys(DossierDemandeService::RUBRIQUES))
            ->mapWithKeys(fn ($rubrique) => [$rubrique => [$rubrique]])
            ->all();
    }

    private function compte(string $role, bool $pel = false): User
    {
        $user = User::forceCreate([
            'email' => $role . '.' . uniqid() . '@example.invalid',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);
        if ($pel) {
            $user->givePermissionTo(User::PERMISSION_PEL);
        }

        return $user;
    }

    private function demande(array $etat = []): Demande
    {
        $demandeur = Demandeur::forceCreate([
            'np' => 'Titulaire ' . uniqid(), 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);
        $demande = Demande::forceCreate([
            'demandeur_id' => $demandeur->id, 'code' => 'D-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => 1,
            'type_licence_id' => TypeLicence::where('nom', 'PPL(A)')->value('id'), 'status' => 'En attente',
        ]);
        EtatDemande::forceCreate(['demande_id' => $demande->id] + $etat);

        return $demande->fresh();
    }

    /** Demande à l'étape du PEL : soumise et annotée par la DSV. */
    private function demandeChezPel(array $etat = []): Demande
    {
        return $this->demande(['demandeur_cree_demande' => true, 'dsv_annoter' => true] + $etat);
    }

    /** Données valides d'un ajout (avec justificatif) ou d'une modification. */
    private function donnees(string $rubrique, bool $creation = true): array
    {
        $pdf = fn () => UploadedFile::fake()->create('piece.pdf', 20, 'application/pdf');

        $donnees = [
            'licences' => ['date_licence' => '2020-01-01', 'lieu_delivrance' => 'Nouakchott', 'autorite_id' => Autorite::min('id'), 'num_licence' => 'L-1'],
            'formations' => ['date_formation' => '2020-01-01', 'lieu' => 'Nouakchott', 'centre_formation_id' => $this->centreFormationId],
            'qualifications' => ['qualification_id' => Qualification::min('id'), 'date_examen' => '2020-01-01', 'lieu' => 'Nouakchott', 'centre_formation_id' => $this->centreFormationId],
            'aptitudes' => ['date_examen' => '2020-01-01', 'validite' => 12, 'centre_medical_id' => $this->centreMedicalId],
            'experiences' => ['nature' => 'Avion', 'total' => 100, 'six_mois' => 10, 'trois_mois' => 5],
            'competences' => ['type' => 'Anglais', 'niveau' => 4, 'date' => '2020-01-01', 'centre_formation_id' => $this->centreFormationId],
            'entrainements' => ['type' => 'Contrôle', 'date' => '2020-01-01', 'validite' => 12, 'centre_formation_id' => $this->centreFormationId],
            'documents' => $creation
                ? ['type_document_id' => [$this->typeDocumentId], 'pieces' => [$pdf()]]
                : ['piece' => $pdf()],
            'interruptions' => ['date_debut' => '2020-01-01', 'date_fin' => '2020-06-01', 'raison' => 'Santé'],
            'maintenances' => ['date_debut' => '2020-01-01', 'date_fin' => '2020-06-01', 'description_maintenance' => 'Visites'],
            'employeurs' => ['periode_du' => '2020-01-01', 'periode_au' => '2021-01-01', 'fonction' => 'Pilote', 'employeur' => 'Compagnie'],
        ][$rubrique];

        if ($creation && $rubrique !== 'documents') {
            $donnees['document'] = $pdf();
        }

        return $donnees;
    }

    /** Élément existant de la rubrique sur la demande. */
    private function element(string $rubrique, Demande $demande, array $decision = [])
    {
        $modele = DossierDemandeService::RUBRIQUES[$rubrique]['modele'];
        $champs = collect($this->donnees($rubrique))->except(['document', 'pieces', 'type_document_id'])->all();
        if ($rubrique === 'documents') {
            $champs = ['type_document_id' => $this->typeDocumentId, 'url' => 'documents/a.pdf'];
        }

        return $modele::forceCreate($champs + ['demande_id' => $demande->id] + $decision);
    }

    private function modifier(string $prefixe, string $rubrique, $element)
    {
        $methode = $rubrique === 'qualifications' ? 'post' : 'put';

        return $this->withHeaders(['Accept' => 'application/json'])
            ->{$methode}(route($prefixe . 'update_' . $rubrique, $element->id), $this->donnees($rubrique, false));
    }

    private function supprimer(string $prefixe, string $rubrique, $element)
    {
        return $this->withHeaders(['Accept' => 'application/json'])->delete(route($prefixe . 'destroy_' . $rubrique, $element->id));
    }

    /** @dataProvider rubriques */
    public function test_le_demandeur_gere_le_dossier_de_sa_demande_non_soumise(string $rubrique): void
    {
        $demande = $this->demande();
        $modele = DossierDemandeService::RUBRIQUES[$rubrique]['modele'];
        $this->flushSession()->actingAs($demande->demandeur->user);

        $this->withHeaders(['Accept' => 'application/json'])
            ->post(route('user.store_' . $rubrique), $this->donnees($rubrique) + ['demande_id' => $demande->id])
            ->assertOk()->assertJsonStructure(['success']);
        $this->assertTrue($modele::where('demande_id', $demande->id)->exists());

        // L'élément que le demandeur vient d'ajouter est « à vérifier » : il peut le corriger et le retirer.
        $element = $modele::where('demande_id', $demande->id)->firstOrFail();
        $this->assertNull($element->valider);
        $this->modifier('user.', $rubrique, $element)->assertOk();
        $this->supprimer('user.', $rubrique, $element)->assertOk();
        $this->assertNull($modele::find($element->id));
    }

    /** @dataProvider rubriques */
    public function test_le_demandeur_ne_touche_ni_au_dossier_d_un_autre_ni_a_sa_demande_soumise(string $rubrique): void
    {
        $autre = $this->demande();
        $element = $this->element($rubrique, $autre);
        $intrus = $this->demande()->demandeur->user;
        $soumise = $this->demande(['demandeur_cree_demande' => true]);

        $this->flushSession()->actingAs($intrus);
        $this->withHeaders(['Accept' => 'application/json'])
            ->post(route('user.store_' . $rubrique), $this->donnees($rubrique) + ['demande_id' => $autre->id])
            ->assertForbidden();
        $this->modifier('user.', $rubrique, $element)->assertForbidden();
        $this->supprimer('user.', $rubrique, $element)->assertForbidden();
        $this->assertNotNull($element->fresh());

        $this->flushSession()->actingAs($soumise->demandeur->user);
        $this->withHeaders(['Accept' => 'application/json'])
            ->post(route('user.store_' . $rubrique), $this->donnees($rubrique) + ['demande_id' => $soumise->id])
            ->assertForbidden();
    }

    /**
     * Fichier réel, dont le type est lu dans le contenu comme en production :
     * UploadedFile::fake() le déduirait du nom et laisserait passer un faux PDF.
     */
    private function envoi(string $nom, string $contenu): UploadedFile
    {
        $chemin = tempnam(sys_get_temp_dir(), 'dossier');
        file_put_contents($chemin, $contenu);
        $this->beforeApplicationDestroyed(fn () => @unlink($chemin));

        return new UploadedFile($chemin, $nom, 'application/pdf', null, true);
    }

    /** @dataProvider rubriques */
    public function test_seul_un_pdf_est_accepte_en_justificatif(string $rubrique): void
    {
        $demande = $this->demande();
        $modele = DossierDemandeService::RUBRIQUES[$rubrique]['modele'];
        $element = $this->element($rubrique, $demande, ['valider' => null]);
        $nombre = $modele::where('demande_id', $demande->id)->count();
        $methode = $rubrique === 'qualifications' ? 'post' : 'put';
        $documents = $rubrique === 'documents';

        $this->flushSession()->actingAs($demande->demandeur->user)->withHeaders(['Accept' => 'application/json']);
        foreach (['page.html' => '<html></html>', 'script.php' => '<?php echo 1;', 'faux.pdf' => '<?php echo 1;'] as $nom => $contenu) {
                        $this->post(route('user.store_' . $rubrique), array_merge($this->donnees($rubrique), [
                'demande_id' => $demande->id,
            ], $documents ? ['pieces' => [$this->envoi($nom, $contenu)]] : ['document' => $this->envoi($nom, $contenu)]))
                ->assertStatus(422)->assertJsonValidationErrors($documents ? 'pieces.0' : 'document');

            $this->{$methode}(route('user.update_' . $rubrique, $element->id), array_merge(
                $this->donnees($rubrique, false),
                [$documents ? 'piece' : 'document' => $this->envoi($nom, $contenu)]
            ))->assertStatus(422)->assertJsonValidationErrors($documents ? 'piece' : 'document');
        }

        $this->assertSame($nombre, $modele::where('demande_id', $demande->id)->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_l_extension_d_une_piece_est_fixee_par_le_serveur(): void
    {
        $demande = $this->demande();

        // Contenu PDF sous un nom trompeur : enregistré en .pdf.
        $this->flushSession()->actingAs($demande->demandeur->user)->withHeaders(['Accept' => 'application/json'])
            ->post(route('user.store_documents'), [
                'demande_id' => $demande->id,
                'type_document_id' => [$this->typeDocumentId],
                'pieces' => [$this->envoi('piece.html', "%PDF-1.4\n%%EOF")],
            ])->assertOk();

        $url = \App\Models\Document::where('demande_id', $demande->id)->value('url');
        $this->assertStringEndsWith('.pdf', $url);
        Storage::disk('public')->assertExists($url);
    }

    public function test_deux_pieces_du_meme_type_envoyees_ensemble_sont_conservees(): void
    {
        $demande = $this->demande();
        $this->flushSession()->actingAs($demande->demandeur->user)->withHeaders(['Accept' => 'application/json'])
            ->post(route('user.store_documents'), [
                'demande_id' => $demande->id,
                'type_document_id' => [$this->typeDocumentId, $this->typeDocumentId],
                'pieces' => [$this->envoi('a.pdf', "%PDF-1.4\na"), $this->envoi('b.pdf', "%PDF-1.4\nb")],
            ])->assertOk();

        $urls = \App\Models\Document::where('demande_id', $demande->id)->pluck('url');
        $this->assertCount(2, $urls->unique());
        $urls->each(fn ($url) => Storage::disk('public')->assertExists($url));
    }

    public function test_la_decision_et_la_demande_ne_viennent_pas_du_formulaire(): void
    {
        $demande = $this->demande();
        $autre = $this->demande();

        $this->flushSession()->actingAs($demande->demandeur->user)->withHeaders(['Accept' => 'application/json'])
            ->post(route('user.store_licences'), $this->donnees('licences') + [
                'demande_id' => $demande->id, 'valider' => 1, 'motif' => 'forcé',
            ])->assertOk();

        $licence = \App\Models\LicenceDemandeur::where('demande_id', $demande->id)->firstOrFail();
        $this->assertNull($licence->valider);
        $this->assertNull($licence->motif);
        $this->assertSame(0, \App\Models\LicenceDemandeur::where('demande_id', $autre->id)->count());
    }

    /** @dataProvider rubriques */
    public function test_le_pel_modifie_le_dossier_a_son_etape_et_l_element_repasse_a_verifier(string $rubrique): void
    {
        $demande = $this->demandeChezPel();
        $modele = DossierDemandeService::RUBRIQUES[$rubrique]['modele'];
        $this->flushSession()->actingAs($this->compte('admin', true));

        $this->withHeaders(['Accept' => 'application/json'])
            ->post(route('admin.dossier.store_' . $rubrique, $demande->id), $this->donnees($rubrique))
            ->assertOk();
        $this->assertTrue($modele::where('demande_id', $demande->id)->exists());

        $element = $this->element($rubrique, $demande, ['valider' => 1, 'motif' => 'Ancienne décision']);
        $this->modifier('admin.dossier.', $rubrique, $element)->assertOk();
        $element->refresh();
        $this->assertNull($element->valider, 'Un élément modifié repasse à vérifier.');
        $this->assertNull($element->motif);
        $this->assertTrue(Activity::where('demande_id', $demande->id)->where('action', 'dossier_modifier')->where('type', $rubrique)->exists());

        $this->supprimer('admin.dossier.', $rubrique, $element)->assertOk();
        $this->assertNull($modele::find($element->id));
        $this->assertTrue(Activity::where('demande_id', $demande->id)->where('action', 'dossier_supprimer')->exists());
    }

    public function test_le_pel_n_agit_qu_a_son_etape_et_seul_le_pel_agit(): void
    {
        $pel = $this->compte('admin', true);
        $avantDsv = $this->demande(['demandeur_cree_demande' => true]);
        $valideeParPel = $this->demandeChezPel(['pel_valider' => true]);
        $aSonEtape = $this->demandeChezPel();

        foreach ([$avantDsv, $valideeParPel] as $demande) {
            $this->flushSession()->actingAs($pel)->withHeaders(['Accept' => 'application/json'])
                ->post(route('admin.dossier.store_licences', $demande->id), $this->donnees('licences'))
                ->assertForbidden();
            $this->supprimer('admin.dossier.', 'licences', $this->element('licences', $demande))->assertForbidden();
        }

        $this->flushSession()->actingAs($this->compte('admin'))->withHeaders(['Accept' => 'application/json'])
            ->post(route('admin.dossier.store_licences', $aSonEtape->id), $this->donnees('licences'))
            ->assertForbidden();
    }

    public function test_le_pel_ne_modifie_pas_une_visite_validee_par_l_evaluateur(): void
    {
        $demande = $this->demandeChezPel();
        $visite = $this->element('aptitudes', $demande, ['valider_evaluateur' => true]);
        $this->assertInstanceOf(MedicalExamination::class, $visite);

        $this->flushSession()->actingAs($this->compte('admin', true));
        $this->modifier('admin.dossier.', 'aptitudes', $visite)
            ->assertForbidden()->assertJsonFragment(['message' => __('trans.visite_validee_evaluateur')]);
        $this->supprimer('admin.dossier.', 'aptitudes', $visite)->assertForbidden();
    }

    public function test_le_demandeur_ne_modifie_pas_non_plus_une_visite_validee_par_l_evaluateur(): void
    {
        // Demande rejetée puis rendue au demandeur : la décision médicale reste acquise.
        $demande = $this->demande();
        $visite = $this->element('aptitudes', $demande, ['valider' => null, 'valider_evaluateur' => true]);

        $this->flushSession()->actingAs($demande->demandeur->user);
        $this->modifier('user.', 'aptitudes', $visite)
            ->assertForbidden()->assertJsonFragment(['message' => __('trans.visite_validee_evaluateur')]);
        $this->supprimer('user.', 'aptitudes', $visite)->assertForbidden();
        $this->assertNotNull($visite->fresh());
    }

    public function test_la_lecture_d_une_qualification_suit_le_droit_de_la_modifier(): void
    {
        $demande = $this->demande();
        $qualification = $this->element('qualifications', $demande, ['valider' => null]);
        $chezPel = $this->demandeChezPel();
        $qualificationPel = $this->element('qualifications', $chezPel);

        $this->flushSession()->actingAs($demande->demandeur->user)
            ->getJson(route('user.get_qualification', $qualification->id))
            ->assertOk()->assertJson(['id' => $qualification->id]);
        $this->flushSession()->actingAs($this->demande()->demandeur->user)
            ->getJson(route('user.get_qualification', $qualification->id))
            ->assertForbidden();
        $this->flushSession()->actingAs($this->compte('admin', true))
            ->getJson(route('admin.dossier.get_qualification', $qualificationPel->id))
            ->assertOk()->assertJson(['id' => $qualificationPel->id]);
    }

    public function test_le_journal_ne_garde_que_les_champs_modifies(): void
    {
        $demande = $this->demandeChezPel();
        $licence = $this->element('licences', $demande, ['valider' => 1, 'motif' => 'Ancienne décision']);
        \Illuminate\Support\Facades\Log::spy();

        $this->flushSession()->actingAs($this->compte('admin', true));
        $this->modifier('admin.dossier.', 'licences', $licence)->assertOk();

        // Mêmes valeurs saisies : seule la décision change (remise à vérifier).
        \Illuminate\Support\Facades\Log::shouldHaveReceived('info')->withArgs(function ($message, $contexte) {
            return ($contexte['action'] ?? null) === 'dossier_modifier'
                && array_keys($contexte['changements']) === ['valider', 'motif']
                && $contexte['changements']['motif'] === ['Ancienne décision', null]
                && !array_key_exists('avant', $contexte);
        })->once();
    }

    public function test_les_ecrans_du_pel_et_du_demandeur(): void
    {
        $pel = $this->compte('admin', true);
        $aSonEtape = $this->demandeChezPel();
        $avantDsv = $this->demande(['demandeur_cree_demande' => true]);

        $this->flushSession()->actingAs($pel)->get(route('admin.dossier.edit', $aSonEtape->id))->assertOk()
            ->assertSee(route('admin.dossier.store_licences', $aSonEtape->id), false)
            ->assertSee(route('demandes.show', $aSonEtape->id), false)
            ->assertDontSee('sendModal-' . $aSonEtape->id, false);
        $this->get(route('admin.dossier.edit', $avantDsv->id))->assertForbidden();

        $this->get(route('demandes.show', $aSonEtape->id))->assertOk()
            ->assertSee(route('admin.dossier.edit', $aSonEtape->id), false);
        $this->get(route('demandes.show', $avantDsv->id))->assertOk()
            ->assertDontSee(route('admin.dossier.edit', $avantDsv->id), false);

        $demande = $this->demande();
        $this->flushSession()->actingAs($demande->demandeur->user)->get(route('user.licences.edit', $demande->id))->assertOk()
            ->assertSee(route('user.store_licences'), false);
        $this->flushSession()->actingAs($this->demande()->demandeur->user)
            ->get(route('user.licences.edit', $demande->id))->assertForbidden();
    }
}
