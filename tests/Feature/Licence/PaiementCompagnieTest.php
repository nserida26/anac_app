<?php

namespace Tests\Feature\Licence;

use App\Http\Controllers\CompagnieController;
use App\Http\Controllers\DemandeController;
use App\Models\Activity;
use App\Models\Compagnie;
use App\Models\CompagnieLoginRequest;
use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\Facture;
use App\Models\Paiement;
use App\Models\User;
use App\Notifications\CompagnieLoginRequestNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Une compagnie ne paie et ne gère que les demandeurs qui lui sont rattachés. */
class PaiementCompagnieTest extends TestCase
{
    use DatabaseTransactions;
    use PrepareDemandesLicence;

    private Demande $demande;

    private User $compagnie;

    private User $autreCompagnie;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Notification::fake();
        $this->sansNotification();

        $this->compagnie = $this->compteCompagnie();
        $this->autreCompagnie = $this->compteCompagnie();
        $this->demande = $this->demande(['demandeur_cree_demande' => true]);
        $this->demande->demandeur->forceFill([
            'compagnie_id' => $this->compagnie->compagnie->id, 'valider_compagnie' => false,
        ])->save();
    }

    private function compteCompagnie(): User
    {
        $user = $this->compte('compagnie');
        Compagnie::forceCreate([
            'nom_entreprise' => 'Compagnie ' . uniqid(), 'adresse' => 'Nouakchott', 'panier' => 500, 'user_id' => $user->id,
        ]);

        return $user->fresh();
    }

    private function paiement(string $statut = 'En attente'): Paiement
    {
        return Paiement::forceCreate([
            'demande_id' => $this->demande->id, 'montant' => 1000, 'statut' => $statut, 'reference' => 'P-' . uniqid(),
        ]);
    }

    /** Vrai fichier : le type est lu dans le contenu, pas déduit du nom. */
    private function envoi(string $contenu = "%PDF-1.4\n%%EOF\n", string $nom = 'quittance.pdf'): array
    {
        $chemin = tempnam(sys_get_temp_dir(), 'quittance');
        file_put_contents($chemin, $contenu);

        return [
            'date_paiement' => '2026-01-01',
            'quittance' => new UploadedFile($chemin, $nom, 'application/pdf', null, true),
        ];
    }

    private function panier(User $user): float
    {
        return (float) Compagnie::where('user_id', $user->id)->value('panier');
    }

    public function test_la_compagnie_paie_pour_un_demandeur_rattache_meme_non_valide(): void
    {
        $paiement = $this->paiement();

        $this->connecter($this->compagnie)->get(route('compagnie.pay', $paiement))->assertOk();
        $this->post(route('compagnie.update', $paiement), $this->envoi())
            ->assertRedirect(route('compagnie'))->assertSessionHas('success');

        $paiement->refresh();
        $this->assertSame('Réglée', $paiement->statut);
        Storage::disk('public')->assertExists($paiement->quittance);
        $this->assertSame(1500.0, $this->panier($this->compagnie));
        $this->assertTrue((bool) $this->demande->etatDemande()->value('compagnie_payer'));
        $this->assertTrue(Activity::where('action', 'compagnie_payer')->where('demande_id', $this->demande->id)->exists());
    }

    public function test_une_autre_compagnie_ne_peut_pas_payer(): void
    {
        $paiement = $this->paiement();

        $this->connecter($this->autreCompagnie)->get(route('compagnie.pay', $paiement))->assertForbidden();
        $this->post(route('compagnie.update', $paiement), $this->envoi())->assertForbidden();

        $this->assertSame('En attente', $paiement->fresh()->statut);
        $this->assertSame(500.0, $this->panier($this->autreCompagnie));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_un_compte_compagnie_sans_fiche_ne_paie_pas_pour_un_demandeur_sans_compagnie(): void
    {
        $this->demande->demandeur->forceFill(['compagnie_id' => null])->save();

        $this->connecter($this->compte('compagnie'))
            ->post(route('compagnie.update', $this->paiement()), $this->envoi())->assertForbidden();
    }

    public function test_un_paiement_regle_n_est_plus_modifiable(): void
    {
        foreach (Paiement::STATUTS_REGLES as $statut) {
            $paiement = $this->paiement($statut);

            $this->connecter($this->compagnie)->get(route('compagnie.pay', $paiement))
                ->assertRedirect(route('compagnie'))->assertSessionHas('error', __('trans.paiement_deja_regle'));
            $this->post(route('compagnie.update', $paiement), $this->envoi())
                ->assertRedirect(route('compagnie'))->assertSessionHas('error', __('trans.paiement_deja_regle'));

            $this->assertSame($statut, $paiement->fresh()->statut);
            $this->assertNull($paiement->fresh()->quittance);
        }
        $this->assertSame(500.0, $this->panier($this->compagnie));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** Double clic : la seconde requête a chargé le paiement avant que la première ne le règle. */
    public function test_un_double_envoi_ne_compte_le_montant_qu_une_fois(): void
    {
        $perime = Paiement::findOrFail($this->paiement()->id);
        $this->connecter($this->compagnie)->post(route('compagnie.update', $perime), $this->envoi())->assertSessionHas('success');
        $quittance = $perime->fresh()->quittance;
        $this->assertSame('En attente', $perime->statut);

        $envoi = $this->envoi();
        $requete = Request::create('/', 'POST', ['date_paiement' => $envoi['date_paiement']], [], ['quittance' => $envoi['quittance']]);
        $this->app->make(CompagnieController::class)->updatePaiement($requete, $perime);

        $this->assertSame(1500.0, $this->panier($this->compagnie));
        $this->assertSame($quittance, $perime->fresh()->quittance);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_la_quittance_est_un_pdf(): void
    {
        $paiement = $this->paiement();

        foreach (['quittance.html', 'quittance.pdf'] as $nom) {
            $this->connecter($this->compagnie)
                ->post(route('compagnie.update', $paiement), $this->envoi('<html><body>x</body></html>', $nom))
                ->assertSessionHasErrors('quittance');
        }
        $this->assertSame('En attente', $paiement->fresh()->statut);
        $this->assertSame(500.0, $this->panier($this->compagnie));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_seule_sa_compagnie_valide_ou_rejette_le_demandeur(): void
    {
        $demandeur = $this->demande->demandeur;

        $this->connecter($this->autreCompagnie)->patch(route('compagnie.valider', $demandeur))->assertForbidden();
        $this->patch(route('compagnie.rejeter', $demandeur))->assertForbidden();
        $this->assertFalse((bool) $demandeur->fresh()->valider_compagnie);
        $this->assertSame((int) $this->compagnie->compagnie->id, (int) $demandeur->fresh()->compagnie_id);

        $this->connecter($this->compagnie)->patch(route('compagnie.valider', $demandeur))->assertSessionHas('success');
        $this->assertTrue((bool) $demandeur->fresh()->valider_compagnie);
        $this->patch(route('compagnie.rejeter', $demandeur))->assertSessionHas('success');
        $this->assertNull($demandeur->fresh()->compagnie_id);
    }

    public function test_seule_sa_compagnie_demande_l_acces_au_compte(): void
    {
        $titulaire = $this->demande->demandeur->user;

        $this->connecter($this->autreCompagnie)->post(route('compagnie.request.login', $titulaire))->assertForbidden();
        Notification::assertNothingSent();
        $this->assertFalse(CompagnieLoginRequest::where('target_user_id', $titulaire->id)->exists());

        $this->connecter($this->compagnie)->post(route('compagnie.request.login', $titulaire))->assertSessionHas('success');
        Notification::assertSentTo($titulaire, CompagnieLoginRequestNotification::class);
    }

    /** Le demandeur envoie sa quittance alors que sa compagnie vient de régler le même paiement. */
    public function test_le_demandeur_ne_remplace_pas_la_quittance_de_sa_compagnie(): void
    {
        $perime = Paiement::findOrFail($this->paiement()->id);
        $this->connecter($this->compagnie)->post(route('compagnie.update', $perime), $this->envoi())->assertSessionHas('success');
        $quittance = $perime->fresh()->quittance;

        $this->connecter($this->demande->demandeur->user);
        $envoi = $this->envoi();
        $requete = Request::create('/', 'POST', ['date_paiement' => $envoi['date_paiement']], [], ['quittance' => $envoi['quittance']]);
        $this->app->make(DemandeController::class)->update($requete, $perime);

        $this->assertSame($quittance, $perime->fresh()->quittance);
        $this->assertFalse((bool) $this->demande->etatDemande()->value('demandeur_payer'));
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_l_accueil_s_affiche_avec_ou_sans_facture(): void
    {
        $paiement = $this->paiement();
        $this->connecter($this->compagnie)->get(route('compagnie'))
            ->assertOk()->assertSee(route('compagnie.pay', $paiement))->assertDontSee('factures/test.pdf');

        Facture::forceCreate([
            'demande_id' => $this->demande->id, 'montant' => 1000, 'statut' => 'Confirmée',
            'date_facture' => '2026-01-01', 'reference' => 'F-' . uniqid(), 'facture' => 'factures/test.pdf',
        ]);
        $this->get(route('compagnie'))->assertOk()->assertDontSee('factures/test.pdf');

        Storage::disk('public')->put('factures/test.pdf', '%PDF-1.4');
        $this->get(route('compagnie'))->assertOk()->assertSee('factures/test.pdf');
    }

    public function test_l_acces_est_demande_meme_si_une_autre_fiche_du_compte_est_rattachee(): void
    {
        $demandeur = $this->demande->demandeur;
        $titulaire = $demandeur->user;
        Demandeur::forceCreate([
            'np' => 'Seconde fiche', 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott', 'adresse' => 'Nouakchott',
            'nationalite' => 'Mauritanienne', 'user_id' => $titulaire->id, 'compagnie_id' => $demandeur->compagnie_id,
        ]);
        $demandeur->forceFill(['compagnie_id' => null])->save();

        $this->connecter($this->autreCompagnie)->post(route('compagnie.request.login', $titulaire))->assertForbidden();
        $this->connecter($this->compagnie)->post(route('compagnie.request.login', $titulaire))->assertSessionHas('success');
    }

    public function test_la_demande_d_acces_nomme_la_compagnie(): void
    {
        $titulaire = $this->demande->demandeur->user;
        $nom = $this->compagnie->compagnie->nom_entreprise;
        $this->connecter($this->compagnie)->post(route('compagnie.request.login', $titulaire));

        Notification::assertSentTo($titulaire, CompagnieLoginRequestNotification::class, function ($notification) use ($titulaire, $nom) {
            return $notification->toMail($titulaire)->subject === 'Login Request from ' . $nom
                && $notification->toArray($titulaire)['message'] === 'Login request from ' . $nom;
        });
        $this->connecter($titulaire)->get(route('user.login.requests'))->assertOk()->assertSee($nom);
    }
}
