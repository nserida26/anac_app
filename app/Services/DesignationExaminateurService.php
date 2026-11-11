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
 * Autorisation d'Examinateur ANAC : seule l'ANAC l'enregistre, pour un détenteur
 * de licence valide déjà instructeur agréé (contrôle bloquant), pour des types de
 * licence et une période donnés. Elle donne le rôle « examinateur_anac ».
 */
class DesignationExaminateurService
{
    public const ROLE = 'examinateur_anac';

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
