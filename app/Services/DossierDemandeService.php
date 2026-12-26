<?php

namespace App\Services;

use App\Models\Activity;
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
use App\Models\TrainingDemandeur;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Éléments du dossier d'une demande de licence (licences antérieures, qualifications,
 * visites médicales, expériences…) : ajout, modification et suppression, communs au
 * demandeur et au PEL. Les droits sont vérifiés par App\Policies\DemandePolicy.
 *
 * - Les champs reçus sont filtrés : la demande vient du serveur, jamais du formulaire,
 *   et la décision (valider, motif) n'est pas modifiable par ce biais.
 * - Un élément modifié repasse « à vérifier » (valider et motif remis à null).
 * - Chaque action est inscrite dans le journal de la demande.
 */
class DossierDemandeService
{
    /**
     * Rubriques du dossier. Pour chacune : modèle, règles de validation (création et
     * modification), clé de l'élément dans la réponse JSON, clé du message flash et
     * messages (JSON puis flash) par action, repris du formulaire du demandeur.
     */
    public const RUBRIQUES = [
        'licences' => [
            'modele' => LicenceDemandeur::class,
            'regles' => ['date_licence' => 'required|date', 'lieu_delivrance' => 'required', 'autorite_id' => 'required', 'num_licence' => 'required'],
            'cle' => 'licence',
            'flash' => null,
            'messages' => [
                'ajout' => ['trans.licence_added', null],
                'modification' => ['Licence mis a jour avec succès.', null],
                'suppression' => ['Licence supprimée avec succès.', null],
            ],
        ],
        'formations' => [
            'modele' => FormationDemandeur::class,
            'regles' => ['date_formation' => 'required|date', 'lieu' => 'required', 'centre_formation_id' => 'required'],
            'regles_creation' => ['document' => 'required|file|mimes:pdf'],
            'cle' => 'formation',
            'flash' => 'formation_success',
            'messages' => [
                'ajout' => ['Formation créée avec succès.', 'Formation créée avec succès.'],
                'modification' => ['Formation mis a jour avec succès.', 'Formation mise à jour avec succès.'],
                'suppression' => ['Formation supprimé avec succès.', 'Formation supprimée avec succès.'],
            ],
        ],
        'qualifications' => [
            'modele' => QualificationDemandeur::class,
            'regles' => ['qualification_id' => 'required', 'date_examen' => 'required|date', 'lieu' => 'required', 'centre_formation_id' => 'required'],
            'cle' => 'qualification',
            'flash' => 'qualification_success',
            'messages' => [
                'ajout' => ['Qualification créée avec succès.', 'Qualification créée avec succès.'],
                'modification' => ['Qualification mis a jour avec succès.', 'Qualification mise à jour avec succès.'],
                'suppression' => ['Qualification supprimé avec succès.', 'Qualification supprimée avec succès.'],
            ],
        ],
        'aptitudes' => [
            'modele' => MedicalExamination::class,
            'regles' => ['date_examen' => 'required|date', 'validite' => 'required', 'centre_medical_id' => 'required'],
            'cle' => 'aptitude',
            'flash' => 'aptitude_success',
            'messages' => [
                'ajout' => ['Aptitude créée avec succès.', 'Aptitude médicale créée avec succès.'],
                'modification' => ['Aptitude mis a jour avec succès.', 'Aptitude médicale mise à jour avec succès.'],
                'suppression' => ['Aptitude supprimée avec succès.', 'Aptitude médicale supprimée avec succès.'],
            ],
        ],
        'experiences' => [
            'modele' => ExperienceDemandeur::class,
            'regles' => ['nature' => 'required', 'total' => 'required', 'six_mois' => 'required', 'trois_mois' => 'required'],
            'cle' => 'experience',
            'flash' => 'experience_success',
            'messages' => [
                'ajout' => ['Experience créée avec succès.', 'Expérience de vol créée avec succès.'],
                'modification' => ['Experience mis a jour avec succès.', 'Expérience de vol mise à jour avec succès.'],
                'suppression' => ['Experience supprimée avec succès.', 'Expérience de vol supprimée avec succès.'],
            ],
        ],
        'competences' => [
            'modele' => CompetenceDemandeur::class,
            'regles' => ['type' => 'required', 'date' => 'required', 'centre_formation_id' => 'required'],
            'regles_modification' => ['niveau' => 'required'],
            'cle' => 'competence',
            'flash' => 'competence_success',
            'messages' => [
                'ajout' => ['Competence créée avec succès.', 'Compétence créée avec succès.'],
                'modification' => ['Competence mis a jour avec succès.', 'Compétence mise à jour avec succès.'],
                'suppression' => ['Competence supprimée avec succès.', 'Compétence supprimée avec succès.'],
            ],
        ],
        'entrainements' => [
            'modele' => TrainingDemandeur::class,
            'regles' => ['type' => 'required', 'date' => 'required', 'validite' => 'required', 'centre_formation_id' => 'required'],
            'cle' => 'entrainement',
            'flash' => 'entrainement_success',
            'messages' => [
                'ajout' => ['Entrainement créée avec succès.', 'Contrôle périodique créé avec succès.'],
                'modification' => ['Entrainement mis a jour avec succès.', 'Contrôle périodique mis à jour avec succès.'],
                'suppression' => ['Entrainement supprimée avec succès.', 'Contrôle périodique supprimé avec succès.'],
            ],
        ],
        'documents' => [
            'modele' => Document::class,
            'regles' => [],
            'cle' => 'document',
            'flash' => null,
            'messages' => [
                'ajout' => ['Document ajouté avec succès', null],
                'modification' => ['Document mis à jour avec succès', null],
                'suppression' => ['Document supprimé avec succès', null],
            ],
        ],
        'interruptions' => [
            'modele' => InterruptionDemandeur::class,
            'regles' => ['date_debut' => 'required|date', 'date_fin' => 'required|date', 'raison' => 'required'],
            'cle' => 'interruption',
            'flash' => 'interruption_success',
            'messages' => [
                'ajout' => ['Interruption créée avec succès.', 'Interruption créée avec succès.'],
                'modification' => ['Interruption mis a jour avec succès.', 'Interruption mise à jour avec succès.'],
                'suppression' => ['Interruption supprimée avec succès.', 'Interruption supprimée avec succès.'],
            ],
        ],
        'maintenances' => [
            'modele' => ExperienceMaintenanceDemandeur::class,
            'regles' => ['date_debut' => 'required', 'date_fin' => 'required|date', 'description_maintenance' => 'required'],
            'cle' => 'maintenance',
            'flash' => 'maintenance_success',
            'messages' => [
                'ajout' => ['Experience Maintenance créée avec succès.', 'Expérience de maintenance créée avec succès.'],
                'modification' => ['Experience Maintenance mis a jour avec succès.', 'Expérience de maintenance mise à jour avec succès.'],
                'suppression' => ['Experience Maintenance supprimée avec succès.', 'Expérience de maintenance supprimée avec succès.'],
            ],
        ],
        'employeurs' => [
            'modele' => EmployeurDemandeur::class,
            'regles' => ['periode_du' => 'required|date', 'periode_au' => 'required|date', 'fonction' => 'required', 'employeur' => 'required'],
            'cle' => 'employeur',
            'flash' => 'employeur_success',
            'messages' => [
                'ajout' => ['Employeur créée avec succès.', 'Employeur créé avec succès.'],
                'modification' => ['Employeur mis a jour avec succès.', 'Employeur mis à jour avec succès.'],
                'suppression' => ['Employeur supprimée avec succès.', 'Employeur supprimé avec succès.'],
            ],
        ],
    ];

