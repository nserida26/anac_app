<?php

namespace Tests\Feature\Licence;

use App\Models\Compagnie;
use App\Models\Demandeur;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** La validation d'un demandeur ne vaut que pour la compagnie qui l'a donnée. */
class RattachementCompagnieTest extends TestCase
{
    use DatabaseTransactions;
    use PrepareDemandesLicence;

    private Demandeur $demandeur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sansNotification();
        $this->demandeur = $this->demande()->demandeur;
        $this->demandeur->forceFill(['compagnie_id' => $this->compagnie(), 'valider_compagnie' => true])->save();
    }

    private function compagnie(): int
    {
        return Compagnie::forceCreate([
            'nom_entreprise' => 'Compagnie ' . uniqid(), 'adresse' => 'Nouakchott', 'panier' => 0,
            'user_id' => $this->compte('compagnie')->id,
        ])->id;
    }

    private function enregistrerProfil(?int $compagnie): Demandeur
    {
        $user = $this->demandeur->user;
        $this->connecter($user)->put(route('user.profile.update'), [
            'np' => 'Titulaire', 'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne',
            'compagnie_id' => $compagnie, 'email' => $user->email, 'whatsapp' => '+22236000000',
        ])->assertSessionHasNoErrors()->assertRedirect(route('user.profile'));

        return $this->demandeur->fresh();
    }

    public function test_changer_de_compagnie_remet_la_validation_a_zero(): void
    {
        $nouvelle = $this->compagnie();
        $demandeur = $this->enregistrerProfil($nouvelle);

        $this->assertSame($nouvelle, (int) $demandeur->compagnie_id);
        $this->assertFalse((bool) $demandeur->valider_compagnie);
    }

    public function test_quitter_sa_compagnie_retire_la_validation(): void
    {
        $demandeur = $this->enregistrerProfil(null);

        $this->assertNull($demandeur->compagnie_id);
        $this->assertFalse((bool) $demandeur->valider_compagnie);
    }

    public function test_garder_sa_compagnie_conserve_la_validation(): void
    {
        $this->assertTrue((bool) $this->enregistrerProfil((int) $this->demandeur->compagnie_id)->valider_compagnie);
    }

    public function test_un_compte_autorisation_sans_compagnie_dans_le_formulaire_garde_sa_validation(): void
    {
        $this->demandeur->user->forceFill(['user_type' => 'autorisation'])->save();
        $demandeur = $this->enregistrerProfil(null);

        $this->assertNotNull($demandeur->compagnie_id);
        $this->assertTrue((bool) $demandeur->valider_compagnie);
    }
}
