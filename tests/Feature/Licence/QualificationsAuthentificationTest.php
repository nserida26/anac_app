<?php

namespace Tests\Feature\Licence;

use App\Models\CentreFormation;
use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\Licence;
use App\Models\TypeLicence;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Qualifications (rubrique XII) : l'authentification de licence affiche les mêmes
 * qualifications que la licence, dont le type d'aéronef des AMT (ex. « B1(A) B190 »).
 */
class QualificationsAuthentificationTest extends TestCase
{
    use DatabaseTransactions;

    private const LIBELLE_AMT = 'Qualifications AMT';

    private const LIBELLE_CLASSE = 'Qualification de Class';

    private const LIBELLE_TYPE_MACHINE = 'Qualification Type Machine';

    private User $titulaireCompte;
    private Demande $demande;

    protected function setUp(): void
    {
        parent::setUp();

        $this->titulaireCompte = $this->compte('user');
        $titulaire = Demandeur::forceCreate([
            'np' => 'Titulaire AMT', 'date_naissance' => '1979-02-22', 'lieu_naissance' => 'Manille',
            'adresse' => 'Las Piñas', 'nationalite' => 'Philippine', 'user_id' => $this->titulaireCompte->id,
        ]);

        $this->demande = Demande::forceCreate([
            'demandeur_id' => $titulaire->id, 'code' => 'AMT-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => 1,
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'Valider',
        ]);
        EtatDemande::forceCreate(['demande_id' => $this->demande->id, 'demandeur_cree_demande' => true]);

        Licence::forceCreate([
            'demande_id' => $this->demande->id, 'demandeur_id' => $titulaire->id,
            'categorie_licence' => 'Aircraft Maintenance Licence', 'machine_licence' => '-', 'type_licence' => 'AMT(A)',
            'numero_licence' => 'TE-' . uniqid(), 'np' => 'Titulaire AMT', 'date_naissance' => '1979-02-22',
            'adresse' => 'Las Piñas', 'nationalite' => 'Philippine', 'signature_dg' => 'sig.png',
            'signature_dsv' => 'sig.png', 'cachet' => 'cachet.png', 'date_deliverance' => now()->subYear()->toDateString(),
            'date_expiration' => now()->addYear()->toDateString(), 'licence_valide' => true,
        ]);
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

    /** Ajoute une qualification AMT (catégories + type d'aéronef facultatif) passée à la date donnée. */
    private function amt(array $categories, ?string $codeAeronef, string $dateExamen): void
    {
        DB::table('qualification_demandeurs')->insert([
            'demande_id' => $this->demande->id,
            'qualification_id' => DB::table('qualifications')->where('libelle', self::LIBELLE_AMT)->value('id'),
            'centre_formation_id' => CentreFormation::create(['libelle' => 'Centre ' . uniqid(), 'user_id' => $this->compte('centre')->id])->id,
            'lieu' => 'Nouakchott',
            'date_examen' => $dateExamen,
            'amt' => json_encode($categories),
            'type_avion_id' => $codeAeronef ? DB::table('type_avions')->insertGetId(['code' => $codeAeronef]) : null,
        ]);
    }

    /** Ajoute une qualification de type machine (code d'aéronef) passée à la date donnée. */
    private function typeMachine(string $code, string $dateExamen): void
    {
        DB::table('qualification_demandeurs')->insert([
            'demande_id' => $this->demande->id,
            'qualification_id' => DB::table('qualifications')->where('libelle', self::LIBELLE_TYPE_MACHINE)->value('id'),
            'centre_formation_id' => CentreFormation::create(['libelle' => 'Centre ' . uniqid(), 'user_id' => $this->compte('centre')->id])->id,
            'lieu' => 'Nouakchott',
            'date_examen' => $dateExamen,
            'type_avion_id' => DB::table('type_avions')->insertGetId(['code' => $code]),
        ]);
    }

    /** Ajoute une qualification ULM passée à la date donnée. */
    private function ulm(string $ulm, string $dateExamen): void
    {
        $qualificationClasse = DB::table('qualifications')->where('libelle', self::LIBELLE_CLASSE)->value('id')
            ?? DB::table('qualifications')->insertGetId(['libelle' => self::LIBELLE_CLASSE]);

        DB::table('qualification_demandeurs')->insert([
            'demande_id' => $this->demande->id,
            'qualification_id' => $qualificationClasse,
            'centre_formation_id' => CentreFormation::create(['libelle' => 'Centre ' . uniqid(), 'user_id' => $this->compte('centre')->id])->id,
            'lieu' => 'Nouakchott',
            'date_examen' => $dateExamen,
            'ulm' => $ulm,
        ]);
    }

    public function test_l_authentification_admin_affiche_le_type_d_aeronef_de_l_amt(): void
    {
        $this->amt(['B1(A)'], 'B190', now()->subMonths(6)->toDateString());

        $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('authentifications.imprimer', $this->demande->id))
            ->assertOk()
            ->assertSee('B1(A) B190 [', false);
    }

