<?php

namespace Tests\Feature\ExaminateurAnac;

use App\Models\CentreFormation;
use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\DesignationExaminateur;
use App\Models\Formation;
use App\Models\Licence;
use App\Models\SollicitationExaminateur;
use App\Models\TypeLicence;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Services\DesignationExaminateurService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Cahier SGDLA, lot 2 : autorisation d'Examinateur ANAC enregistrée par l'ANAC,
 * espace de l'examinateur, sollicitation par un centre (demande → acceptation → rapport).
 */
class ExaminateurAnacTest extends TestCase
{
    use DatabaseTransactions;

    private int $typeA;
    private int $typeB;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('prive');
        Storage::fake('public');
        [$this->typeA, $this->typeB] = TypeLicence::orderBy('id')->limit(2)->pluck('id')->all();
    }

    private function compte(?string $role = null): User
    {
        $user = User::forceCreate([
            'email' => ($role ?: 'compte') . '.' . uniqid() . '@example.invalid',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        if ($role) {
            $user->assignRole($role);
        }

        return $user;
    }

    /**
     * Titulaire avec, par défaut, une licence valide du type A portant une « Qualification instructeur »
     * passée il y a 6 mois (donc en cours). $examenQualif = null : licence sans qualification instructeur.
     */
    private function titulaire(array $roles = ['user'], bool $licenceValide = true, ?string $examenQualif = 'now', ?int $typeLicence = null): Demandeur
    {
        $compte = $this->compte();
        $compte->assignRole($roles);
        $demandeur = Demandeur::forceCreate([
            'np' => 'Titulaire ' . uniqid(), 'date_naissance' => '1980-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $compte->id,
        ]);
        if ($licenceValide) {
            $this->licence($demandeur, $typeLicence ?? $this->typeA, $examenQualif === 'now' ? now()->subMonths(6)->toDateString() : $examenQualif);
        }

        return $demandeur;
    }

    /** Licence valide du type donné ; avec une « Qualification instructeur » passée à $dateExamenQualif si fournie. */
    private function licence(Demandeur $demandeur, int $typeLicence, ?string $dateExamenQualif): void
    {
        $demande = Demande::forceCreate([
            'demandeur_id' => $demandeur->id, 'code' => 'LIC-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => 1,
            'type_licence_id' => $typeLicence, 'status' => 'Valider',
        ]);
        Licence::forceCreate([
            'categorie_licence' => 'Pilote', 'machine_licence' => 'Avion', 'type_licence' => 'CPL(A)',
            'numero_licence' => 'TEST-' . uniqid(), 'np' => $demandeur->np, 'date_naissance' => '1980-01-01',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'signature_dg' => 's', 'signature_dsv' => 's',
            'cachet' => 'c', 'date_deliverance' => now()->subYear(), 'date_expiration' => now()->addYear(),
            'demandeur_id' => $demandeur->id, 'demande_id' => $demande->id, 'licence_valide' => true, 'licence_bloque' => false,
        ]);
        if ($dateExamenQualif) {
            DB::table('qualification_demandeurs')->insert([
                'demande_id' => $demande->id,
                'qualification_id' => DB::table('qualifications')->where('libelle', DesignationExaminateurService::LIBELLE_QUALIF_INSTRUCTEUR)->value('id'),
                'centre_formation_id' => CentreFormation::create(['libelle' => 'Centre ' . uniqid()])->id,
                'lieu' => 'Nouakchott',
                'date_examen' => $dateExamenQualif,
            ]);
        }
    }

    /** Change d'acteur : AuthenticateSession déconnecte si la session vient d'un autre compte. */
    private function en(User $user): self
    {
        return $this->flushSession()->actingAs($user);
    }

    private function enregistrerAutorisation(Demandeur $demandeur, array $surcharges = [])
    {
        return $this->en($this->compte('admin'))->post(route('demandeurs.designations.store', $demandeur), $surcharges + [
            'numero' => 'EXA-' . uniqid(),
            'types_licence' => [$this->typeA],
            'date_debut' => now()->subMonth()->toDateString(),
            'date_fin' => now()->addYear()->toDateString(),
            'document' => UploadedFile::fake()->create('autorisation.pdf', 50, 'application/pdf'),
        ]);
    }

    private function examinateurAutorise(): Demandeur
    {
        $examinateur = $this->titulaire(['user', 'instructeur']);
        $this->enregistrerAutorisation($examinateur)->assertSessionHas('success');

        return $examinateur->fresh();
    }

    private function centre(): CentreFormation
    {
        return CentreFormation::create(['libelle' => 'Centre ' . uniqid(), 'user_id' => $this->compte('centre')->id]);
    }

    private function solliciter(CentreFormation $centre, Demandeur $examinateur, array $surcharges = [])
    {
        return $this->en($centre->user)->post(route('centre.sollicitations.store'), $surcharges + [
            'designation_examinateur_id' => $examinateur->designationsExaminateur()->value('id'),
            'demandeur_id' => $this->titulaire()->id,
            'type_licence_id' => $this->typeA,
            'date_examen' => now()->addWeek()->toDateString(),
        ]);
    }

    // --- Autorisation (ANAC) ---

    public function test_l_anac_enregistre_l_autorisation_et_donne_le_role(): void
    {
        $examinateur = $this->examinateurAutorise();

        $autorisation = $examinateur->designationsExaminateur()->first();
        $this->assertNotNull($autorisation->numero);
        Storage::disk('prive')->assertExists($autorisation->document);
        $this->assertTrue($examinateur->user->fresh()->hasRole('examinateur_anac'));
        $this->assertTrue($examinateur->estExaminateurDesigne(null, $this->typeA));
        $this->assertFalse($examinateur->estExaminateurDesigne(null, $this->typeB), 'Limitée aux types de licence autorisés.');
    }

    public function test_seul_un_instructeur_agree_peut_etre_autorise(): void
    {
        $titulaire = $this->titulaire(['user']);

        $this->enregistrerAutorisation($titulaire)->assertSessionHas('error');

        $this->assertSame(0, $titulaire->designationsExaminateur()->count());
        $this->assertFalse($titulaire->user->fresh()->hasRole('examinateur_anac'));
    }

    public function test_les_champs_de_l_autorisation_sont_obligatoires(): void
    {
        $this->enregistrerAutorisation($this->titulaire(['user', 'instructeur']), ['numero' => '', 'document' => null])
            ->assertSessionHasErrors(['numero', 'document']);
    }

    public function test_le_retrait_de_la_derniere_autorisation_retire_le_role(): void
    {
        $examinateur = $this->examinateurAutorise();

        $this->en($this->compte('admin'))
            ->delete(route('demandeurs.designations.retirer', $examinateur->designationsExaminateur()->first()))
            ->assertSessionHas('success');

        $this->assertFalse($examinateur->user->fresh()->hasRole('examinateur_anac'));
        $this->assertSame(1, $examinateur->designationsExaminateur()->count(), 'Le retrait est historisé, pas supprimé.');
    }

    public function test_le_document_d_autorisation_est_reserve_a_l_anac_et_a_l_examinateur(): void
    {
        $examinateur = $this->examinateurAutorise();
        $autorisation = $examinateur->designationsExaminateur()->first();

        $this->en($examinateur->user)->get(route('examinateur_anac.autorisations.document', $autorisation))->assertOk();
        $this->en($this->compte('admin'))->get(route('demandeurs.designations.document', $autorisation))->assertOk();

        $autre = $this->examinateurAutorise();
        $this->en($autre->user)->get(route('examinateur_anac.autorisations.document', $autorisation))->assertForbidden();
    }

    // --- Espace et sollicitations ---

    public function test_l_espace_examinateur_est_reserve_au_role(): void
    {
        $examinateur = $this->examinateurAutorise();

        $this->en($examinateur->user)->get(route('examinateur_anac.index'))->assertOk()->assertSee('Espace Examinateur ANAC');
        $this->en($this->titulaire()->user)->get(route('examinateur_anac.index'))->assertForbidden();
    }

    public function test_cycle_complet_demande_acceptation_rapport(): void
    {
        $examinateur = $this->examinateurAutorise();
        $centre = $this->centre();

        $this->solliciter($centre, $examinateur)->assertSessionHas('success');
        $sollicitation = SollicitationExaminateur::where('centre_formation_id', $centre->id)->firstOrFail();
        $this->assertSame(SollicitationExaminateur::EN_ATTENTE, $sollicitation->statut);

        $this->en($examinateur->user)->get(route('examinateur_anac.sollicitations'))->assertOk()->assertSee($centre->libelle);
        $this->en($examinateur->user)->patch(route('examinateur_anac.sollicitations.accepter', $sollicitation))->assertSessionHas('success');
        $this->assertSame(SollicitationExaminateur::ACCEPTEE, $sollicitation->fresh()->statut);

        $this->en($examinateur->user)->post(route('examinateur_anac.sollicitations.rapport', $sollicitation), [
            'rapport' => UploadedFile::fake()->create('rapport.pdf', 50, 'application/pdf'),
            'attestation' => UploadedFile::fake()->create('attestation.pdf', 50, 'application/pdf'),
        ])->assertSessionHas('success');

        $sollicitation->refresh();
        $this->assertSame(SollicitationExaminateur::REALISEE, $sollicitation->statut);
        $formation = Formation::findOrFail($sollicitation->formation_id);
        $this->assertSame($centre->id, (int) $formation->centre_formation_id);
        $this->assertSame($examinateur->id, (int) $formation->formateur_demandeur_id);
        $this->assertSame('examinateur', $formation->qualite_formateur);
        Storage::disk('prive')->assertExists($formation->rapport);

        // Le centre consulte le rapport (FormationPolicy)
        $this->en($centre->user)->get(route('centre.sollicitations.index'))->assertOk();
        $this->en($centre->user)->get(route('formations.rapport', $formation))->assertOk();
    }

    public function test_un_centre_ne_peut_pas_solliciter_hors_des_types_autorises(): void
    {
        $examinateur = $this->examinateurAutorise();
        $centre = $this->centre();

        $this->solliciter($centre, $examinateur, ['type_licence_id' => $this->typeB])->assertSessionHas('error');

        $this->assertSame(0, SollicitationExaminateur::where('centre_formation_id', $centre->id)->count());
    }

    public function test_seul_l_examinateur_sollicite_peut_repondre(): void
    {
        $examinateur = $this->examinateurAutorise();
        $this->solliciter($this->centre(), $examinateur);
        $sollicitation = SollicitationExaminateur::latest('id')->firstOrFail();

        $this->en($this->examinateurAutorise()->user)
            ->patch(route('examinateur_anac.sollicitations.accepter', $sollicitation))
            ->assertForbidden();
    }

    public function test_une_autorisation_expiree_bloque_les_actions_mais_pas_la_consultation(): void
    {
        $examinateur = $this->examinateurAutorise();
        $this->solliciter($this->centre(), $examinateur);
        $sollicitation = SollicitationExaminateur::latest('id')->firstOrFail();

        $examinateur->designationsExaminateur()->update(['date_fin' => now()->subDay()->toDateString()]);

        $this->en($examinateur->user)->get(route('examinateur_anac.index'))->assertOk();
        $this->en($examinateur->user)
            ->patch(route('examinateur_anac.sollicitations.accepter', $sollicitation))
            ->assertSessionHas('error');
        $this->assertSame(SollicitationExaminateur::EN_ATTENTE, $sollicitation->fresh()->statut);
    }

    public function test_le_centre_peut_annuler_puis_l_examinateur_ne_peut_plus_accepter(): void
    {
        $examinateur = $this->examinateurAutorise();
        $centre = $this->centre();
        $this->solliciter($centre, $examinateur);
        $sollicitation = SollicitationExaminateur::latest('id')->firstOrFail();

        $this->en($centre->user)->patch(route('centre.sollicitations.annuler', $sollicitation))->assertSessionHas('success');
        $this->en($examinateur->user)
            ->patch(route('examinateur_anac.sollicitations.accepter', $sollicitation))
            ->assertSessionHas('error');
        $this->assertSame(SollicitationExaminateur::ANNULEE, $sollicitation->fresh()->statut);
    }

    // --- Point 3 : qualification instructeur sur la licence ---

    public function test_refus_sans_qualification_instructeur_sur_la_licence(): void
    {
        $titulaire = $this->titulaire(['user', 'instructeur'], true, null);

        $this->enregistrerAutorisation($titulaire)->assertSessionHas('error');
        $this->assertSame(0, $titulaire->designationsExaminateur()->count());
    }

    public function test_refus_avec_une_qualification_instructeur_expiree(): void
    {
        // Examen il y a 26 mois : la qualification (24 mois, fin de mois) est expirée.
        $titulaire = $this->titulaire(['user', 'instructeur'], true, now()->subMonths(26)->toDateString());

        $this->enregistrerAutorisation($titulaire)->assertSessionHas('error');
        $this->assertSame(0, $titulaire->designationsExaminateur()->count());
    }

    public function test_refus_pour_un_type_de_licence_non_couvert(): void
    {
        // Qualification instructeur sur une licence du type A seulement.
        $titulaire = $this->titulaire(['user', 'instructeur']);

        $this->enregistrerAutorisation($titulaire, ['types_licence' => [$this->typeA, $this->typeB]])->assertSessionHas('error');
        $this->assertSame(0, $titulaire->designationsExaminateur()->count());
    }

    public function test_la_fiche_admin_ne_propose_que_les_types_couverts(): void
    {
        $titulaire = $this->titulaire(['user', 'instructeur']);

        $page = $this->en($this->compte('admin'))->get(route('demandeurs.show', $titulaire->id))->assertOk();

        $this->assertSame([$this->typeA], $page->viewData('typesLicence')->pluck('id')->all());
    }

    public function test_une_ancienne_autorisation_non_conforme_est_signalee_a_verifier(): void
    {
        // Autorisation ancienne saisie sans qualification (créée directement, comme avant la règle).
        $titulaire = $this->titulaire(['user', 'instructeur'], true, null);
        $autorisation = DesignationExaminateur::create([
            'demandeur_id' => $titulaire->id, 'numero' => 'OLD-' . uniqid(), 'document' => 'x.pdf',
            'date_debut' => now()->subMonth()->toDateString(), 'date_fin' => now()->addYear()->toDateString(),
        ]);
        $autorisation->typesLicence()->sync([$this->typeA]);
        $conforme = $this->examinateurAutorise()->designationsExaminateur()->first();

        $page = $this->en($this->compte('admin'))->get(route('examinateurs_anac.index', ['statut' => 'a_verifier']))->assertOk();

        $this->assertTrue($page->viewData('aVerifier')->has($autorisation->id));
        $this->assertFalse($page->viewData('aVerifier')->has($conforme->id));
        $this->assertSame([$autorisation->id], $page->viewData('autorisations')->pluck('id')->all());
        $this->assertNotNull($autorisation->fresh(), 'L\'autorisation non conforme n\'est jamais modifiée ni supprimée.');
    }
}
