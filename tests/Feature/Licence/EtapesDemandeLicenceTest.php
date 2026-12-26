<?php

namespace Tests\Feature\Licence;

use App\Models\Demande;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Étapes d'une demande de licence : chacune n'est ouverte qu'à son rôle (DemandePolicy::changerEtat).
 */
class EtapesDemandeLicenceTest extends TestCase
{
    use DatabaseTransactions;
    use PrepareDemandesLicence;

    private const ROLES = ['user', 'dg', 'dta', 'admin', 'dsv', 'dsad', 'dsna', 'daf', 'compagnie', 'sma', 'sla', 'agent'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->sansNotification();
    }

    /** Étape et rôles qui peuvent la franchir. */
    public function etapes(): array
    {
        return [
            'dg_annoter' => ['dg_annoter', ['dg']],
            'dg_valider' => ['dg_valider', ['dg']],
            'dsv_annoter' => ['dsv_annoter', ['dsv']],
            'dsv_valider' => ['dsv_valider', ['dsv']],
            'pel_annoter' => ['pel_annoter', ['admin']],
            'pel_valider' => ['pel_valider', ['admin']],
            'sm_valider' => ['sm_valider', ['sma', 'admin']],
            'sl_valider' => ['sl_valider', ['sla', 'admin']],
        ];
    }

    private function franchir(User $user, Demande $demande, $etape)
    {
        return $this->connecter($user)->post(route('update-state-licence', $demande->id), ['action' => $etape, 'is_approved' => 1]);
    }

    /** @dataProvider etapes */
    public function test_chaque_etape_est_reservee_a_son_role(string $etape, array $autorises): void
    {
        foreach (self::ROLES as $role) {
            $demande = $this->demande(['demandeur_cree_demande' => true]);
            $reponse = $this->franchir($this->compte($role), $demande, $etape);

            if (in_array($role, $autorises, true)) {
                $reponse->assertRedirect()->assertSessionHas('success');
            } else {
                $reponse->assertForbidden();
            }
            $this->assertSame(in_array($role, $autorises, true), (bool) $demande->etatDemande->fresh()->{$etape}, "$role / $etape");
        }
    }

    /** @dataProvider etapes */
    public function test_un_demandeur_ne_fait_pas_avancer_sa_propre_demande(string $etape): void
    {
        $demande = $this->demande(['demandeur_cree_demande' => true]);

        $this->franchir($demande->demandeur->user, $demande, $etape)->assertForbidden();
        $this->assertFalse((bool) $demande->etatDemande->fresh()->{$etape});
    }

    public function test_seul_le_demandeur_envoie_sa_demande_une_seule_fois(): void
    {
        $demande = $this->demande();
        $intrus = $this->demande()->demandeur->user;

        $this->franchir($intrus, $demande, 'demandeur_cree_demande')->assertForbidden();
        $this->franchir($this->compte('admin'), $demande, 'demandeur_cree_demande')->assertForbidden();
        $this->assertFalse((bool) $demande->etatDemande->fresh()->demandeur_cree_demande);

        $this->franchir($demande->demandeur->user, $demande, 'demandeur_cree_demande')->assertSessionHas('success');
        $this->assertTrue((bool) $demande->etatDemande->fresh()->demandeur_cree_demande);
        $this->franchir($demande->demandeur->user, $demande, 'demandeur_cree_demande')->assertForbidden();
    }

    public function test_les_etapes_inutilisees_ou_inconnues_sont_refusees(): void
    {
        $demande = $this->demande(['demandeur_cree_demande' => true]);
        $admin = $this->compte('admin');

        foreach (['daf_confirme_pay', 'dg_signer', 'agent_imprimer', 'inconnue', '', null, ['pel_valider']] as $etape) {
            $this->franchir($admin, $demande, $etape)->assertForbidden();
        }
    }
}
