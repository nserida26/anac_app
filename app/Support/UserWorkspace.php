<?php

namespace App\Support;

use App\Models\User;

/**
 * Résolution de l'espace de travail d'un utilisateur authentifié.
 *
 * Source unique de vérité partagée par la redirection après connexion
 * (LoginController) et par la page d'accueil, où le lien « Mon espace »
 * remplace les liens Login / Register quand une session est active.
 */
class UserWorkspace
{
    /**
     * Chemin de l'espace associé à chaque rôle.
     *
     * L'ordre compte : le premier rôle correspondant est retenu, du plus
     * spécifique au plus général (`user` reste le repli des demandeurs).
     *
     * Ajouter un espace = ajouter une ligne ici.
     *
     * @var array<string, string>
     */
    public const PATHS = [
        'admin' => '/admin',
        // Instructeur et Examinateur ANAC (personnes physiques, aussi titulaires « user ») :
        // leur interface est celle d'un centre de formation ; l'espace titulaire reste en lien.
        'instructeur' => '/centre',
        'examinateur_anac' => '/examinateur-anac',
        'user' => '/user',
        'dg' => '/dir/dg',
        'dsv' => '/dir/dsv',
        'dsv_verificateur' => '/dir/demandeAutorisations',
        'dta' => '/dir/dta',
        'dsad' => '/dir/dsad',
        'dsna' => '/dir/dsna',
        'sma' => '/sec/sma',
        'sla' => '/sec/sla',
        'examinateur' => '/examinateur',
        'evaluateur' => '/evaluateur',
        'daf' => '/daf',
        'agent' => '/agent',
        'centre' => '/centre',
        'centre_medical' => '/centre-medical',
        'compagnie' => '/compagnie',
    ];

    /**
     * Retourne le chemin de l'espace de travail d'un utilisateur.
     *
     * Le chemin `/user` dispatche ensuite vers l'espace autorisations ou
     * licences selon le type de compte du demandeur.
     *
     * @param  User|null $user Utilisateur authentifié (null si invité).
     * @return string Chemin relatif, utilisable dans url() ou route()-free.
     */
    public static function pathFor(?User $user): string
    {
        if ($user === null) {
            return '/';
        }

        foreach (self::PATHS as $role => $path) {
            if ($user->hasRole($role)) {
                return $path;
            }
        }

        // Comportement historique : un compte sans rôle connu reste un demandeur.
        return '/user';
    }

    /**
     * Retourne l'URL absolue de l'espace de travail d'un utilisateur.
     *
     * @param  User|null $user
     * @return string|null Null pour un invité, afin que la vue affiche les liens publics.
     */
    public static function urlFor(?User $user): ?string
    {
        return $user === null ? null : url(self::pathFor($user));
    }
}