    /** Justificatif des rubriques, sauf règle plus stricte de la rubrique (regles_creation). */
    private const REGLES_JUSTIFICATIF = ['document' => 'nullable|file|mimes:pdf'];

    /** Champs jamais repris du formulaire : fixés par le serveur ou réservés à la décision. */
    private const CHAMPS_PROTEGES = ['demande_id', 'document', 'url', 'valider', 'motif', 'valider_evaluateur'];

    /**
     * Configuration d'une rubrique.
     *
     * @param  string  $rubrique  Clé de RUBRIQUES.
     * @return array
     */
    public function rubrique(string $rubrique): array
    {
        abort_unless(isset(self::RUBRIQUES[$rubrique]), 404);

        return self::RUBRIQUES[$rubrique];
    }

    /**
     * Élément d'une rubrique, par son identifiant.
     *
     * @param  string  $rubrique
     * @param  int|string  $id
     * @return Model
     */
    public function trouver(string $rubrique, $id): Model
    {
        return $this->rubrique($rubrique)['modele']::findOrFail($id);
    }

    /**
     * Règles de validation du formulaire de la rubrique.
     *
     * @param  string  $rubrique
     * @param  bool  $creation  Ajout (true) ou modification (false).
     * @return array
     */
    public function regles(string $rubrique, bool $creation): array
    {
        if ($rubrique === 'documents') {
            return $creation
                ? [
                    'type_document_id' => 'required|array',
                    'type_document_id.*' => 'required|exists:type_documents,id',
                    'pieces' => 'required|array',
                    // Un champ fichier laissé vide arrive en null : seules les pièces envoyées sont validées.
                    'pieces.*' => 'nullable|file|mimes:pdf',
                ]
                : ['piece' => 'required|mimes:pdf'];
        }

        $config = $this->rubrique($rubrique);

        return $config['regles']
            + ($creation ? ($config['regles_creation'] ?? []) : ($config['regles_modification'] ?? []))
            + self::REGLES_JUSTIFICATIF;
    }

