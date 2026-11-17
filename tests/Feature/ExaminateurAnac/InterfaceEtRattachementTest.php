<?php

namespace Tests\Feature\ExaminateurAnac;

use App\Models\CentreFormation;
use App\Models\Demandeur;
use App\Models\DesignationExaminateur;
use App\Models\RattachementExaminateurAnac;
use App\Models\TypeLicence;
use App\Models\User;
use App\Support\UserWorkspace;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Point 3 du cahier : l'Examinateur ANAC a l'interface d'un centre de formation,
 * et un centre peut le déclarer (rattacher) ; le lien suit la validité de l'autorisation.
 */
class InterfaceEtRattachementTest extends TestCase
{
    use DatabaseTransactions;

    private function compte(array $roles): User
    {
        $user = User::forceCreate([
            'email' => 'compte.' . uniqid() . '@example.invalid',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($roles);

        return $user;
    }

    private function en(User $user): self
    {
        return $this->flushSession()->actingAs($user);
    }

    /** Instructeur agréé (espace de type instructeur), éventuellement Examinateur ANAC. */
    private function personne(bool $examinateur, ?string $finAutorisation = null): Demandeur
    {
        $compte = $this->compte($examinateur ? ['user', 'instructeur', 'examinateur_anac'] : ['user', 'instructeur']);
        $demandeur = Demandeur::forceCreate([
            'np' => 'Personne ' . uniqid(), 'date_naissance' => '1980-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $compte->id,
        ]);
        CentreFormation::create(['libelle' => $demandeur->np, 'type' => CentreFormation::TYPE_INSTRUCTEUR, 'user_id' => $compte->id]);

        if ($examinateur) {
            $this->autorisation($demandeur, $finAutorisation ?? now()->addYear()->toDateString());
        }

        return $demandeur;
    }

    private function autorisation(Demandeur $demandeur, string $fin): DesignationExaminateur
    {
        $autorisation = DesignationExaminateur::create([
            'demandeur_id' => $demandeur->id, 'numero' => 'EXA-' . uniqid(), 'document' => 'a.pdf',
            'date_debut' => now()->subYears(2)->toDateString(), 'date_fin' => $fin,
        ]);
        $autorisation->typesLicence()->sync([TypeLicence::min('id')]);

        return $autorisation;
    }

    private function centre(): CentreFormation
    {
        return CentreFormation::create(['libelle' => 'Centre ' . uniqid(), 'user_id' => $this->compte(['centre'])->id]);
    }

    private function rattacher(CentreFormation $centre, Demandeur $examinateur)
    {
        return $this->en($centre->user)->post(route('centre.examinateurs_anac.rattacher'), ['demandeur_id' => $examinateur->id]);
    }

    // --- Interface unique ---

    public function test_apres_connexion_instructeur_et_examinateur_arrivent_sur_l_interface_centre(): void
    {
        $this->assertSame('/centre', UserWorkspace::pathFor($this->personne(false)->user));
        $this->assertSame('/centre', UserWorkspace::pathFor($this->personne(true)->user));
        $this->assertSame('/examinateur-anac', UserWorkspace::pathFor($this->compte(['user', 'examinateur_anac'])), 'Sans agrément instructeur : directement sa section examinateur.');
        $this->assertSame('/user', UserWorkspace::pathFor($this->compte(['user'])));
    }

    public function test_le_menu_centre_contient_la_section_examinateur_seulement_avec_le_role(): void
    {
        $this->en($this->personne(true)->user)->get(route('centre.index'))
            ->assertOk()
            ->assertSee(route('examinateur_anac.sollicitations'), false)
            ->assertSee(route('user'), false);

        $this->en($this->personne(false)->user)->get(route('centre.index'))
            ->assertOk()
            ->assertDontSee(route('examinateur_anac.sollicitations'), false);
    }

    public function test_les_pages_examinateur_utilisent_l_interface_du_centre(): void
    {
        $this->en($this->personne(true)->user)->get(route('examinateur_anac.index'))
            ->assertOk()
            ->assertSee(route('centre.create'), false)        // menu du centre : déclarer une formation
            ->assertSee(route('centre.dispositifs'), false)
            ->assertDontSee(route('centre.instructeurs'), false); // personne physique : rien de rattaché
    }

    // --- Rattachement par un centre ---

    public function test_un_centre_declare_un_examinateur_anac_puis_le_retire_avec_historique(): void
    {
        $centre = $this->centre();
        $examinateur = $this->personne(true);

        $this->rattacher($centre, $examinateur)->assertSessionHas('success');
        $rattachement = RattachementExaminateurAnac::where('centre_formation_id', $centre->id)->firstOrFail();
        $this->assertTrue($rattachement->autorisation_en_vigueur);

        $this->get(route('centre.examinateurs'))->assertOk()->assertSee($examinateur->np);

        $this->patch(route('centre.examinateurs_anac.retirer', $rattachement->id))->assertSessionHas('success');
        $this->assertNotNull($rattachement->fresh()->retire_le, 'Le retrait est historisé, la ligne est conservée.');

        // Nouvelle déclaration : la même ligne est réactivée
        $this->rattacher($centre, $examinateur)->assertSessionHas('success');
        $this->assertNull($rattachement->fresh()->retire_le);
        $this->assertSame(1, RattachementExaminateurAnac::where('centre_formation_id', $centre->id)->count());
    }

    public function test_on_ne_declare_ni_un_non_examinateur_ni_deux_fois_le_meme(): void
    {
        $centre = $this->centre();
        $examinateur = $this->personne(true);

        $this->rattacher($centre, $this->personne(false))->assertSessionHas('error');
        $this->rattacher($centre, $examinateur)->assertSessionHas('success');
        $this->rattacher($centre, $examinateur)->assertSessionHas('error');
        $this->assertSame(1, RattachementExaminateurAnac::where('centre_formation_id', $centre->id)->count());
    }

    public function test_un_instructeur_ne_peut_pas_declarer_d_examinateur(): void
    {
        $instructeur = $this->personne(false);

        $this->en($instructeur->user)
            ->post(route('centre.examinateurs_anac.rattacher'), ['demandeur_id' => $this->personne(true)->id])
            ->assertNotFound();   // comme les pages Instructeurs/Examinateurs : inexistantes pour un instructeur (lot 1)

        $this->assertSame(0, RattachementExaminateurAnac::count());
    }

    public function test_le_rattachement_devient_inactif_puis_se_reactive_avec_une_nouvelle_autorisation(): void
    {
        $centre = $this->centre();
        $examinateur = $this->personne(true, now()->subDay()->toDateString()); // autorisation expirée hier

        $this->rattacher($centre, $examinateur)->assertSessionHas('success');
        $rattachement = RattachementExaminateurAnac::where('centre_formation_id', $centre->id)->firstOrFail();
        $this->assertFalse($rattachement->autorisation_en_vigueur, 'Gardé mais inactif : autorisation expirée.');

        $this->autorisation($examinateur, now()->addYear()->toDateString());
        $this->assertTrue($rattachement->fresh()->autorisation_en_vigueur, 'Réactivé automatiquement.');
    }

    public function test_un_centre_ne_retire_pas_le_rattachement_d_un_autre_centre(): void
    {
        $autreCentre = $this->centre();
        $this->rattacher($autreCentre, $this->personne(true))->assertSessionHas('success');
        $rattachement = RattachementExaminateurAnac::where('centre_formation_id', $autreCentre->id)->firstOrFail();

        $this->en($this->centre()->user)
            ->patch(route('centre.examinateurs_anac.retirer', $rattachement->id))
            ->assertNotFound();

        $this->assertNull($rattachement->fresh()->retire_le);
    }
}
