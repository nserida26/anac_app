<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Déconnecte l'utilisateur après une période d'inactivité.
 *
 * Distinct de `session.lifetime`, que toute requête prolonge : les
 * rafraîchissements automatiques, signalés par l'en-tête `X-Passive-Refresh`,
 * ne comptent pas ici comme une activité.
 */
class ExpireInactiveSession
{
    private const DELAI_PAR_DEFAUT = 30;

    /** Clé de session portant l'horodatage de la dernière activité. */
    public const CLE_ACTIVITE = 'derniere_activite';

    /** En-tête des requêtes émises sans action de l'utilisateur. */
    public const ENTETE_PASSIF = 'X-Passive-Refresh';

    /**
     * @param  Request  $request
     * @param  Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (! $request->hasSession() || ! $request->user()) {
            return $next($request);
        }

        $session = $request->session();
        $maintenant = now()->getTimestamp();
        $delai = self::delaiMinutes() * 60;
        $derniereActivite = (int) $session->get(self::CLE_ACTIVITE, $maintenant);

        if ($maintenant - $derniereActivite >= $delai) {
            return $this->expirer($request);
        }

        if (! $request->hasHeader(self::ENTETE_PASSIF)) {
            $session->put(self::CLE_ACTIVITE, $maintenant);
        }

        return $next($request);
    }

    /**
     * Délai d'inactivité en minutes. Une valeur vide, nulle ou invalide revient
     * à 30 : appliquée telle quelle, elle déconnecterait à chaque requête.
     *
     * @return int
     */
    public static function delaiMinutes(): int
    {
        $delai = (int) config('session.inactivity_timeout');

        return $delai > 0 ? $delai : self::DELAI_PAR_DEFAUT;
    }

    /**
     * Ferme la session et exige une nouvelle authentification.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function expirer(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = __('auth.session_expired');

        return $request->expectsJson()
            ? response()->json(['message' => $message], 401)
            : redirect()->route('login')->with('error', $message);
    }
}
