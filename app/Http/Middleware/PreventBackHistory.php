<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Interdit au navigateur de conserver les pages servies à un utilisateur
 * connecté : après la déconnexion, le bouton « Retour » redemande la page au
 * serveur, qui en refuse l'accès.
 */
class PreventBackHistory
{
    /**
     * @param  Request  $request
     * @param  Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Relevé avant le traitement : la requête de déconnexion est concernée aussi.
        $connecte = $request->user() !== null;

        $response = $next($request);

        if ($connecte || $request->user() !== null) {
            // `headers` est commun à tous les types de réponse (vue, fichier, flux).
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
