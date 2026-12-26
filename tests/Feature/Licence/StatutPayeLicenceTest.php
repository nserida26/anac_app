<?php

namespace Tests\Feature\Licence;

use App\Models\Demande;
use App\Services\DemandeLicenceFilters;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Une demande payée par le demandeur ou par sa compagnie s'affiche et se filtre comme « Payée ». */
class StatutPayeLicenceTest extends TestCase
{
    use DatabaseTransactions;
    use PrepareDemandesLicence;

    /** @return array<int, int> Demandes retenues par le filtre, parmi celles du test. */
    private function filtrer(string $statut, array $ids): array
    {
        $requete = Demande::whereIn('id', $ids)->orderBy('id');
        $this->app->make(DemandeLicenceFilters::class)->applyLicenceFilters($requete, ['statuses' => [$statut]]);

        return $requete->pluck('id')->all();
    }

    public function test_le_badge_et_le_filtre_concordent(): void
    {
        $soumise = ['demandeur_cree_demande' => true, 'dg_annoter' => true];
        $demandes = [
            'demandeur' => $this->demande($soumise + ['demandeur_payer' => true]),
            'compagnie' => $this->demande($soumise + ['compagnie_payer' => true]),
            'impayee' => $this->demande($soumise),
            'confirmee' => $this->demande($soumise + ['compagnie_payer' => true, 'daf_confirme_pay' => true]),
        ];
        $ids = array_map(fn (Demande $demande) => $demande->id, $demandes);

        $this->assertSame(
            ['demandeur' => 'paid', 'compagnie' => 'paid', 'impayee' => 'under_review', 'confirmee' => 'payment_confirmed'],
            array_map(fn (Demande $demande) => $demande->etat_workflow, $demandes)
        );
        $this->assertSame([$ids['demandeur'], $ids['compagnie']], $this->filtrer('paid', $ids));
        $this->assertSame([$ids['impayee']], $this->filtrer('under_review', $ids));
        $this->assertSame([$ids['confirmee']], $this->filtrer('payment_confirmed', $ids));
    }
}
