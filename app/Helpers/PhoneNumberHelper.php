<?php

namespace App\Helpers;

/**
 * Normalisation et validation des numéros de téléphone / WhatsApp.
 *
 * Les numéros peuvent comporter un indicatif international (ex. « +222 ») ainsi
 * que des séparateurs de présentation (espaces, points, tirets, parenthèses).
 */
class PhoneNumberHelper
{
    /**
     * Nombre minimal de chiffres d'un numéro valide.
     */
    private const MIN_DIGITS = 6;

    /**
     * Nombre maximal de chiffres d'un numéro valide.
     */
    private const MAX_DIGITS = 15;

    /**
     * Compacte un numéro en conservant son éventuel indicatif international.
     *
     * Les séparateurs de présentation sont retirés ; seul le « + » initial est
     * conservé. Aucun contrôle de validité n'est effectué ici.
     *
     * @param  string $value Numéro saisi par l'utilisateur.
     * @return string Numéro compact (ex. « +22212345678 »).
     */
    public static function normalize(string $value): string
    {
        $normalized = preg_replace('/[\s.\-()]+/', '', trim($value));

        return $normalized === null ? '' : $normalized;
    }

    /**
     * Indique si un numéro est valide après normalisation.
     *
     * Un numéro valide contient entre 6 et 15 chiffres, éventuellement précédés
     * d'un « + ». Les lettres et un « + » isolé sont refusés.
     *
     * @param  string $value Numéro saisi par l'utilisateur.
     * @return bool
     */
    public static function isValid(string $value): bool
    {
        $pattern = '/^\+?[0-9]{' . self::MIN_DIGITS . ',' . self::MAX_DIGITS . '}$/';

        return preg_match($pattern, self::normalize($value)) === 1;
    }
}
