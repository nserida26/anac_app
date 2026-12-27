<?php

namespace App\Http\Controllers\Concerns;

use App\Services\DonneesLieesService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

/**
 * Suppression refusée dès que des données dépendent de l'enregistrement (cascades en base).
 */
trait SupprimeSiInutilise
{
    /**
     * @param  Model  $enregistrement
     * @param  string  $route  Nom de la route de retour
     * @param  string  $refus  Clé de traduction du message de refus
     * @return RedirectResponse
     */
    protected function supprimerSiInutilise(Model $enregistrement, string $route, string $refus): RedirectResponse
    {
        if (app(DonneesLieesService::class)->existent($enregistrement)) {
            return redirect()->route($route)->with('error', __($refus));
        }
        $enregistrement->delete();

        return redirect()->route($route)->with('success', __('trans.element_deleted'));
    }
}
