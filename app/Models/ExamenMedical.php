<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Rapport médical d'une visite (rapport + attestation), envoyé par un
 * examinateur médical individuel ou par un centre d'expertise médicale pour
 * l'un de ses examinateurs. Circuit : examinateur (transmission) → évaluateur
 * (avis) → SMA (validation). Visible seulement par ces acteurs
 * (voir App\Policies\ExamenMedicalPolicy) ; fichiers sur le disque « prive ».
 */
class ExamenMedical extends Model
{
    use HasFactory;

    public const DISQUE = 'prive';

    /** Documents téléchargeables, par nom de colonne. */
    public const DOCUMENTS = ['rapport', 'attestation', 'rapport_evaluateur'];

    /**
     * Documents confidentiels (données de santé) : réservés à l'évaluateur médical
     * de l'ANAC et à l'auteur du rapport ; la SMA ne consulte que l'attestation.
     */
    public const DOCUMENTS_CONFIDENTIELS = ['rapport', 'rapport_evaluateur'];

    public const AVIS = ['valide', 'reserve', 'suggestion'];

    protected $table = 'examens_medicaux';

    protected $fillable = [
        'demandeur_id', 'evaluateur_id', 'examinateur_id', 'centre_medical_id', 'soumis_par',
        'date_examen', 'aptitude', 'rapport', 'rapport_evaluateur', 'attestation',
        'valider_examinateur', 'valider_evaluateur', 'valider_sma',
        'validite', 'validite_evaluateur', 'avis_evaluateur', 'observations_evaluateur',
    ];

    protected $casts = [
        'valider_examinateur' => 'boolean',
        'valider_evaluateur' => 'boolean',
        'valider_sma' => 'boolean',
    ];

    /**
     * Le document porte-t-il la mention « Document confidentiel » ?
     *
     * @param  string  $document  Nom de colonne (voir DOCUMENTS).
     * @return bool
     */
    public static function estConfidentiel(string $document): bool
    {
        return in_array($document, self::DOCUMENTS_CONFIDENTIELS, true);
    }

    public function demandeur()
    {
        return $this->belongsTo(Demandeur::class, 'demandeur_id');
    }

    public function examinateur()
    {
        return $this->belongsTo(Examinateur::class, 'examinateur_id');
    }

    public function evaluateur()
    {
        return $this->belongsTo(Evaluateur::class, 'evaluateur_id');
    }

    /** Centre d'expertise médicale ayant envoyé le rapport (vide si examinateur individuel). */
    public function centreMedical()
    {
        return $this->belongsTo(CentreMedical::class, 'centre_medical_id');
    }

    public function soumisPar()
    {
        return $this->belongsTo(User::class, 'soumis_par');
    }

    /** Transmis à l'ANAC : plus modifiable par son auteur. */
    public function estTransmis(): bool
    {
        return (bool) $this->valider_examinateur;
    }

    public function scopeTransmis($query)
    {
        return $query->where('valider_examinateur', true);
    }

    /**
     * Rapports visibles dans le compte d'un examinateur : les siens et ceux que son
     * centre d'expertise a saisis en son nom (ces derniers en lecture seule).
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  Examinateur  $examinateur  Fiche de l'examinateur connecté.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisiblesPourExaminateur($query, Examinateur $examinateur)
    {
        return $query->where('examinateur_id', $examinateur->id);
    }

    /**
     * Rapports visibles dans le compte d'un centre d'expertise : ceux qu'il a saisis,
     * et ceux saisis par un examinateur actuellement rattaché au centre (lecture seule).
     * La visibilité suit le rattachement : un examinateur détaché emporte ses rapports.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  CentreMedical  $centre  Centre du compte connecté.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisiblesPourCentre($query, CentreMedical $centre)
    {
        return $query->where(function ($q) use ($centre) {
            $q->where('centre_medical_id', $centre->id)
                ->orWhere(function ($q) use ($centre) {
                    $q->whereNull('centre_medical_id')
                        ->whereHas('examinateur', fn ($e) => $e->where('centre_medical_id', $centre->id));
                });
        });
    }

    public function scopeDuCentre($query, CentreMedical $centre)
    {
        return $query->where('centre_medical_id', $centre->id);
    }
}
