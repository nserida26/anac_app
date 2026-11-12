<?php

namespace App\Services;

use App\Models\CentreFormation;
use App\Models\DeclarationFormation;
use App\Models\Formation;
use App\Models\ParticipantDeclaration;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Déclaration de formation par un centre (ou un instructeur), transmise au PEL :
 *  - participants titulaires et/ou ressortissants mauritaniens non titulaires ;
 *  - le PEL valide ou rejette chaque participant ; la validation d'un titulaire
 *    enregistre la formation dans son dossier (FormationService) ;
 *  - la déclaration est « traitée » quand tous les participants ont une décision.
 */
class DeclarationFormationService
{
    public function __construct(private FormationService $formations)
    {
    }

    /**
     * @param array $donnees champs de la déclaration (validés par le contrôleur)
     * @param array<int, array{demandeur_id?: ?int, nom?: ?string, prenom?: ?string, date_naissance?: ?string, nni?: ?string, attestation?: ?UploadedFile}> $participants
     * @return string|null motif du refus, ou null si la déclaration est enregistrée
     */
    public function declarer(CentreFormation $centre, array $donnees, UploadedFile $document, ?UploadedFile $rapport, array $participants): ?string
    {
        if ($participants === []) {
            return __('trans.declaration_sans_participant');
        }
        $titulaires = array_filter(array_column($participants, 'demandeur_id'));
        $nnis = array_filter(array_column($participants, 'nni'));
        if (count($titulaires) !== count(array_unique($titulaires)) || count($nnis) !== count(array_unique($nnis))) {
            return __('trans.declaration_participant_double');
        }

        $stockes = [];
        try {
            DB::transaction(function () use ($centre, $donnees, $document, $rapport, $participants, &$stockes) {
                $declaration = DeclarationFormation::create($donnees + [
                    'centre_formation_id' => $centre->id,
                    'document' => $this->stocker($document, 'formations/declarations', FormationService::DISQUE_ATTESTATION, $stockes),
                    'rapport' => $rapport ? $this->stocker($rapport, FormationService::DOSSIER_RAPPORTS, Formation::DISQUE_RAPPORT, $stockes) : null,
                    'statut' => DeclarationFormation::SOUMISE,
                    'cree_par' => Auth::id(),
                ]);

                foreach ($participants as $participant) {
                    $attestation = $participant['attestation'] ?? null;
                    $declaration->participants()->create([
                        'demandeur_id' => $participant['demandeur_id'] ?? null,
                        'nom' => $participant['nom'] ?? null,
                        'prenom' => $participant['prenom'] ?? null,
                        'date_naissance' => $participant['date_naissance'] ?? null,
                        'nni' => $participant['nni'] ?? null,
                        'attestation' => $attestation
                            ? $this->stocker($attestation, FormationService::DOSSIER_ATTESTATIONS, FormationService::DISQUE_ATTESTATION, $stockes)
                            : null,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            foreach ($stockes as [$disque, $chemin]) {
                Storage::disk($disque)->delete($chemin);
            }
            throw $e;
        }

        return null;
    }

    /** Décision du PEL sur un participant ; renvoie le motif du refus, ou null. */
    public function decider(ParticipantDeclaration $participant, User $pel, bool $valide, ?string $motif = null): ?string
    {
        if (!$pel->estPel()) {
            return __('trans.declaration_reservee_pel');
        }
        if (!$participant->estEnAttente()) {
            return __('trans.participant_deja_traite');
        }
        if (!$valide && !trim((string) $motif)) {
            return __('trans.motif_rejet_requis');
        }

        DB::transaction(function () use ($participant, $pel, $valide, $motif) {
            $formationId = null;
            if ($valide && $participant->estTitulaire()) {
                $formationId = $this->enregistrerFormation($participant)->id;
            }

            $participant->update([
                'statut' => $valide ? ParticipantDeclaration::VALIDEE : ParticipantDeclaration::REJETEE,
                'motif_rejet' => $valide ? null : $motif,
                'traite_par' => $pel->id,
                'traite_le' => now(),
                'formation_id' => $formationId,
            ]);

            $declaration = $participant->declaration;
            if (!$declaration->participants()->where('statut', ParticipantDeclaration::EN_ATTENTE)->exists()) {
                $declaration->update(['statut' => DeclarationFormation::TRAITEE]);
            }
        });

        return null;
    }

    /** Valide tous les participants encore en attente. */
    public function toutValider(DeclarationFormation $declaration, User $pel): ?string
    {
        foreach ($declaration->participants()->where('statut', ParticipantDeclaration::EN_ATTENTE)->get() as $participant) {
            if ($refus = $this->decider($participant, $pel, true)) {
                return $refus;
            }
        }

        return null;
    }

    /** Stocke un fichier et le retient pour nettoyage en cas d'échec. */
    private function stocker(UploadedFile $fichier, string $dossier, string $disque, array &$stockes): string
    {
        $chemin = $fichier->store($dossier, $disque);
        $stockes[] = [$disque, $chemin];

        return $chemin;
    }

    /** Formation du titulaire : attestation individuelle, sinon le document de la déclaration. */
    private function enregistrerFormation(ParticipantDeclaration $participant)
    {
        $declaration = $participant->declaration;

        return $this->formations->enregistrer([
            'demandeur_id' => $participant->demandeur_id,
            'centre_formation_id' => $declaration->centre_formation_id,
            'type_formation_id' => $declaration->type_formation_id,
            'type_licence_id' => $declaration->type_licence_id,
            'intitule_formation' => $declaration->intitule,
            'date_formation' => $declaration->date_formation,
            'lieu' => $declaration->lieu,
            'instructeur_id' => $declaration->instructeur_id,
            'examinateur_id' => $declaration->examinateur_id,
            'dispositif_formation_id' => $declaration->dispositif_formation_id,
            'attestation' => $participant->attestation ?: $declaration->document,
            'rapport' => $declaration->rapport,
            'status' => 'terminee',
        ]);
    }
}
