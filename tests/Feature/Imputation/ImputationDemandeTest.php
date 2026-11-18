<?php

namespace Tests\Feature\Imputation;

use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\ImputationDemande;
use App\Models\TypeLicence;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Cahier SGDLA, lot 3 : imputation des demandes de renouvellement de visite médicale (type 5).
 */
class ImputationDemandeTest extends TestCase
{
    use DatabaseTransactions;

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

    private function pel(): User
    {
        return $this->compte('admin', true);
    }

    /** Demande annotée par la DSV (en attente du PEL), ou déjà transmise par le PEL. */
    private function demande(int $type = Demande::TYPE_VISITE_MEDICALE, array $etat = ['dsv_annoter' => true]): Demande
    {
        $demandeur = Demandeur::forceCreate([
            'np' => 'Titulaire ' . uniqid(), 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);
        $demande = Demande::forceCreate([
            'demandeur_id' => $demandeur->id, 'code' => 'T-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => $type, 'status' => 'En cours',
            'type_licence_id' => TypeLicence::min('id'),
        ]);
        EtatDemande::forceCreate(['demande_id' => $demande->id, 'demandeur_cree_demande' => true] + $etat);

        return $demande->fresh();
    }

    /** Change d'acteur : AuthenticateSession déconnecte si la session vient d'un autre compte. */
    private function en(User $user): self
    {
        return $this->flushSession()->actingAs($user);
    }

    private function imputer(User $auteur, Demande $demande, string $type, ?User $destinataire = null)
    {
        return $this->en($auteur)->post(route('demandes.imputer', $demande->id), [
            'type' => $type,
            'destinataire_id' => optional($destinataire)->id,
            'commentaire' => 'Merci de traiter',
        ]);
    }

    public function test_l_index_admin_affiche_le_bouton_annoter(): void
    {
        $this->demande();

        $this->en($this->pel())
            ->get(route('demandes'))
            ->assertOk()
            ->assertSee('Annoter')
            ->assertDontSee('Imputer');
    }

    public function test_le_pel_impute_a_un_evaluateur_et_l_historique_est_garde(): void
    {
        $pel = $this->pel();
        $evaluateur = $this->compte('evaluateur');
        $demande = $this->demande();

        $this->imputer($pel, $demande, ImputationDemande::VERS_EVALUATEUR, $evaluateur)->assertSessionHas('success');

        $demande->refresh();
        $this->assertSame($evaluateur->id, (int) $demande->evaluateur_id, 'evaluateur_id = id du compte');
        $this->assertSame($evaluateur->id, (int) $demande->evaluateur->user_id, 'La relation retrouve la fiche du compte.');
        $this->assertTrue($demande->etatDemande->evaluateur_annoter);
        $imputation = $demande->imputationActive;
        $this->assertSame([$pel->id, 'pel', 'evaluateur', $evaluateur->id, 'Merci de traiter'],
            [$imputation->auteur_id, $imputation->role_auteur, $imputation->type, $imputation->destinataire_id, $imputation->commentaire]);
        $this->assertSame('pel', $demande->valideurMedical(), 'La validation revient au PEL qui a imputé.');
    }

    public function test_le_pel_impute_a_la_sma_puis_la_sma_impute_a_un_evaluateur(): void
    {
        $demande = $this->demande();
        $sma = $this->compte('sma');
        $evaluateur = $this->compte('evaluateur');

        $this->imputer($this->pel(), $demande, ImputationDemande::VERS_SMA)->assertSessionHas('success');
        $this->assertTrue($demande->fresh()->etatDemande->pel_annoter);
        $this->assertSame('sma', $demande->fresh()->valideurMedical());

        $this->imputer($sma, $demande, ImputationDemande::VERS_EVALUATEUR, $evaluateur)->assertSessionHas('success');

        $demande->refresh();
        $this->assertSame(2, $demande->imputations()->count(), 'Historique complet');
        $this->assertSame(1, $demande->imputations()->active()->count(), 'Une seule imputation active');
        $this->assertSame('sma', $demande->imputationActive->role_auteur);
        $this->assertSame('sma', $demande->valideurMedical());
    }

    public function test_le_pel_ne_peut_plus_traiter_lui_meme(): void
    {
        $demande = $this->demande();

        $this->imputer($this->pel(), $demande, ImputationDemande::TRAITEE_PAR_PEL)->assertSessionHasErrors('type');
        $this->assertSame(0, $demande->imputations()->count());
    }

    public function test_le_pel_peut_reannoter_vers_une_autre_destination_pas_a_la_meme(): void
    {
        $demande = $this->demande();
        $pel = $this->pel();

        $this->imputer($pel, $demande, ImputationDemande::VERS_SMA)->assertSessionHas('success');

        // Le bouton reste disponible : il reste une destination libre.
        $this->en($pel)->get(route('demandes'))->assertOk()
            ->assertSee(route('demandes.imputer', $demande->id), false);

        $this->imputer($pel, $demande, ImputationDemande::VERS_EVALUATEUR, $this->compte('evaluateur'))
            ->assertSessionHas('success');

        // La même destination ne peut pas être annotée deux fois.
        $this->imputer($pel, $demande, ImputationDemande::VERS_SMA)->assertSessionHas('error');
        $this->assertSame(2, $demande->imputations()->count());
    }

    public function test_la_fiche_affiche_a_qui_la_demande_est_annotee(): void
    {
        $demande = $this->demande();
        $this->imputer($this->pel(), $demande, ImputationDemande::VERS_SMA)->assertSessionHas('success');

        $this->en($this->pel())->get(route('demandes.show', $demande->id))->assertOk()
            ->assertSee('Annotée à')
            ->assertSee('Section de médecine aéronautique');
    }

    public function test_la_sma_ne_peut_imputer_qu_a_un_evaluateur(): void
    {
        $demande = $this->demande(Demande::TYPE_VISITE_MEDICALE, ['dsv_annoter' => true, 'pel_annoter' => true]);

        $this->imputer($this->compte('sma'), $demande, ImputationDemande::TRAITEE_PAR_PEL)->assertSessionHasErrors('type');
        $this->imputer($this->compte('sma'), $demande, ImputationDemande::VERS_SMA)->assertSessionHas('error');
        $this->assertSame(0, $demande->imputations()->count());
    }

    public function test_le_destinataire_doit_etre_un_evaluateur(): void
    {
        $demande = $this->demande();

        $this->imputer($this->pel(), $demande, ImputationDemande::VERS_EVALUATEUR, $this->compte('sma'))->assertSessionHas('error');
        $this->assertSame(0, $demande->imputations()->count());
    }

    public function test_les_choix_du_pel_sont_reserves_aux_visites_medicales(): void
    {
        $demande = $this->demande(1);

        $this->imputer($this->pel(), $demande, ImputationDemande::VERS_SMA)->assertSessionHas('error');
    }

    public function test_la_sma_n_annote_que_les_visites_medicales(): void
    {
        $etat = ['dsv_annoter' => true, 'pel_annoter' => true];
        $autre = $this->demande(1, $etat);           // délivrance initiale transmise par le PEL
        $visite = $this->demande(Demande::TYPE_VISITE_MEDICALE, $etat);
        $sma = $this->compte('sma');
        $evaluateur = $this->compte('evaluateur');

        $this->en($sma)->get(route('sma.demandes'))->assertOk()
            ->assertDontSee(route('demandes.imputer', $autre->id), false)
            ->assertSee(route('demandes.imputer', $visite->id), false);

        $this->imputer($sma, $autre, ImputationDemande::VERS_EVALUATEUR, $evaluateur)->assertSessionHas('error');
        $this->assertSame(0, $autre->imputations()->count());

        $this->imputer($sma, $visite, ImputationDemande::VERS_EVALUATEUR, $evaluateur)->assertSessionHas('success');
        $this->assertSame(1, $visite->imputations()->count());
    }

    public function test_un_admin_sans_permission_pel_ne_peut_pas_imputer(): void
    {
        $this->imputer($this->compte('admin'), $this->demande(), ImputationDemande::VERS_SMA)->assertSessionHas('error');
    }

    public function test_plus_d_imputation_une_fois_l_etape_medicale_validee(): void
    {
        $demande = $this->demande(Demande::TYPE_VISITE_MEDICALE, ['dsv_annoter' => true, 'pel_annoter' => true, 'sm_valider' => true]);

        $this->imputer($this->pel(), $demande, ImputationDemande::VERS_SMA)->assertSessionHas('error');
    }

    public function test_seul_l_evaluateur_impute_valide_la_visite(): void
    {
        $evaluateur = $this->compte('evaluateur');
        $demande = $this->demande();
        $this->imputer($this->pel(), $demande, ImputationDemande::VERS_EVALUATEUR, $evaluateur);

        $centreId = DB::table('centre_medicals')->insertGetId(['libelle' => 'Centre test']);
        $visiteId = DB::table('medical_examinations')->insertGetId([
            'date_examen' => now()->toDateString(), 'validite' => 12, 'centre_medical_id' => $centreId, 'demande_id' => $demande->id,
        ]);
        $route = route('evaluateur.valider', ['table' => 'medical_examinations', 'id' => $visiteId]);

        $this->en($this->compte('evaluateur'))->patch($route)->assertForbidden();
        $this->en($evaluateur)->patch($route)->assertRedirect();
        $this->assertTrue($demande->fresh()->etatDemande->evaluateur_valider);
    }

    public function test_les_listes_pel_et_sma_affichent_le_bouton_et_la_fenetre(): void
    {
        $demande = $this->demande();

        $this->en($this->pel())->get(route('demandes'))->assertOk()
            ->assertSee('imputationModal')->assertSee(route('demandes.imputer', $demande->id), false);
    }
    public function test_la_liste_sma_propose_l_imputation_vers_un_evaluateur(): void
    {
        $demande = $this->demande(Demande::TYPE_VISITE_MEDICALE, ['dsv_annoter' => true, 'pel_annoter' => true]);
        $evaluateur = $this->compte('evaluateur');

        $this->en($this->compte('sma'))->get(route('sma'))->assertOk()
            ->assertSee('imputationModal')
            ->assertSee(route('demandes.imputer', $demande->id), false)
            ->assertSee($evaluateur->email);
    }
}
