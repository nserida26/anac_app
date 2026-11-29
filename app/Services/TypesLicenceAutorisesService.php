<?php

namespace App\Services;

use App\Models\Demandeur;
use App\Models\TypeLicence;
use Illuminate\Support\Collection;

/**
 * Types de licence qu'un demandeur peut choisir selon le type de demande.
 *
 * Pour un titulaire (au moins une licence dans le système, valide ou expirée) :
 *  - délivrance initiale : seulement les types qu'il ne détient pas ;
 *  - demandes portant sur une licence détenue (qualification, visite médicale,
 *    compétence linguistique, réémission, transformation) : seulement ses types ;
 *  - autres demandes (conversion, validation, carte stagiaire) : tous les types.
 * Sans licence dans le système, aucune restriction (licences papier non saisies).
 */
class TypesLicenceAutorisesService
{
    public const TYPE_DELIVRANCE_INITIALE = 1;

    /** Types de demande qui portent sur une licence déjà détenue. */
    public const TYPES_DEMANDE_LICENCE_DETENUE = [2, 4, 5, 6, 9, 10];

    /**
     * Identifiants des types de licence détenus par le demandeur (licences valides ou expirées).
     *
     * @param  Demandeur|null  $demandeur
     * @return Collection<int, int>
     */
    public function typesDetenus(?Demandeur $demandeur): Collection
    {
        if (!$demandeur) {
            return collect();
        }

        return TypeLicence::whereIn('nom', $demandeur->licences()->select('type_licence'))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    /**
     * Motif du refus du type de licence pour ce type de demande, ou null s'il est permis.
     * La restriction aux types détenus ne s'applique pas à l'administration.
     *
     * @param  Demandeur|null  $demandeur
     * @param  int  $typeDemandeId
     * @param  TypeLicence  $typeLicence
     * @param  bool  $parAdmin  Modification faite par l'administration.
     * @return string|null
     */
    public function refus(?Demandeur $demandeur, int $typeDemandeId, TypeLicence $typeLicence, bool $parAdmin): ?string
    {
        $detenus = $this->typesDetenus($demandeur);

        if ($typeDemandeId === self::TYPE_DELIVRANCE_INITIALE && $detenus->contains((int) $typeLicence->id)) {
            return __('trans.licence_deja_detenue', ['type' => $typeLicence->nom]);
        }

        if (!$parAdmin && $detenus->isNotEmpty()
            && in_array($typeDemandeId, self::TYPES_DEMANDE_LICENCE_DETENUE, true)
            && !$detenus->contains((int) $typeLicence->id)) {
            return __('trans.type_licence_non_detenue', [
                'types' => TypeLicence::whereIn('id', $detenus)->orderBy('nom')->pluck('nom')->implode(', '),
            ]);
        }

        return null;
    }

    /**
     * Règles transmises à l'affichage (filtrage des listes côté navigateur).
     *
     * @param  Demandeur|null  $demandeur
     * @return array{detenus: int[], initiale: int, lies: int[]}
     */
    public function regles(?Demandeur $demandeur): array
    {
        return [
            'detenus' => $this->typesDetenus($demandeur)->all(),
            'initiale' => self::TYPE_DELIVRANCE_INITIALE,
            'lies' => self::TYPES_DEMANDE_LICENCE_DETENUE,
        ];
    }
}
