<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;

/**
 * Libellés affichés des rôles (resources/lang/{fr,en}/roles.php).
 * Les noms techniques Spatie restent les clés : renommer « examinateur »
 * casserait les routes, la redirection après connexion et les contrôles d'accès.
 */
class Roles
{
    public static function libelle(?string $nom): string
    {
        if ($nom === null || $nom === '') {
            return '';
        }

        return Lang::has('roles.' . $nom) ? __('roles.' . $nom) : $nom;
    }

    /** Libellés d'une liste de rôles, séparés par une virgule. */
    public static function libelles(iterable $noms): string
    {
        return collect($noms)->map(fn ($nom) => self::libelle($nom))->implode(', ');
    }
}
