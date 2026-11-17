<?php

namespace Tests\Feature\Evaluateur;

use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\ExamenMedical;
use App\Models\Examinateur;
use App\Models\TypeLicence;
use App\Models\User;
use App\Services\RegistreTitulairesService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Cahier SGDLA, lot 4 : visites imputées à l'évaluateur (avec rapports CEMPA/MEA croisés)
 * et registre des titulaires (deux sources, tri, recherche, pagination).
 */
class VisitesImputeesEtRegistreTest extends TestCase
{
    use DatabaseTransactions;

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

    private function titulaire(string $nom): Demandeur
    {
        return Demandeur::forceCreate([
            'np' => $nom, 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);
    }

    private function centreMedical(string $libelle = 'Centre Test'): int
    {
        return DB::table('centre_medicals')->insertGetId(['libelle' => $libelle]);
    }

    /** Demande de visite imputée à l'évaluateur, avec une visite jointe. */
    private function demandeImputee(Demandeur $titulaire, User $evaluateur, string $dateVisite = '2026-01-15', int $validite = 12): Demande
    {
        $demande = Demande::forceCreate([
            'demandeur_id' => $titulaire->id, 'code' => 'VM-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => Demande::TYPE_VISITE_MEDICALE,
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'En cours', 'evaluateur_id' => $evaluateur->id,
        ]);
        EtatDemande::forceCreate(['demande_id' => $demande->id, 'demandeur_cree_demande' => true, 'pel_annoter' => true, 'evaluateur_annoter' => true]);
        DB::table('medical_examinations')->insert([
            'date_examen' => $dateVisite, 'validite' => $validite, 'centre_medical_id' => $this->centreMedical('Clinique Visite'), 'demande_id' => $demande->id,
        ]);

        return $demande;
    }

    /** Rapport transmis par un examinateur médical (MEA). */
    private function rapportMea(Demandeur $titulaire, string $date, int $validite = 24): ExamenMedical
    {
        $examinateur = Examinateur::forceCreate(['np' => 'Dr MEA Test', 'user_id' => $this->compte('examinateur')->id, 'statut_validation' => 'valide']);

        return ExamenMedical::forceCreate([
            'demandeur_id' => $titulaire->id, 'examinateur_id' => $examinateur->id, 'date_examen' => $date,
            'validite' => $validite, 'aptitude' => 'Apte', 'rapport' => 'r.pdf', 'attestation' => 'a.pdf', 'valider_examinateur' => true,
        ]);
    }

    // --- Visites imputées ---

    public function test_l_evaluateur_voit_seulement_ses_visites_imputees(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $mienne = $this->demandeImputee($this->titulaire('Titulaire Impute'), $evaluateur);
        $autre = $this->demandeImputee($this->titulaire('Titulaire Autre'), $this->compte('evaluateur'));

        $this->en($evaluateur)->get(route('evaluateur.demandes.index'))->assertOk()
            ->assertSee($mienne->code)->assertDontSee($autre->code);
        $this->en($evaluateur)->get(route('evaluateur.demandes.index', ['search' => 'Autre']))->assertOk()->assertDontSee($mienne->code);
        $this->en($evaluateur)->get(route('evaluateur'))->assertOk()->assertSee(route('evaluateur.demandes.index'), false);
    }

    public function test_la_fiche_croise_les_rapports_cempa_mea_du_titulaire(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $titulaire = $this->titulaire('Titulaire Croise');
        $demande = $this->demandeImputee($titulaire, $evaluateur);
        $this->rapportMea($titulaire, '2026-03-01');

        $this->en($evaluateur)->get(route('evaluateur.demandes.show', $demande))->assertOk()
            ->assertSee('rapports-croises', false)
            ->assertSee('Dr MEA Test')
            ->assertSee('Clinique Visite');

        $this->en($this->compte('evaluateur'))->get(route('evaluateur.demandes.show', $demande))->assertForbidden();
    }

    // --- Rapports médicaux (page dédiée) ---

    public function test_le_tableau_des_rapports_a_sa_propre_page(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $this->rapportMea($this->titulaire('Titulaire Rapport'), '2026-04-01');

        $this->en($evaluateur)->get(route('evaluateur.rapports.index'))->assertOk()
            ->assertSee('Titulaire Rapport')
            ->assertSee('rapportsFiltersModal', false);

        // Le tableau de bord ne porte plus le tableau : états et lien seulement.
        $this->en($evaluateur)->get(route('evaluateur'))->assertOk()
            ->assertDontSee('rapportsFiltersModal', false)
            ->assertSee(route('evaluateur.rapports.index'), false);
    }

    // --- Registre ---

    public function test_le_registre_retient_la_derniere_visite_des_deux_sources(): void
    {
        $titulaire = $this->titulaire('Zz Registre Deux Sources');
        $this->demandeImputee($titulaire, $this->compte('evaluateur'), '2025-01-10', 12);
        $this->rapportMea($titulaire, '2026-02-01', 24);

        $ligne = app(RegistreTitulairesService::class)->paginer(['search' => 'Deux Sources'])->first();

        $this->assertSame('2026-02-01', $ligne->date_examen, 'La visite la plus récente (rapport MEA) est retenue.');
        $this->assertSame('2028-02-01', $ligne->echeance, 'Échéance = date + validité en mois.');
        $this->assertSame('examinateur', $ligne->nature);
        $this->assertNull($ligne->evaluateur, 'Rapport non encore validé par un évaluateur.');
    }

    public function test_recherche_filtre_et_tri_du_registre(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $this->demandeImputee($this->titulaire('Zz Registre Expire'), $evaluateur, now()->subYears(2)->toDateString(), 12);
        $this->demandeImputee($this->titulaire('Zz Registre Valide'), $evaluateur, now()->subMonth()->toDateString(), 24);
        $registre = app(RegistreTitulairesService::class);

        $expirees = $registre->paginer(['search' => 'Zz Registre', 'validite' => 'expiree'])->pluck('np')->all();
        $this->assertSame(['Zz Registre Expire'], $expirees);

        $triees = $registre->paginer(['search' => 'Zz Registre', 'tri' => 'echeance', 'sens' => 'desc'])->pluck('np')->all();
        $this->assertSame(['Zz Registre Valide', 'Zz Registre Expire'], $triees);

        $this->assertCount(2, $registre->paginer(['search' => 'Zz Registre', 'tri' => 'np; DROP TABLE x']), 'Tri non autorisé ignoré sans erreur.');
    }

    public function test_le_registre_est_ouvert_a_l_evaluateur_et_a_la_sma_seulement(): void
    {
        $this->demandeImputee($this->titulaire('Zz Registre Acces'), $this->compte('evaluateur'));

        $this->en($this->compte('evaluateur'))->get(route('registre.titulaires', ['search' => 'Zz Registre Acces']))
            ->assertOk()->assertSee('Zz Registre Acces');
        $this->en($this->compte('sma'))->get(route('registre.titulaires'))->assertOk();
        $this->en($this->compte('user'))->get(route('registre.titulaires'))->assertForbidden();
    }
}
