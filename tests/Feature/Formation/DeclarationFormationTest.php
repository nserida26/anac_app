<?php

namespace Tests\Feature\Formation;

use App\Models\CentreFormation;
use App\Models\DeclarationFormation;
use App\Models\Demandeur;
use App\Models\Formation;
use App\Models\Licence;
use App\Models\ParticipantDeclaration;
use App\Models\TypeFormation;
use App\Models\User;
use App\Services\RechercheTitulaireService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Cahier SGDLA, lot 5 : déclaration de formation par un centre (titulaires et non-titulaires),
 * décision du PEL par participant, recherche rapide commune.
 */
class DeclarationFormationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('prive');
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

    private function en(User $user): self
    {
        return $this->flushSession()->actingAs($user);
    }

    private function centre(string $type = CentreFormation::TYPE_CENTRE): CentreFormation
    {
        $role = $type === CentreFormation::TYPE_INSTRUCTEUR ? 'instructeur' : 'centre';

        return CentreFormation::create(['libelle' => 'Centre ' . uniqid(), 'type' => $type, 'user_id' => $this->compte($role)->id]);
    }

    private function titulaire(string $nom, ?string $licence = null): Demandeur
    {
        $demandeur = Demandeur::forceCreate([
            'np' => $nom, 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);
        if ($licence) {
            Licence::forceCreate([
                'categorie_licence' => 'Pilote', 'machine_licence' => 'Avion', 'type_licence' => 'CPL(A)',
                'numero_licence' => $licence, 'np' => $nom, 'date_naissance' => '1985-01-01', 'adresse' => 'Nouakchott',
                'nationalite' => 'Mauritanienne', 'signature_dg' => 's', 'signature_dsv' => 's', 'cachet' => 'c',
                'date_deliverance' => now()->subYear(), 'date_expiration' => now()->addYear(), 'demandeur_id' => $demandeur->id,
                'licence_valide' => true, 'licence_bloque' => false,
            ]);
        }

        return $demandeur;
    }

    private function pdf(string $nom = 'doc.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($nom, 40, 'application/pdf');
    }

    private function declarer(CentreFormation $centre, array $participants, array $surcharges = [])
    {
        return $this->en($centre->user)->post(route('centre.store'), $surcharges + [
            'type_formation_id' => TypeFormation::min('id'),
            'date_formation' => now()->subDay()->toDateString(),
            'lieu' => 'Nouakchott',
            'document' => $this->pdf(),
            'participants' => $participants,
        ]);
    }

    private function nonTitulaire(string $nni = '1234567890'): array
    {
        return ['type' => 'non_titulaire', 'nom' => 'Ould Test', 'prenom' => 'Ahmed', 'date_naissance' => '2000-05-05', 'nni' => $nni];
    }

    // --- Déclaration (centre) ---

    public function test_un_centre_declare_une_formation_pour_titulaires_et_non_titulaire(): void
    {
        $centre = $this->centre();
        $a = $this->titulaire('Titulaire A');
        $b = $this->titulaire('Titulaire B');

        $this->declarer($centre, [
            ['type' => 'titulaire', 'demandeur_id' => $a->id, 'attestation' => $this->pdf('a.pdf')],
            ['type' => 'titulaire', 'demandeur_id' => $b->id],
            $this->nonTitulaire(),
        ])->assertRedirect(route('centre.declarations.index'))->assertSessionHas('success');

        $declaration = DeclarationFormation::where('centre_formation_id', $centre->id)->firstOrFail();
        $this->assertSame(DeclarationFormation::SOUMISE, $declaration->statut);
        $this->assertSame(3, $declaration->participants()->count());
        Storage::disk('public')->assertExists($declaration->document);
        $this->assertNotNull($declaration->participants()->where('demandeur_id', $a->id)->value('attestation'));
        $this->assertSame('1234567890', $declaration->participants()->whereNull('demandeur_id')->value('nni'));
    }

    public function test_un_instructeur_declare_aussi_depuis_son_espace(): void
    {
        $instructeur = $this->centre(CentreFormation::TYPE_INSTRUCTEUR);

        $this->declarer($instructeur, [['type' => 'titulaire', 'demandeur_id' => $this->titulaire('Stagiaire')->id]])
            ->assertSessionHas('success');
        $this->assertSame(1, DeclarationFormation::where('centre_formation_id', $instructeur->id)->count());
    }

    public function test_regles_de_saisie_des_participants(): void
    {
        $centre = $this->centre();
        $titulaire = $this->titulaire('Doublon');

        $this->declarer($centre, [])->assertSessionHasErrors('participants');
        $this->declarer($centre, [$this->nonTitulaire('12AB')])->assertSessionHasErrors('participants.0.nni');
        $this->declarer($centre, [['type' => 'non_titulaire', 'nom' => 'X']])
            ->assertSessionHasErrors(['participants.0.prenom', 'participants.0.date_naissance', 'participants.0.nni']);
        $this->declarer($centre, [
            ['type' => 'titulaire', 'demandeur_id' => $titulaire->id],
            ['type' => 'titulaire', 'demandeur_id' => $titulaire->id],
        ])->assertSessionHas('error');
        $this->declarer($centre, [['type' => 'titulaire', 'demandeur_id' => $titulaire->id]], ['document' => null])
            ->assertSessionHasErrors('document');

        $this->assertSame(0, DeclarationFormation::where('centre_formation_id', $centre->id)->count());
    }

    public function test_un_centre_ne_voit_pas_la_declaration_d_un_autre(): void
    {
        $centre = $this->centre();
        $this->declarer($centre, [['type' => 'titulaire', 'demandeur_id' => $this->titulaire('Prive')->id]]);
        $declaration = DeclarationFormation::where('centre_formation_id', $centre->id)->firstOrFail();

        $this->en($centre->user)->get(route('centre.declarations.show', $declaration))->assertOk();
        $this->en($this->centre()->user)->get(route('centre.declarations.show', $declaration))->assertForbidden();
    }

    // --- Décision du PEL ---

    public function test_le_pel_valide_et_rejette_par_participant(): void
    {
        $centre = $this->centre();
        $a = $this->titulaire('Valide Individuel');
        $b = $this->titulaire('Valide Collectif');
        $this->declarer($centre, [
            ['type' => 'titulaire', 'demandeur_id' => $a->id, 'attestation' => $this->pdf('a.pdf')],
            ['type' => 'titulaire', 'demandeur_id' => $b->id],
            $this->nonTitulaire(),
        ]);
        $declaration = DeclarationFormation::where('centre_formation_id', $centre->id)->firstOrFail();
        $participant = fn (?int $demandeurId) => $declaration->participants()->where('demandeur_id', $demandeurId)->first();
        $pel = $this->compte('admin', true);
        $decider = fn (ParticipantDeclaration $p, array $donnees) => $this->en($pel)->patch(route('declarations_formation.decider', $p), $donnees);

        $this->en($pel)->get(route('declarations_formation.show', $declaration))->assertOk()->assertSee('Valide Individuel');

        $decider($participant($a->id), ['decision' => 'valider'])->assertSessionHas('success');
        $formationA = Formation::findOrFail($participant($a->id)->formation_id);
        $this->assertSame($centre->id, (int) $formationA->centre_formation_id);
        $this->assertSame($participant($a->id)->attestation, $formationA->attestation, 'Attestation individuelle');

        $decider($participant($b->id), ['decision' => 'valider']);
        $this->assertSame($declaration->document, Formation::findOrFail($participant($b->id)->formation_id)->attestation, 'Document collectif à défaut');

        $decider($participant(null), ['decision' => 'rejeter'])->assertSessionHasErrors('motif_rejet');
        $this->assertSame(DeclarationFormation::SOUMISE, $declaration->fresh()->statut);

        $decider($participant(null), ['decision' => 'rejeter', 'motif_rejet' => 'NNI introuvable'])->assertSessionHas('success');
        $this->assertSame(ParticipantDeclaration::REJETEE, $participant(null)->statut);
        $this->assertNull($participant(null)->formation_id);
        $this->assertSame(DeclarationFormation::TRAITEE, $declaration->fresh()->statut, 'Traitée quand tous les participants ont une décision');
    }

    public function test_tout_valider_et_non_titulaire_valide_sans_formation(): void
    {
        $centre = $this->centre();
        $this->declarer($centre, [['type' => 'titulaire', 'demandeur_id' => $this->titulaire('Tous A')->id], $this->nonTitulaire('9876543210')]);
        $declaration = DeclarationFormation::where('centre_formation_id', $centre->id)->firstOrFail();

        $this->en($this->compte('admin', true))->patch(route('declarations_formation.tout_valider', $declaration))->assertSessionHas('success');

        $this->assertSame(DeclarationFormation::TRAITEE, $declaration->fresh()->statut);
        $this->assertSame(2, $declaration->participants()->where('statut', ParticipantDeclaration::VALIDEE)->count());
        $this->assertSame(1, $declaration->participants()->whereNotNull('formation_id')->count(), 'Seul le titulaire reçoit une formation');
    }

    public function test_seul_le_pel_decide(): void
    {
        $centre = $this->centre();
        $this->declarer($centre, [['type' => 'titulaire', 'demandeur_id' => $this->titulaire('Non Pel')->id]]);
        $declaration = DeclarationFormation::where('centre_formation_id', $centre->id)->firstOrFail();

        $this->en($this->compte('admin'))->get(route('declarations_formation.show', $declaration))->assertOk();
        $this->en($this->compte('admin'))
            ->patch(route('declarations_formation.decider', $declaration->participants()->first()), ['decision' => 'valider'])
            ->assertForbidden();
    }

    // --- Recherche rapide commune ---

    public function test_recherche_par_nom_ou_licence_a_partir_de_deux_caracteres(): void
    {
        $titulaire = $this->titulaire('Zzrecherche Mohamed', 'ZZ-777');
        $recherche = app(RechercheTitulaireService::class);

        $this->assertSame([], $recherche->rechercher('Z'));
        $this->assertSame([$titulaire->id], array_column($recherche->rechercher('Zzrecherche'), 'id'));
        $this->assertSame([$titulaire->id], array_column($recherche->rechercher('ZZ-7'), 'id'));
        $this->assertCount(1, array_filter($recherche->rechercher('zz'), fn ($r) => $r['id'] === $titulaire->id), 'Pas de doublon nom + licence');

        $this->en($this->centre()->user)->getJson(route('centre.recherche.titulaires', ['q' => 'ZZ-777']))
            ->assertOk()->assertJsonFragment(['id' => $titulaire->id, 'licence_number' => 'ZZ-777']);
        $this->en($this->compte('user'))->getJson(route('centre.recherche.titulaires', ['q' => 'ZZ']))->assertForbidden();
    }

    public function test_les_formulaires_utilisent_le_composant_de_recherche(): void
    {
        $centre = $this->centre();
        $titulaire = $this->titulaire('Preselection');

        $this->en($centre->user)->get(route('centre.create', ['demandeur_id' => $titulaire->id]))->assertOk()
            ->assertSee('recherche-titulaire', false)->assertSee('Preselection');
        $this->en($centre->user)->get(route('centre.sollicitations.create'))->assertOk()->assertSee('recherche-titulaire', false);

        // Examinateur médical : même composant, même service de recherche
        $examinateur = $this->compte('examinateur');
        \App\Models\Examinateur::forceCreate(['np' => 'Dr Recherche', 'user_id' => $examinateur->id, 'statut_validation' => 'valide']);
        $this->en($examinateur)->get(route('examinateur.search'))->assertOk()
            ->assertSee('recherche-titulaire', false)->assertDontSee('quick_search', false);
        $this->en($examinateur)->getJson(route('examinateur.search-autocomplete', ['q' => 'Preselection']))
            ->assertOk()->assertJsonFragment(['id' => $titulaire->id]);
    }
}
