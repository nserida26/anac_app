<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contrôle avant suppression : plusieurs clés étrangères sont en cascade, supprimer un
 * enregistrement utilisé effacerait donc des dossiers (demandes, examens médicaux…).
 */
class DonneesLieesService
{
    /** Table supprimée => tables et colonnes qui en dépendent. */
    public const DEPENDANCES = [
        'users' => [
            'activities' => ['user_id'],
            'cachets' => ['user_id'],
            'centre_formations' => ['user_id'],
            'centre_medicals' => ['user_id'],
            'compagnie_login_requests' => ['compagnie_user_id', 'target_user_id'],
            'compagnies' => ['user_id'],
            'declarations_formation' => ['cree_par'],
            'demande_approbations' => ['user_id'],
            'demande_autorisations' => ['user_id'],
            'demandes' => ['evaluateur_id'],
            'demandeurs' => ['user_id'],
            'designations_examinateur' => ['designe_par', 'retiree_par'],
            'etat_demande_approbations' => ['user_id'],
            'etat_demande_autorisations' => ['user_id'],
            'etat_demandes' => ['user_id'],
            'evaluateurs' => ['user_id'],
            'examens_medicaux' => ['soumis_par'],
            'examinateurs' => ['user_id', 'valide_par'],
            'examinateurs_centre' => ['valide_par'],
            'immatriculation_blacklists' => ['created_by'],
            'imputations_demande' => ['auteur_id', 'destinataire_id'],
            'paiement_autorisations' => ['user_id'],
            'participants_declaration' => ['traite_par'],
            'rattachements_examinateur_anac' => ['rattache_par', 'retire_par'],
            'signatures' => ['user_id'],
            'sollicitations_examinateur' => ['cree_par'],
        ],
        'type_demandes' => [
            'checklists' => ['type_demande_id'],
            'demandes' => ['type_demande_id'],
            'type_documents' => ['type_demande_id'],
        ],
        'evaluateurs' => [
            'examens_medicaux' => ['evaluateur_id'],
        ],
        'examinateurs' => [
            'examens_medicaux' => ['examinateur_id'],
        ],
        'autorites' => [
            'licence_demandeurs' => ['autorite_id'],
            'pays' => ['autorite_id'],
        ],
        'centre_formations' => [
            'centre_licences' => ['centre_formation_id'],
            'centre_simulateur' => ['centre_formation_id'],
            'competence_demandeurs' => ['centre_formation_id'],
            'declarations_formation' => ['centre_formation_id'],
            'dispositifs_formation' => ['centre_formation_id'],
            'examinateurs_centre' => ['centre_formation_id'],
            'formation_demandeurs' => ['centre_formation_id'],
            'formations' => ['centre_formation_id'],
            'instructeurs' => ['centre_formation_id'],
            'qualification_demandeurs' => ['centre_formation_id'],
            'rattachements_examinateur_anac' => ['centre_formation_id'],
            'sollicitations_examinateur' => ['centre_formation_id'],
            'training_demandeurs' => ['centre_formation_id'],
        ],
        'checklists' => [
            'checklist_demande' => ['checklist_id'],
        ],
        'qualifications' => [
            'qualification_demandeurs' => ['qualification_id'],
            'type_licence_qualification' => ['qualification_id'],
        ],
        'simulateurs' => [
            'centre_simulateur' => ['simulateur_id'],
            'dispositifs_formation' => ['simulateur_id'],
            'training_demandeurs' => ['simulateur_id'],
        ],
        'type_avions' => [
            'avions' => ['type_avion_id'],
            'qualification_demandeurs' => ['type_avion_id'],
            'simulateurs' => ['type_avion_id'],
            'tarifs' => ['type_avion_id'],
        ],
        'type_document_autorisations' => [
            'document_autorisations' => ['type_document_id'],
        ],
        'type_documents' => [
            'documents' => ['type_document_id'],
        ],
        'compagnies' => [
            'approbations' => ['compagnie_id'],
            'avions' => ['compagnie_aerienne_id'],
            'demande_approbations' => ['compagnie_id'],
            'demande_autorisations' => ['compagnie_id'],
            'demandeurs' => ['compagnie_id'],
            'receiving_parties' => ['compagnie_id'],
            'validation_licences' => ['compagnie_id'],
        ],
    ];

    /**
     * Indique si des données dépendent de l'enregistrement : il ne doit alors pas être supprimé.
     *
     * @param  Model  $enregistrement
     * @return bool
     *
     * @throws \InvalidArgumentException  Table sans dépendances déclarées
     */
    public function existent(Model $enregistrement): bool
    {
        $dependances = self::DEPENDANCES[$enregistrement->getTable()] ?? null;
        if ($dependances === null) {
            throw new \InvalidArgumentException("Dépendances non déclarées : {$enregistrement->getTable()}");
        }

        foreach ($dependances as $table => $colonnes) {
            foreach ($colonnes as $colonne) {
                if (Schema::hasColumn($table, $colonne)
                    && DB::table($table)->where($colonne, $enregistrement->getKey())->exists()) {
                    return true;
                }
            }
        }

        return false;
    }
}
