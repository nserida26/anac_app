<?php

namespace App\Services;

use App\Models\Demandeur;
use App\Models\DesignationExaminateur;
use App\Models\TypeLicence;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Autorisation d'Examinateur ANAC : seule l'ANAC l'enregistre, pour un instructeur
 * agréé détenant, pour chaque type de licence autorisé, une licence valide portant
 * une « Qualification instructeur » en cours (contrôles bloquants), pour une période
 * donnée. Elle donne le rôle « examinateur_anac ».
 */
class DesignationExaminateurService
{
    public const ROLE = 'examinateur_anac';

    /** Libellé de la qualification exigée sur la licence (table qualifications). */
    public const LIBELLE_QUALIF_INSTRUCTEUR = 'Qualification instructeur';

    /** Durée de validité de la qualification instructeur, comme sur la licence imprimée. */
    public const VALIDITE_QUALIF_INSTRUCTEUR_MOIS = 24;

    /**
     * Enregistre l'autorisation ; renvoie le motif du refus, ou null si elle est créée.
     *
     * @param array{numero: string, date_debut: string, date_fin: string, types_licence: int[]} $donnees
     */
    public function designer(Demandeur $demandeur, array $donnees, UploadedFile $document): ?string
    {
        if (!$demandeur->estInstructeur()) {
            return __('trans.designation_instructeur_requis');
        }
        if (!$demandeur->detientLicenceValide()) {
            return __('trans.designation_licence_valide_requise');
        }
        if (!$demandeur->user) {
            return __('trans.instructeur_sans_compte');
        }
        $nonCouverts = $this->typesNonCouverts($demandeur, $donnees['types_licence']);
        if ($nonCouverts) {
            return __('trans.designation_qualif_instructeur_requise', [
                'types' => TypeLicence::whereIn('id', $nonCouverts)->pluck('nom')->implode(', '),
            ]);
        }

        $chemin = $document->store('autorisations_examinateur', DesignationExaminateur::DISQUE_DOCUMENT);

        try {
            DB::transaction(function () use ($demandeur, $donnees, $chemin) {
                $designation = DesignationExaminateur::create([
                    'demandeur_id' => $demandeur->id,
                    'numero' => $donnees['numero'],
                    'document' => $chemin,
                    'date_debut' => $donnees['date_debut'],
                    'date_fin' => $donnees['date_fin'],
                    'designe_par' => Auth::id(),
                ]);
                $designation->typesLicence()->sync($donnees['types_licence']);
                $demandeur->user->assignRole(self::ROLE);
            });
        } catch (\Throwable $e) {
            Storage::disk(DesignationExaminateur::DISQUE_DOCUMENT)->delete($chemin);
            throw $e;
        }

        return null;
    }

    /** Retire l'autorisation (historisée) ; le rôle part avec la dernière autorisation active. */
    public function retirer(DesignationExaminateur $designation): void
    {
        DB::transaction(function () use ($designation) {
            $designation->update(['retiree_le' => now(), 'retiree_par' => Auth::id()]);

            $demandeur = $designation->demandeur;
            if ($demandeur->user && !$demandeur->designationsExaminateur()->actives()->exists()) {
                $demandeur->user->removeRole(self::ROLE);
            }
        });
    }

    /**
     * Types de licence demandés qui ne sont PAS couverts : pour chacun, il faut une licence
     * valide de ce type portant une « Qualification instructeur » encore en cours
     * (date d'examen + 24 mois, fin de mois, comme sur la licence imprimée).
     *
     * @param  Demandeur $demandeur
     * @param  int[]     $typesLicence  identifiants de type_licences
     * @return int[]     identifiants non couverts (vide si tout est couvert)
     */
    public function typesNonCouverts(Demandeur $demandeur, array $typesLicence): array
    {
        $couverts = $this->typesCouverts($demandeur);

        return array_values(array_diff(array_map('intval', $typesLicence), $couverts));
    }

    /**
     * Types de licence pour lesquels le titulaire détient aujourd'hui une licence valide
     * portant une « Qualification instructeur » en cours.
     *
     * @param  Demandeur $demandeur
     * @return int[]
     */
    public function typesCouverts(Demandeur $demandeur): array
    {
        // Qualification en cours si (date d'examen + 24 mois, fin de mois) >= aujourd'hui,
        // soit date d'examen >= premier jour du mois, 24 mois en arrière.
        $examenDepuis = today()->subMonths(self::VALIDITE_QUALIF_INSTRUCTEUR_MOIS)->startOfMonth()->toDateString();

        return DB::table('licences')
            ->join('demandes', 'demandes.id', '=', 'licences.demande_id')
            ->join('qualification_demandeurs', 'qualification_demandeurs.demande_id', '=', 'licences.demande_id')
            ->join('qualifications', 'qualifications.id', '=', 'qualification_demandeurs.qualification_id')
            ->where('licences.demandeur_id', $demandeur->id)
            ->where('licences.licence_valide', true)
            ->where('licences.licence_bloque', false)
            ->where('licences.date_expiration', '>', now())
            ->where('qualifications.libelle', self::LIBELLE_QUALIF_INSTRUCTEUR)
            ->whereDate('qualification_demandeurs.date_examen', '>=', $examenDepuis)
            ->distinct()
            ->pluck('demandes.type_licence_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Une autorisation existante respecte-t-elle encore la condition de qualification ?
     * Sert au badge « À vérifier » (les anciennes autorisations ne sont jamais modifiées).
     *
     * @param  DesignationExaminateur $designation  avec typesLicence et demandeur chargés de préférence
     * @return int[] types de l'autorisation non couverts (vide si conforme)
     */
    public function typesNonConformes(DesignationExaminateur $designation): array
    {
        return $this->typesNonCouverts($designation->demandeur, $designation->typesLicence->pluck('id')->all());
    }

    /**
     * Un détenteur peut-il enregistrer cet examen / cette formation en cette qualité ?
     * Renvoie le motif du refus, ou null si c'est permis.
     */
    public function verifierFormation(Demandeur $formateur, string $qualite, string $date, ?int $typeLicenceId): ?string
    {
        if ($qualite === 'instructeur') {
            return $formateur->estInstructeur() ? null : __('trans.pas_instructeur');
        }

        if (!$typeLicenceId) {
            return __('trans.type_licence_requis_examen');
        }
        if (!$formateur->estExaminateurDesigne($date, $typeLicenceId)) {
            return __('trans.examen_hors_designation', ['type' => optional(TypeLicence::find($typeLicenceId))->nom]);
        }

        return null;
    }
}
