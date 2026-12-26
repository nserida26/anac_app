<?php

namespace App\Services;

use App\Models\Autorite;
use App\Models\CentreFormation;
use App\Models\CentreMedical;
use App\Models\CompetenceDemandeur;
use App\Models\Demande;
use App\Models\Document;
use App\Models\EmployeurDemandeur;
use App\Models\ExperienceDemandeur;
use App\Models\ExperienceMaintenanceDemandeur;
use App\Models\FormationDemandeur;
use App\Models\InterruptionDemandeur;
use App\Models\LicenceDemandeur;
use App\Models\MedicalExamination;
use App\Models\QualificationDemandeur;
use App\Models\Simulateur;
use App\Models\TrainingDemandeur;
use App\Models\TypeAvion;
use App\Models\TypeDocument;

/**
 * Données du formulaire du dossier d'une demande de licence (user.licences.edit),
 * communes à l'espace du demandeur et au mode PEL de l'administration.
 */
class FormulaireDemandeService
{
    /**
     * Éléments du dossier et listes de référence du formulaire.
     *
     * @param  Demande  $demande
     * @return array<string, mixed>  Variables de la vue, par nom.
     */
    public function donnees(Demande $demande): array
    {
        $id = $demande->id;

        return [
            'demande' => $demande,
            'id' => $id,
            'qualifications' => $demande->typeLicence->qualifications,
            'centre_formations' => CentreFormation::all(),
            'simulateurs' => Simulateur::all(),
            'centre_medicals' => CentreMedical::all(),
            'autorites' => Autorite::all(),
            'type_avions' => TypeAvion::all(),
            'type_documents' => TypeDocument::where('type_licence_id', $demande->typeLicence->id)
                ->where('type_demande_id', $demande->typeDemande->id)
                ->select('id', 'nom_fr', 'nom_en')
                ->get(),

            'licence_demandeurs' => LicenceDemandeur::where('demande_id', $id)->get(),
            'formation_demandeurs' => FormationDemandeur::join('centre_formations', 'centre_formations.id', 'formation_demandeurs.centre_formation_id')
                ->where('formation_demandeurs.demande_id', $id)
                ->select('centre_formations.libelle as centre_formation', 'formation_demandeurs.*')
                ->get(),
            'qualification_demandeurs' => QualificationDemandeur::join('qualifications', 'qualifications.id', 'qualification_demandeurs.qualification_id')
                ->join('centre_formations', 'centre_formations.id', 'qualification_demandeurs.centre_formation_id')
                ->where('qualification_demandeurs.demande_id', $id)
                ->select('centre_formations.libelle as centre_formation', 'qualifications.libelle as qualification', 'qualification_demandeurs.*')
                ->get(),
            'medical_examinations' => MedicalExamination::join('centre_medicals', 'centre_medicals.id', 'medical_examinations.centre_medical_id')
                ->where('medical_examinations.demande_id', $id)
                ->select('centre_medicals.libelle as centre_medical', 'medical_examinations.*')
                ->get(),
            'experience_demandeurs' => ExperienceDemandeur::where('demande_id', $id)->get(),
            'competence_demandeurs' => CompetenceDemandeur::join('centre_formations', 'centre_formations.id', 'competence_demandeurs.centre_formation_id')
                ->where('competence_demandeurs.demande_id', $id)
                ->select('centre_formations.libelle as centre_formation', 'competence_demandeurs.*')
                ->get(),
            'entrainement_demandeurs' => TrainingDemandeur::join('centre_formations', 'centre_formations.id', 'training_demandeurs.centre_formation_id')
                ->where('training_demandeurs.demande_id', $id)
                ->select('centre_formations.libelle as centre_formation', 'training_demandeurs.*')
                ->get(),
            'interruption_demandeurs' => InterruptionDemandeur::where('demande_id', $id)->get(),
            'experience_maintenance_demandeurs' => ExperienceMaintenanceDemandeur::where('demande_id', $id)->get(),
            'employeur_demandeurs' => EmployeurDemandeur::where('demande_id', $id)->get(),
            'documents' => Document::join('type_documents', 'type_documents.id', 'documents.type_document_id')
                ->where('documents.demande_id', $id)
                ->select('type_documents.*', 'documents.*')
                ->get(),
        ];
    }
}