    public function test_l_authentification_du_titulaire_affiche_le_type_d_aeronef_de_l_amt(): void
    {
        $this->amt(['B1(A)'], 'B190', now()->subMonths(6)->toDateString());

        $this->flushSession()->actingAs($this->titulaireCompte)
            ->get(route('user.imprimer', $this->demande->id))
            ->assertOk()
            ->assertSee('B1(A) B190 [', false);
    }

    public function test_la_licence_et_l_authentification_affichent_les_memes_qualifications(): void
    {
        $this->amt(['B1(A)'], 'B190', now()->subMonths(6)->toDateString());
        $admin = $this->compte('admin');

        $licence = $this->flushSession()->actingAs($admin)->get(route('licences.imprimer', $this->demande->id));
        $authentification = $this->get(route('authentifications.imprimer', $this->demande->id));

        $licence->assertOk()->assertSee('B1(A) B190 [', false);
        $authentification->assertOk()->assertSee('B1(A) B190 [', false);
    }

    public function test_deux_amt_sans_type_d_aeronef_restent_distinctes(): void
    {
        $date = now()->subMonths(6)->toDateString();
        $this->amt(['B1(A)'], null, $date);
        $this->amt(['B2'], null, $date);

        $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('authentifications.imprimer', $this->demande->id))
            ->assertOk()
            ->assertSee('B1(A) [', false)
            ->assertSee('B2 [', false);
    }

    public function test_une_amt_repetee_garde_son_dernier_examen(): void
    {
        $this->amt(['B1(A)'], null, now()->subMonths(30)->toDateString());
        $this->amt(['B1(A)'], null, now()->subMonths(6)->toDateString());

        $reponse = $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('authentifications.imprimer', $this->demande->id))
            ->assertOk();

        $this->assertSame(1, substr_count($reponse->getContent(), 'B1(A) ['));
        $reponse->assertSee(now()->subMonths(6)->addMonths(24)->endOfMonth()->format('d-m-Y'), false);
        $reponse->assertDontSee(now()->subMonths(30)->addMonths(24)->endOfMonth()->format('d-m-Y'), false);
    }

    public function test_chaque_type_machine_est_imprime(): void
    {
        $this->typeMachine('A320', now()->subMonths(18)->toDateString());
        $this->typeMachine('B737 NG', now()->subMonths(2)->toDateString());

        $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('authentifications.imprimer', $this->demande->id))
            ->assertOk()
            ->assertSee('A320 [', false)
            ->assertSee('B737 NG [', false);
    }

    public function test_un_type_machine_repete_garde_son_dernier_examen(): void
    {
        $this->typeMachine('A320', now()->subMonths(30)->toDateString());
        $this->typeMachine('A320', now()->subMonths(2)->toDateString());

        $reponse = $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('authentifications.imprimer', $this->demande->id))
            ->assertOk();

        $this->assertSame(1, substr_count($reponse->getContent(), 'A320 ['));
        $reponse->assertSee(now()->subMonths(2)->addMonths(12)->endOfMonth()->format('d-m-Y'), false);
        $reponse->assertDontSee(now()->subMonths(30)->addMonths(12)->endOfMonth()->format('d-m-Y'), false);
    }

    public function test_une_amt_expiree_reste_visible_sur_les_authentifications(): void
    {
        $this->amt(['B1(A)'], 'B190', now()->subMonths(30)->toDateString());

        $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('authentifications.imprimer', $this->demande->id))
            ->assertOk()
            ->assertSee('B1(A) B190 [', false);

        $this->flushSession()->actingAs($this->titulaireCompte)
            ->get(route('user.imprimer', $this->demande->id))
            ->assertOk()
            ->assertSee('B1(A) B190 [', false);
    }

    public function test_une_amt_expiree_reste_absente_de_la_licence(): void
    {
        $this->amt(['B1(A)'], 'B190', now()->subMonths(30)->toDateString());

        $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('licences.imprimer', $this->demande->id))
            ->assertOk()
            ->assertDontSee('B190', false);
    }

    public function test_un_ulm_expire_reste_visible_sur_l_authentification(): void
    {
        $this->ulm('X-ULM', now()->subMonths(13)->toDateString());

        $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('authentifications.imprimer', $this->demande->id))
            ->assertOk()
            ->assertSee('X-ULM [', false);
    }
}
