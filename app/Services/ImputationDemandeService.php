<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Demande;
use App\Models\Evaluateur;
use App\Models\ImputationDemande;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Imputation des demandes à l'étape médicale, avec historique (qui, quoi, à qui, quand).
 *  - la SMA impute à un évaluateur médical de l'ANAC ;
 *  - pour une visite médicale (type 5), le PEL impute à un évaluateur, à la SMA,
 *    ou garde la demande pour la traiter lui-même.
 * Une réimputation désactive la précédente sans l'effacer. Pas de notification WhatsApp.
 */
class ImputationDemandeService
{
    public const ROLE_EVALUATEUR = 'evaluateur';

    /** Évaluateurs médicaux imputables : les comptes ayant le rôle (avec ou sans fiche). */
    public function evaluateurs(): Collection
    {
        return User::role(self::ROLE_EVALUATEUR)->with('evaluateur')->get()
            ->sortBy(fn (User $u) => $this->nom($u))->values();
    }

    /**
     * Choix d'imputation offerts à ce compte pour cette demande, dans son état actuel (vide = aucun).
     *  - PEL : visite médicale annotée par la DSV ;
     *  - SMA : demande transmise par le PEL et dont la SMA a la charge (pas gardée ni imputée par le PEL).
     */
    public function choixPour(User $auteur, Demande $demande): array
    {
        $etat = $demande->etatDemande;
        if (!$etat || $this->estValidee($demande)) {
            return [];
        }

        if ($auteur->estPel() && $demande->estVisiteMedicale() && $etat->dsv_annoter) {
            return [ImputationDemande::VERS_EVALUATEUR, ImputationDemande::VERS_SMA, ImputationDemande::TRAITEE_PAR_PEL];
        }

        if ($auteur->hasRole('sma') && $etat->pel_annoter && $demande->valideurMedical() === ImputationDemande::ROLE_SMA) {
            return [ImputationDemande::VERS_EVALUATEUR];
        }

        return [];
    }

    public function estValidee(Demande $demande): bool
    {
        return (bool) (optional($demande->etatDemande)->evaluateur_valider || optional($demande->etatDemande)->sm_valider);
    }

    /** Impute la demande ; renvoie le motif du refus, ou null si c'est fait. */
    public function imputer(Demande $demande, User $auteur, string $type, ?int $destinataireId = null, ?string $commentaire = null): ?string
    {
        if ($this->estValidee($demande)) {
            return __('trans.imputation_demande_deja_validee');
        }
        if (!in_array($type, $this->choixPour($auteur, $demande), true)) {
            return __('trans.imputation_non_autorisee');
        }

        $destinataire = null;
        if ($type === ImputationDemande::VERS_EVALUATEUR) {
            $destinataire = User::role(self::ROLE_EVALUATEUR)->find($destinataireId);
            if (!$destinataire) {
                return __('trans.imputation_evaluateur_requis');
            }
        }

        DB::transaction(function () use ($demande, $auteur, $type, $destinataire, $commentaire) {
            $demande->imputations()->active()->update(['active' => false]);

            ImputationDemande::create([
                'demande_id' => $demande->id,
                'auteur_id' => $auteur->id,
                'role_auteur' => $auteur->estPel() ? ImputationDemande::ROLE_PEL : ImputationDemande::ROLE_SMA,
                'type' => $type,
                'destinataire_id' => optional($destinataire)->id,
                'commentaire' => $commentaire,
            ]);

            // Indicateurs du circuit existant : la demande quitte le PEL, l'évaluateur courant est mis à jour.
            $demande->update(['evaluateur_id' => optional($destinataire)->id]);
            optional($demande->etatDemande)->update([
                'pel_annoter' => true,
                'evaluateur_annoter' => $destinataire !== null,
            ]);

            if ($destinataire) {
                Evaluateur::pourCompte($destinataire); // fiche créée au besoin (comptes sans fiche)
            }
            Activity::log('imputation_' . $type, $demande->id);
        });

        return null;
    }

    public function nom(User $user): string
    {
        // La table users n'a pas de nom : celui de la fiche évaluateur, sinon l'e-mail.
        return optional($user->evaluateur)->np ?: $user->email;
    }
}
