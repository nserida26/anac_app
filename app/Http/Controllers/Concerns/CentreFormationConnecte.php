<?php

namespace App\Http\Controllers\Concerns;

use App\Models\CentreFormation;
use Illuminate\Support\Facades\Auth;

/**
 * Centre de formation (ou espace instructeur) du compte connecté :
 * toujours celui du compte, jamais une valeur du formulaire.
 */
trait CentreFormationConnecte
{
    protected function centreConnecte(): CentreFormation
    {
        $centre = CentreFormation::where('user_id', Auth::id())->first();
        abort_unless($centre, 403, __('trans.create_centre_first'));

        return $centre;
    }
}
