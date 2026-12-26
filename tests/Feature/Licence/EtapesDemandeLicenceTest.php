<?php

namespace Tests\Feature\Licence;

use App\Models\Demande;
use App\Models\ImputationDemande;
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

    /** Étape, rôles qui peuvent la franchir, étapes préalables et type de demande. */
    public function etapes(): array
    {
        $visite = Demande::TYPE_VISITE_MEDICALE;

        return [
            'dg_annoter' => ['dg_annoter', ['dg'], []],
            'dsv_annoter' => ['dsv_annoter', ['dsv'], ['dg_annoter']],
            'pel_annoter' => ['pel_annoter', ['admin'], ['dsv_annoter']],
            'sm_valider' => ['sm_valider', ['sma', 'admin'], ['pel_annoter'], $visite],
            'sl_valider' => ['sl_valider', ['sla', 'admin'], ['pel_annoter']],
            'pel_valider' => ['pel_valider', ['admin'], ['sl_valider']],
            'dsv_valider' => ['dsv_valider', ['dsv'], ['pel_valider']],
            'dg_valider' => ['dg_valider', ['dg'], ['pel_valider', 'dsv_valider']],
        ];
    }

    /** Demande soumise dont les étapes données sont faites. */
    private function soumise(array $faites = [], int $typeDemande = 2): Demande
    {
        return $this->demande(array_fill_keys(array_merge(['demandeur_cree_demande'], $faites), true), $typeDemande);
    }

    private function franchir(User $user, Demande $demande, $etape)
    {
        return $this->connecter($user)->post(route('update-state-licence', $demande->id), ['action' => $etape, 'is_approved' => 1]);
    }

    /** @dataProvider etapes */
    public function test_chaque_etape_est_reservee_a_son_role(string $etape, array $autorises, array $avant, int $type = 2): void
    {
        foreach (self::ROLES as $role) {
            $demande = $this->soumise($avant, $type);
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
    public function test_un_demandeur_ne_fait_pas_avancer_sa_propre_demande(string $etape, array $autorises, array $avant, int $type = 2): void
    {
        $demande = $this->soumise($avant, $type);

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

        // Double clic : la demande est bien partie, le second envoi l'indique sans rien réinitialiser.
        $demande->etatDemande->fresh()->update(['dg_annoter' => true]);
        $this->franchir($demande->demandeur->user, $demande, 'demandeur_cree_demande')
            ->assertRedirect(route('user.licences.index'))->assertSessionHas('success', __('trans.demande_deja_envoyee'));
        $this->assertTrue((bool) $demande->etatDemande->fresh()->dg_annoter);
    }

    /** @dataProvider etapes */
    public function test_une_etape_prematuree_ou_deja_faite_ne_change_rien(string $etape, array $autorises, array $avant, int $type = 2): void
    {
        $compte = $this->compte($autorises[0]);
        $avantTout = $this->demande(array_fill_keys($avant, true), $type);
        $refus = [$avantTout];
        foreach ($avant as $manquante) {
            $refus[] = $this->soumise(array_diff($avant, [$manquante]), $type);
        }

        foreach ($refus as $demande) {
            $this->franchir($compte, $demande, $etape)->assertRedirect()
                ->assertSessionHas('error', __('trans.etape_indisponible'))->assertSessionMissing('success');
            $this->assertFalse((bool) $demande->etatDemande->fresh()->{$etape});
        }

        $this->franchir($compte, $this->soumise(array_merge($avant, [$etape]), $type), $etape)
            ->assertSessionHas('error', __('trans.etape_indisponible'));
    }

    public function test_sma_et_sla_restent_chacun_dans_leur_circuit(): void
    {
        $visite = $this->soumise(['pel_annoter'], Demande::TYPE_VISITE_MEDICALE);
        $autre = $this->soumise(['pel_annoter']);

        $this->franchir($this->compte('sma'), $autre, 'sm_valider')->assertSessionHas('error');
        $this->franchir($this->compte('sla'), $visite, 'sl_valider')->assertSessionHas('error');
    }

    public function test_la_sma_ne_valide_pas_une_visite_gardee_par_le_pel(): void
    {
        $pel = $this->compte('admin');
        $demande = $this->soumise(['pel_annoter'], Demande::TYPE_VISITE_MEDICALE);
        ImputationDemande::forceCreate([
            'demande_id' => $demande->id, 'type' => ImputationDemande::TRAITEE_PAR_PEL,
            'role_auteur' => ImputationDemande::ROLE_PEL, 'auteur_id' => $pel->id, 'active' => true,
        ]);

        $this->franchir($this->compte('sma'), $demande, 'sm_valider')->assertSessionHas('error');
        $this->franchir($pel, $demande, 'sm_valider')->assertSessionHas('success');
    }

    /** @dataProvider circuits */
    public function test_le_circuit_complet_aboutit(int $type, string $role, string $etapeService): void
    {
        $demande = $this->demande([], $type);
        $circuit = [
            [$demande->demandeur->user, 'demandeur_cree_demande'], [$this->compte('dg'), 'dg_annoter'],
            [$this->compte('dsv'), 'dsv_annoter'], [$this->compte('admin'), 'pel_annoter'],
            [$this->compte($role), $etapeService], [$this->compte('admin'), 'pel_valider'],
            [$this->compte('dsv'), 'dsv_valider'], [$this->compte('dg'), 'dg_valider'],
        ];
        foreach ($circuit as [$compte, $etape]) {
            $this->franchir($compte, $demande, $etape)->assertSessionHas('success');
            $this->assertTrue((bool) $demande->etatDemande->fresh()->{$etape}, $etape);
        }
    }

    public function circuits(): array
    {
        return [
            'visite médicale' => [Demande::TYPE_VISITE_MEDICALE, 'sma', 'sm_valider'],
            'renouvellement' => [2, 'sla', 'sl_valider'],
        ];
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
