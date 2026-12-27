<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Ferme la session d'un compte désactivé, qu'elle soit nouvelle ou déjà ouverte.
 */
class RefuserCompteDesactive
{
    /**
     * @param  Request  $request
     * @param  Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user() || ! $this->estRefuse($request)) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = __('auth.compte_desactive');

        return $request->expectsJson()
            ? response()->json(['message' => $message], 401)
            : redirect()->route('login')->with('error', $message);
    }

    /** Une compagnie désactivée perd aussi l'accès aux comptes ouverts en son nom. */
    private function estRefuse(Request $request): bool
    {
        if ($request->user()->estDesactive()) {
            return true;
        }

        $compagnie = $request->session()->get('original_compagnie_user');

        return $compagnie !== null && optional(User::find($compagnie))->estDesactive() === true;
    }
}
