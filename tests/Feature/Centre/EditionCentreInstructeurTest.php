<?php

namespace Tests\Feature\Centre;

use App\Models\CentreFormation;
use App\Models\CentreLicence;
use App\Models\DispositifFormation;
use App\Models\TypeLicence;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Modification côté admin d'un instructeur (son compte est conservé) et modification,
 * dans l'espace centre/instructeur, des licences et des dispositifs de formation.
 */
class EditionCentreInstructeurTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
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

    private function en(User $user): self
    {
        return $this->flushSession()->actingAs($user);
    }

    private function instructeur(): CentreFormation
    {
        return CentreFormation::create([
            'libelle' => 'Instructeur ' . uniqid(),
            'type' => CentreFormation::TYPE_INSTRUCTEUR,
            'user_id' => $this->compte('instructeur')->id,
        ]);
    }

    private function centre(): CentreFormation
    {
        return CentreFormation::create(['libelle' => 'Centre ' . uniqid(), 'user_id' => $this->compte('centre')->id]);
    }

    private function licenceDe(CentreFormation $centre): CentreLicence
    {
        return CentreLicence::forceCreate([
            'centre_formation_id' => $centre->id, 'type_licence_id' => TypeLicence::min('id'),
            'date_obtention' => '2025-01-01', 'date_expiration' => '2027-01-01',
            'document_justificatif' => 'centre/licences/ancien.pdf', 'statut' => 'actif',
        ]);
    }

    private function simulateur(): int
    {
        return DB::table('simulateurs')->insertGetId([
            'libelle' => 'Simulateur ' . uniqid(), 'date_delivrance_initiale' => '2024-01-01',
            'date_expiration' => '2028-01-01', 'compagnie' => 'Global',
            'type_avion_id' => DB::table('type_avions')->insertGetId(['code' => 'T' . rand(100, 999)]),
        ]);
    }

    private function dispositifDe(CentreFormation $centre): DispositifFormation
    {
        return DispositifFormation::forceCreate([
            'centre_formation_id' => $centre->id, 'simulateur_id' => $this->simulateur(),
            'date_acquisition' => '2024-01-01', 'date_derniere_certification' => '2025-01-01',
            'date_expiration_certification' => '2026-12-31',
            'certificat_document' => 'dispositifs/certificats/ancien.pdf', 'statut' => 'operationnel',
        ]);
    }

    /** Données valides du formulaire de dispositif. */
    private function formulaireDispositif(array $surcharges = []): array
    {
        return $surcharges + [
            'simulateur_id' => $this->simulateur(), 'date_acquisition' => '2024-02-01',
            'date_derniere_certification' => '2025-06-01', 'date_expiration_certification' => '2027-06-01',
            'statut' => 'maintenance', 'notes' => 'Révision moteur',
        ];
    }

    // --- Admin : modification d'un instructeur ---

    public function test_l_admin_ouvre_la_modification_d_un_instructeur_avec_son_compte(): void
    {
        $instructeur = $this->instructeur();

        $this->en($this->compte('admin'))
            ->get(route('centre-formations.edit', $instructeur->id))
            ->assertOk()
            ->assertSee($instructeur->user->email);
    }

    public function test_modifier_un_instructeur_garde_son_compte_et_son_type(): void
    {
        $instructeur = $this->instructeur();
        $compte = $instructeur->user_id;

        $this->en($this->compte('admin'))
            ->patch(route('centre-formations.update', $instructeur->id), [
                'libelle' => 'Nouveau libellé',
                'user_id' => $this->compte('centre')->id,   // envoyé de force : ignoré
                'type' => CentreFormation::TYPE_CENTRE,      // envoyé de force : ignoré
            ])
            ->assertRedirect(route('centre-formations.index'));

        $instructeur->refresh();
        $this->assertSame('Nouveau libellé', $instructeur->libelle);
        $this->assertSame($compte, $instructeur->user_id);
        $this->assertTrue($instructeur->estInstructeur());
    }

    public function test_un_centre_ne_peut_etre_rattache_qu_a_un_compte_centre(): void
    {
        $centre = $this->centre();

        $this->en($this->compte('admin'))
            ->patch(route('centre-formations.update', $centre->id), [
                'libelle' => 'Centre', 'user_id' => $this->compte('instructeur')->id,
            ])
            ->assertSessionHasErrors('user_id');
    }

    // --- Espace : licences du centre ---

    public function test_l_instructeur_modifie_une_licence_de_son_espace(): void
    {
        $instructeur = $this->instructeur();
        $licence = $this->licenceDe($instructeur);

        $this->en($instructeur->user)
            ->put(route('centre.licences.update', $licence->id), [
                'type_licence_id' => $licence->type_licence_id,
                'date_obtention' => '2025-03-01', 'date_expiration' => '2028-03-01',
            ])
            ->assertRedirect(route('centre.licences'));

        $licence->refresh();
        $this->assertSame('2028-03-01', $licence->date_expiration->format('Y-m-d'));
        $this->assertSame('centre/licences/ancien.pdf', $licence->document_justificatif);
    }

    public function test_l_instructeur_ne_modifie_pas_la_licence_d_un_autre_centre(): void
    {
        $licence = $this->licenceDe($this->centre());

        $this->en($this->instructeur()->user)
            ->put(route('centre.licences.update', $licence->id), [
                'type_licence_id' => $licence->type_licence_id,
                'date_obtention' => '2025-03-01', 'date_expiration' => '2028-03-01',
            ])
            ->assertRedirect();   // findOrFail capturé par le contrôleur : retour arrière avec erreur

        $this->assertSame('2027-01-01', $licence->fresh()->date_expiration->format('Y-m-d'));
    }

    // --- Espace : dispositifs ---

    public function test_l_instructeur_modifie_un_dispositif_et_son_statut(): void
    {
        $instructeur = $this->instructeur();
        $dispositif = $this->dispositifDe($instructeur);

        $this->en($instructeur->user)
            ->put(route('centre.dispositifs.update', $dispositif->id), $this->formulaireDispositif())
            ->assertRedirect(route('centre.dispositifs'));

        $dispositif->refresh();
        $this->assertSame(DispositifFormation::STATUT_MAINTENANCE, $dispositif->statut);
        $this->assertSame('Révision moteur', $dispositif->notes);
        $this->assertSame('2027-06-01', $dispositif->date_expiration_certification->format('Y-m-d'));
        $this->assertSame('dispositifs/certificats/ancien.pdf', $dispositif->certificat_document);
    }

    public function test_un_nouveau_certificat_remplace_l_ancien(): void
    {
        $instructeur = $this->instructeur();
        $dispositif = $this->dispositifDe($instructeur);

        $this->en($instructeur->user)
            ->put(route('centre.dispositifs.update', $dispositif->id), $this->formulaireDispositif([
                'certificat_document' => UploadedFile::fake()->create('nouveau.pdf', 100, 'application/pdf'),
            ]))
            ->assertRedirect(route('centre.dispositifs'));

        $this->assertNotSame('dispositifs/certificats/ancien.pdf', $dispositif->fresh()->certificat_document);
        Storage::disk('public')->assertExists($dispositif->fresh()->certificat_document);
    }

    public function test_l_instructeur_ne_modifie_pas_le_dispositif_d_un_autre_centre(): void
    {
        $dispositif = $this->dispositifDe($this->centre());

        $this->en($this->instructeur()->user)
            ->put(route('centre.dispositifs.update', $dispositif->id), $this->formulaireDispositif())
            ->assertNotFound();

        $this->assertSame(DispositifFormation::STATUT_OPERATIONNEL, $dispositif->fresh()->statut);
    }

    public function test_l_ajout_d_un_dispositif_enregistre_le_statut_choisi(): void
    {
        $instructeur = $this->instructeur();

        $this->en($instructeur->user)
            ->post(route('centre.dispositifs.store'), $this->formulaireDispositif([
                'statut' => 'hors_service',
                'certificat_document' => UploadedFile::fake()->create('certificat.pdf', 100, 'application/pdf'),
            ]))
            ->assertRedirect(route('centre.dispositifs'));

        $this->assertSame('hors_service', DispositifFormation::where('centre_formation_id', $instructeur->id)->value('statut'));
    }

    public function test_les_listes_affichent_les_boutons_modifier(): void
    {
        $instructeur = $this->instructeur();
        $this->licenceDe($instructeur);
        $this->dispositifDe($instructeur);

        $this->en($instructeur->user)->get(route('centre.licences'))
            ->assertOk()->assertSee('edit-licence', false)->assertDontSee('view-licence', false);
        $this->get(route('centre.dispositifs'))
            ->assertOk()->assertSee('edit-dispositif', false)->assertDontSee('view-dispositif', false);
    }
}
