<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Demande;
use App\Models\Evaluateur;
use App\Models\ImputationDemande;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Imputation des demandes à l'étape médicale, avec historique (qui, quoi, à qui, quand).
 *  - la SMA impute à un évaluateur médical de l'ANAC ;
 *  - pour une visite médicale (type 5), le PEL impute à un évaluateur ou à la SMA.
 * Une même destination n'est annotée qu'une fois, mais un acteur peut réannoter
 * vers une autre destination encore libre. Une réimputation désactive la
 * précédente sans l'effacer. Pas de notification WhatsApp.
 */
class ImputationDemandeService
{
    public const ROLE_EVALUATEUR = 'evaluateur';

    /** Évaluateurs médicaux imputables : les comptes ayant le rôle (avec ou sans fiche). */
    public function evaluateurs(): Collection
    {
        return User::role(self::ROLE_EVALUATEUR)->actifs()->with('evaluateur')->get()
            ->sortBy(fn (User $u) => $this->nom($u))->values();
    }

    /**
     * Choix d'imputation offerts à ce compte pour cette demande, dans son état actuel (vide = aucun).
     *  - PEL : visite médicale annotée par la DSV ;
     *  - SMA : visite médicale transmise par le PEL et dont la SMA a la charge (pas gardée ni imputée par le PEL).
     * Les autres types de demande gardent la validation médicale habituelle, sans imputation.
     *
     * @param  User  $auteur  Compte connecté (PEL ou SMA).
     * @param  Demande  $demande  Demande concernée, avec son état.
     * @return string[] Types d'imputation permis (constantes ImputationDemande).
     */
    public function choixPour(User $auteur, Demande $demande): array
    {
        $etat = $demande->etatDemande;
        if (!$etat || $this->estValidee($demande)) {
            return [];
        }

        $dejaAnnotees = $this->destinationsAnnotees($demande);

        if ($auteur->estPel() && $demande->estVisiteMedicale() && $etat->dsv_annoter) {
            // Les destinations déjà annotées sont retirées : le bouton reste tant qu'il en reste une.
            return array_values(array_diff(
                [ImputationDemande::VERS_EVALUATEUR, ImputationDemande::VERS_SMA],
                $dejaAnnotees
            ));
        }

        if ($auteur->hasRole('sma') && $demande->estVisiteMedicale() && $etat->pel_annoter
            && $demande->valideurMedical() === ImputationDemande::ROLE_SMA) {
            return array_values(array_diff([ImputationDemande::VERS_EVALUATEUR], $dejaAnnotees));
        }

        return [];
    }

    /**
     * Visites médicales du circuit SMA : celles que le PEL a annotées à la section
     * (imputation active de type « sma ») et celles de l'ancien circuit, où seule
     * `etat_demande.pel_annoter` garde la trace du passage au PEL.
     *
     * La requête sert la liste « Visites annotées » de l'espace SMA ; elle reste un
     * `Builder` pour que recherche, statut et période s'appliquent en base.
     *
     * @return Builder
     */
    public function visitesAnnoteesSma(): Builder
    {
        return Demande::query()
            ->where('type_demande_id', Demande::TYPE_VISITE_MEDICALE)
            ->whereHas('etatDemande', fn (Builder $etat) => $etat->where('pel_annoter', true))
            ->where(function (Builder $query) {
                $query->whereHas('imputations', fn (Builder $imputation) => $imputation
                    ->where('active', true)
                    ->where('type', ImputationDemande::VERS_SMA))
                    ->orWhereDoesntHave('imputations', fn (Builder $imputation) => $imputation->where('active', true));
            });
    }

    /**
     * Types de destination déjà annotés pour cette demande, historique compris :
     * une destination déjà utilisée ne reçoit pas une seconde annotation.
     *
     * @param  Demande  $demande  Demande examinée.
     * @return array<int, string>  Types d'imputation déjà attribués.
     */
    public function destinationsAnnotees(Demande $demande): array
    {
        return $demande->imputations()->pluck('type')->unique()->values()->all();
    }

    /**
     * Libellé lisible du destinataire d'une annotation : la SMA, le nom de
     * l'évaluateur saisi, ou le type d'imputation à défaut de destinataire.
     *
     * @param  ImputationDemande  $imputation  Annotation en cours.
     * @return string
     */
    public function libelleDestinataire(ImputationDemande $imputation): string
    {
        if ($imputation->type === ImputationDemande::VERS_SMA) {
            return __('trans.imputation_type_sma');
        }

        return $imputation->destinataire
            ? $this->nom($imputation->destinataire)
            : __('trans.imputation_type_' . $imputation->type);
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
        if (in_array($type, $this->destinationsAnnotees($demande), true)) {
            return __('trans.imputation_deja_annottee');
        }
        if (!in_array($type, $this->choixPour($auteur, $demande), true)) {
            return __('trans.imputation_non_autorisee');
        }

        $destinataire = null;
        if ($type === ImputationDemande::VERS_EVALUATEUR) {
            $destinataire = User::role(self::ROLE_EVALUATEUR)->actifs()->find($destinataireId);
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
