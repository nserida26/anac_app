<?php

namespace Tests\Feature\Licence;

use App\Models\Activity;
use App\Models\Demande;
use App\Models\Paiement;
use App\Models\User;
use App\Services\LicenseApplicationNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use Tests\TestCase;

/** La DAF confirme une seule fois un paiement dont la quittance est déposée. */
class ConfirmationPaiementTest extends TestCase
{
    use DatabaseTransactions;
    use PrepareDemandesLicence;

    private Demande $demande;

    private User $daf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sansNotification();
        $this->demande = $this->demande(['demandeur_cree_demande' => true, 'demandeur_payer' => true]);
        $this->demande->demandeur->user->forceFill(['whatsapp' => '22236000001'])->save();
        $this->daf = $this->compte('daf');
    }

    private function paiement(string $statut): Paiement
    {
        return Paiement::forceCreate([
            'demande_id' => $this->demande->id, 'montant' => 1000, 'statut' => $statut,
            'reference' => 'P-' . uniqid(), 'date_paiement' => '2026-01-01',
        ]);
    }

    /** Compte signataire le plus récent de son rôle : c'est lui que la DAF prévient. */
    private function signataire(string $role, string $whatsapp): void
    {
        $user = $this->compte($role);
        $user->forceFill(['whatsapp' => $whatsapp, 'created_at' => now()->addDay()])->save();
        $user->signature()->forceCreate(['user_id' => $user->id, 'signature' => 'signatures/test.png']);
    }

    private function notifications(): Mockery\MockInterface
    {
        $service = Mockery::mock(LicenseApplicationNotificationService::class);
        $this->app->instance(LicenseApplicationNotificationService::class, $service);

        return $service;
    }

    public function test_la_confirmation_aboutit_et_previent_une_seule_fois(): void
    {
        $this->signataire('dg', '22236000002');
        $this->signataire('dsv', '22236000003');
        $destinataires = [];
        $service = $this->notifications();
        $service->shouldReceive('confirmToPayer')->once()->andReturnUsing(function (...$a) use (&$destinataires) {
            $destinataires[] = $a[3];

            return [];
        });
        $service->shouldReceive('sendApplicationActionRequired')->twice()->andReturnUsing(function (...$a) use (&$destinataires) {
            array_push($destinataires, ...array_filter($a, fn ($v) => in_array($v, ['22236000002', '22236000003'], true)));

            return [];
        });
        $paiement = $this->paiement('Réglée');

        $this->connecter($this->daf)->patch(route('daf.valider_paiement', $paiement))
            ->assertRedirect(route('daf'))->assertSessionHas('success');
        $this->patch(route('daf.valider_paiement', $paiement))
            ->assertRedirect(route('daf'))->assertSessionHas('error', __('trans.paiement_non_confirmable'));

        $this->assertSame('Payé', $paiement->fresh()->statut);
        $this->assertTrue((bool) $this->demande->etatDemande()->value('daf_confirme_pay'));
        $this->assertSame(1, Activity::where('action', 'daf_confirme_pay')->where('demande_id', $this->demande->id)->count());
        $this->assertSame(['22236000001', '22236000002', '22236000003'], $destinataires);
    }

    public function test_un_paiement_sans_quittance_deposee_n_est_pas_confirme(): void
    {
        $service = $this->notifications();
        $service->shouldNotReceive('confirmToPayer');
        $service->shouldNotReceive('sendApplicationActionRequired');

        foreach (['En attente', 'Annulé'] as $statut) {
            $paiement = $this->paiement($statut);
            $this->connecter($this->daf)->patch(route('daf.valider_paiement', $paiement))
                ->assertRedirect(route('daf'))->assertSessionHas('error', __('trans.paiement_non_confirmable'));
            $this->assertSame($statut, $paiement->fresh()->statut);
        }
        $this->assertFalse((bool) $this->demande->etatDemande()->value('daf_confirme_pay'));
    }
}
