<?php

namespace Tests\Feature\Licence;

use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\Licence;
use App\Models\MedicalExamination;
use App\Models\TypeLicence;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Certificat médical : les deux impressions d'authentification l'affichent toujours,
 * même non validé ou périmé, et le cherchent chez le demandeur quand la demande n'en a pas.
 */
class CertificatMedicalAuthentificationTest extends TestCase
{
    use DatabaseTransactions;

    private User $titulaireCompte;

    private Demandeur $titulaire;

    private Demande $demande;

    protected function setUp(): void
    {
        parent::setUp();

        $this->titulaireCompte = $this->compte('user');
        $this->titulaire = Demandeur::forceCreate([
            'np' => 'Titulaire Médical', 'date_naissance' => '1980-03-12', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Tevragh Zeina', 'nationalite' => 'mauritanienne', 'user_id' => $this->titulaireCompte->id,
        ]);

        $this->demande = $this->demande('MED-' . uniqid());

        Licence::forceCreate([
            'demande_id' => $this->demande->id, 'demandeur_id' => $this->titulaire->id,
            'categorie_licence' => 'Private Pilot Licence', 'machine_licence' => '-', 'type_licence' => 'PPL(A)',
            'numero_licence' => 'TE-' . uniqid(), 'np' => 'Titulaire Médical', 'date_naissance' => '1980-03-12',
            'adresse' => 'Tevragh Zeina', 'nationalite' => 'mauritanienne', 'signature_dg' => 'sig.png',
            'signature_dsv' => 'sig.png', 'cachet' => 'cachet.png',
            'date_deliverance' => now()->subYear()->toDateString(),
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

    /** Crée une demande du titulaire, avec son état, pour ce scénario. */
    private function demande(string $code): Demande
    {
        $demande = Demande::forceCreate([
            'demandeur_id' => $this->titulaire->id, 'code' => $code, 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => 1,
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'Valider',
        ]);
        EtatDemande::forceCreate(['demande_id' => $demande->id, 'demandeur_cree_demande' => true]);

        return $demande;
    }

    /** Ajoute un certificat médical à la demande indiquée (avec son centre médical, exigé par la clé étrangère). */
    private function certificat(int $demandeId, string $dateExamen, int $validite = 12, ?bool $valider = true): void
    {
        MedicalExamination::forceCreate([
            'demande_id' => $demandeId, 'date_examen' => $dateExamen, 'validite' => $validite, 'valider' => $valider,
            'centre_medical_id' => DB::table('centre_medicals')->insertGetId(['libelle' => 'Centre test']),
        ]);
    }

    /** Date imprimée par les vues pour un certificat, au format d-M-Y. */
    private function dateImprimee(string $dateExamen, int $validite): string
    {
        return Carbon::parse($dateExamen)->addMonths($validite)->format('d-M-Y');
    }

    public function test_un_certificat_medical_non_valide_s_imprime(): void
    {
        $date = now()->subMonths(2)->toDateString();
        $this->certificat($this->demande->id, $date, 12, false);

        $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('authentifications.imprimer', $this->demande->id))
            ->assertOk()
            ->assertSee('Medical certificate', false)
            ->assertSee($this->dateImprimee($date, 12), false);
    }

    public function test_un_certificat_medical_perime_s_imprime(): void
    {
        $date = now()->subMonths(30)->toDateString();
        $this->certificat($this->demande->id, $date, 12, true);

        $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('authentifications.imprimer', $this->demande->id))
            ->assertOk()
            ->assertSee('Medical certificate', false)
            ->assertSee($this->dateImprimee($date, 12), false);
    }

    public function test_le_certificat_est_recherche_chez_le_demandeur_quand_la_demande_n_en_a_pas(): void
    {
        $autre = $this->demande('MED-' . uniqid());
        $date = now()->subMonths(3)->toDateString();
        $this->certificat($autre->id, $date, 12, true);

        $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('authentifications.imprimer', $this->demande->id))
            ->assertOk()
            ->assertSee('Medical certificate', false)
            ->assertSee($this->dateImprimee($date, 12), false);
    }

    public function test_l_impression_du_titulaire_imprime_aussi_un_certificat_non_valide(): void
    {
        $date = now()->subMonths(2)->toDateString();
        $this->certificat($this->demande->id, $date, 12, false);

        $this->flushSession()->actingAs($this->titulaireCompte)
            ->get(route('user.imprimer', $this->demande->id))
            ->assertOk()
            ->assertSee('Medical certificate', false)
            ->assertSee($this->dateImprimee($date, 12), false);
    }

    public function test_sans_aucun_certificat_la_ligne_medicale_reste_absente(): void
    {
        $this->flushSession()->actingAs($this->compte('admin'))
            ->get(route('authentifications.imprimer', $this->demande->id))
            ->assertOk()
            ->assertDontSee('Medical certificate', false);
    }
}
