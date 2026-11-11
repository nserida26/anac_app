<?php

namespace App\Services;

use App\Models\CentreFormation;
use App\Models\Demandeur;
use App\Models\DesignationExaminateur;
use App\Models\Formation;
use App\Models\SollicitationExaminateur;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Cycle d'une sollicitation d'Examinateur ANAC par un centre de formation :
 * demande → acceptation ou refus → rapport (création de la formation).
 * Chaque méthode renvoie le motif du refus, ou null si l'action est faite.
 * Les droits de l'examinateur dépendent de la validité de son autorisation
 * (date de l'examen et type de licence).
 */
class SollicitationExaminateurService
{
    public function __construct(private DesignationExaminateurService $autorisations)
    {
    }

    /**
     * @param array{designation_examinateur_id: int, demandeur_id: int, type_licence_id: int, type_formation_id: ?int, date_examen: string, lieu: ?string, message: ?string} $donnees
     */
    public function solliciter(CentreFormation $centre, array $donnees): ?string
    {
        $designation = DesignationExaminateur::find($donnees['designation_examinateur_id']);

        if (!$this->autoriseA($designation, $donnees['date_examen'], (int) $donnees['type_licence_id'])) {
            return __('trans.sollicitation_hors_autorisation');
        }
        if ((int) $designation->demandeur_id === (int) $donnees['demandeur_id']) {
            return __('trans.sollicitation_auto_examen');
        }

        SollicitationExaminateur::create($donnees + [
            'centre_formation_id' => $centre->id,
            'statut' => SollicitationExaminateur::EN_ATTENTE,
            'cree_par' => Auth::id(),
        ]);

        return null;
    }

    public function accepter(SollicitationExaminateur $sollicitation): ?string
    {
        if (!$sollicitation->estEnAttente()) {
            return __('trans.sollicitation_deja_traitee');
        }
        if (!$this->autoriseA($sollicitation->designation, $sollicitation->date_examen, $sollicitation->type_licence_id)) {
            return __('trans.autorisation_non_valide_pour_examen');
        }

        $sollicitation->update(['statut' => SollicitationExaminateur::ACCEPTEE, 'repondu_le' => now()]);

        return null;
    }

    public function refuser(SollicitationExaminateur $sollicitation, string $motif): ?string
    {
        if (!$sollicitation->estEnAttente()) {
            return __('trans.sollicitation_deja_traitee');
        }

        $sollicitation->update(['statut' => SollicitationExaminateur::REFUSEE, 'motif_refus' => $motif, 'repondu_le' => now()]);

        return null;
    }

    public function annuler(SollicitationExaminateur $sollicitation): ?string
    {
        if (!$sollicitation->estAnnulable()) {
            return __('trans.sollicitation_deja_traitee');
        }

        $sollicitation->update(['statut' => SollicitationExaminateur::ANNULEE]);

        return null;
    }

    /** L'examinateur dépose son rapport : la formation (examen) est créée pour le centre. */
    public function deposerRapport(SollicitationExaminateur $sollicitation, UploadedFile $rapport, UploadedFile $attestation): ?string
    {
        if (!$sollicitation->estAcceptee()) {
            return __('trans.sollicitation_non_acceptee');
        }

        $examinateur = $sollicitation->examinateur();
        $refus = $this->autorisations->verifierFormation($examinateur, 'examinateur', $sollicitation->date_examen->toDateString(), $sollicitation->type_licence_id);
        if ($refus) {
            return $refus;
        }

        $cheminRapport = $rapport->store('formations/rapports', Formation::DISQUE_RAPPORT);
        $cheminAttestation = $attestation->store('formations/attestations', 'public');

        try {
            DB::transaction(function () use ($sollicitation, $examinateur, $cheminRapport, $cheminAttestation) {
                $formation = Formation::create([
                    'demandeur_id' => $sollicitation->demandeur_id,
                    'centre_formation_id' => $sollicitation->centre_formation_id,
                    'type_formation_id' => $sollicitation->type_formation_id,
                    'type_licence_id' => $sollicitation->type_licence_id,
                    'date_formation' => $sollicitation->date_examen,
                    'lieu' => $sollicitation->lieu,
                    'rapport' => $cheminRapport,
                    'attestation' => $cheminAttestation,
                    'formateur_demandeur_id' => $examinateur->id,
                    'qualite_formateur' => 'examinateur',
                    'status' => 'terminee',
                ]);

                $sollicitation->update(['statut' => SollicitationExaminateur::REALISEE, 'formation_id' => $formation->id]);
            });
        } catch (\Throwable $e) {
            Storage::disk(Formation::DISQUE_RAPPORT)->delete($cheminRapport);
            Storage::disk('public')->delete($cheminAttestation);
            throw $e;
        }

        return null;
    }

    /** Autorisation non retirée, en vigueur à la date de l'examen et couvrant le type de licence. */
    private function autoriseA(?DesignationExaminateur $designation, $date, int $typeLicenceId): bool
    {
        return $designation
            && DesignationExaminateur::whereKey($designation->id)->enVigueur($date)->couvrant($typeLicenceId)->exists();
    }
}