    /**
     * Ajoute un élément à la demande. Pour les documents, une ligne par pièce envoyée.
     *
     * @param  string  $rubrique
     * @param  Demande  $demande
     * @param  Request  $request  Données déjà validées par regles().
     * @return Model|Model[]
     * @throws ValidationException  Aucun document reçu.
     */
    public function creer(string $rubrique, Demande $demande, Request $request)
    {
        if ($rubrique === 'documents') {
            return $this->creerDocuments($demande, $request);
        }

        $modele = $this->rubrique($rubrique)['modele'];
        $element = new $modele($this->champs($modele, $request));
        $element->demande_id = $demande->id;
        $element->document = $this->fichier($request->file('document'));
        // « À vérifier », même si la base valide d'office (experience_demandeurs : 1 par défaut).
        $element->valider = null;
        $element->save();

        $this->journaliser('dossier_ajouter', $rubrique, $element, $this->champsSaisis($element));

        return $element;
    }

    /**
     * Modifie un élément ; le justificatif existant est gardé si aucun nouveau n'est envoyé.
     * L'élément repasse « à vérifier » : sa décision précédente ne couvre plus son contenu.
     *
     * @param  string  $rubrique
     * @param  Model  $element
     * @param  Request  $request  Données déjà validées par regles().
     * @return Model
     */
    public function modifier(string $rubrique, Model $element, Request $request): Model
    {
        if ($rubrique === 'documents') {
            $element->url = $this->fichier($request->file('piece'));
        } else {
            $element->fill($this->champs(get_class($element), $request));
            if ($request->hasFile('document')) {
                $element->document = $this->fichier($request->file('document'));
            }
        }
        $element->forceFill(['valider' => null, 'motif' => null]);

        // Seuls les champs réellement modifiés, avec leur ancienne et leur nouvelle valeur.
        $changements = [];
        foreach (array_keys($element->getDirty()) as $champ) {
            $changements[$champ] = [$element->getOriginal($champ), $element->getAttribute($champ)];
        }
        $element->save();

        $this->journaliser('dossier_modifier', $rubrique, $element, $changements);

        return $element->fresh();
    }

    /**
     * Supprime un élément du dossier (le fichier reste sur le disque, comme auparavant).
     *
     * @param  string  $rubrique
     * @param  Model  $element
     * @return void
     */
    public function supprimer(string $rubrique, Model $element): void
    {
        $element->delete();

        $this->journaliser('dossier_supprimer', $rubrique, $element, []);
    }

    /**
     * Message de la réponse JSON (index 0) ou du message flash (index 1) pour une action ;
     * une clé « trans.* » est traduite.
     *
     * @param  string  $rubrique
     * @param  string  $action  ajout, modification ou suppression.
     * @param  int  $index
     * @return string|null
     */
    public function message(string $rubrique, string $action, int $index = 0): ?string
    {
        $message = $this->rubrique($rubrique)['messages'][$action][$index];

        return $message && Str::startsWith($message, 'trans.') ? __($message) : $message;
    }

    /** Champs modifiables du formulaire : ceux du modèle, hors champs protégés. */
    private function champs(string $modele, Request $request): array
    {
        $autorises = array_diff((new $modele)->getFillable(), self::CHAMPS_PROTEGES);

        return $request->only($autorises);
    }

    /** Enregistre un justificatif sous un nom aléatoire : le dossier est servi publiquement. */
    private function fichier(?UploadedFile $fichier): ?string
    {
        return $fichier ? $fichier->store('documents', 'public') : null;
    }

    /**
     * Une ligne par pièce réellement envoyée ; les deux tableaux sont indexés par
     * le numéro de la pièce, l'association type / fichier reste juste.
     *
     * @return Document[]
     * @throws ValidationException
     */
    private function creerDocuments(Demande $demande, Request $request): array
    {
        $documents = [];

        foreach ($request->file('pieces') ?: [] as $index => $fichier) {
            if (!$fichier instanceof UploadedFile) {
                continue;
            }

            $typeDocumentId = $request->input('type_document_id.' . $index);

            $document = new Document([
                'type_document_id' => $typeDocumentId,
                'url' => $this->fichier($fichier),
            ]);
            $document->demande_id = $demande->id;
            $document->save();

            $this->journaliser('dossier_ajouter', 'documents', $document, $this->champsSaisis($document));
            $documents[] = $document;
        }

        if (empty($documents)) {
            throw ValidationException::withMessages(['pieces' => ['Aucun fichier PDF reçu.']]);
        }

        return $documents;
    }

    /** Champs saisis d'un nouvel élément (sans identifiant ni horodatage). */
    private function champsSaisis(Model $element): array
    {
        return array_diff_key($element->getAttributes(), array_flip(['id', 'demande_id', 'created_at', 'updated_at']));
    }

    /**
     * Historique de la demande (Activity) et trace dans le journal applicatif, limitée
     * aux changements : champs saisis (ajout), [ancienne, nouvelle] valeur par champ
     * modifié (modification), rien de plus que l'identifiant (suppression).
     */
    private function journaliser(string $action, string $rubrique, Model $element, array $changements): void
    {
        Activity::log($action, (int) $element->demande_id, $rubrique);

        Log::info('Dossier de demande de licence modifié', [
            'action' => $action,
            'rubrique' => $rubrique,
            'demande_id' => $element->demande_id,
            'element_id' => $element->id,
            'changements' => $changements,
            'user_id' => Auth::id(),
        ]);
    }
}
