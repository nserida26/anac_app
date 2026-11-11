<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Sollicitation d'un Examinateur ANAC par un centre de formation (ou un instructeur)
 * pour examiner un stagiaire. Cycle : en_attente → acceptee | refusee | annulee ;
 * acceptee → realisee (rapport déposé, formation créée) | annulee.
 */
class SollicitationExaminateur extends Model
{
    public const EN_ATTENTE = 'en_attente';
    public const ACCEPTEE = 'acceptee';
    public const REFUSEE = 'refusee';
    public const ANNULEE = 'annulee';
    public const REALISEE = 'realisee';

    public const STATUTS = [self::EN_ATTENTE, self::ACCEPTEE, self::REFUSEE, self::ANNULEE, self::REALISEE];

    /** Classes Bootstrap des badges de statut. */
    public const COULEURS = [
        self::EN_ATTENTE => 'warning',
        self::ACCEPTEE => 'info',
        self::REFUSEE => 'danger',
        self::ANNULEE => 'secondary',
        self::REALISEE => 'success',
    ];

    protected $table = 'sollicitations_examinateur';

    protected $fillable = [
        'centre_formation_id', 'designation_examinateur_id', 'demandeur_id', 'type_licence_id', 'type_formation_id',
        'date_examen', 'lieu', 'message', 'statut', 'motif_refus', 'repondu_le', 'formation_id', 'cree_par',
    ];

    protected $casts = [
        'date_examen' => 'date',
        'repondu_le' => 'datetime',
    ];

    public function centreFormation()
    {
        return $this->belongsTo(CentreFormation::class);
    }

    public function designation()
    {
        return $this->belongsTo(DesignationExaminateur::class, 'designation_examinateur_id');
    }

    /** Stagiaire à examiner. */
    public function demandeur()
    {
        return $this->belongsTo(Demandeur::class);
    }

    public function typeLicence()
    {
        return $this->belongsTo(TypeLicence::class);
    }

    public function typeFormation()
    {
        return $this->belongsTo(TypeFormation::class);
    }

    public function formation()
    {
        return $this->belongsTo(Formation::class);
    }

    /** Sollicitations adressées à cet examinateur (toutes ses autorisations). */
    public function scopePourExaminateur($query, Demandeur $examinateur)
    {
        return $query->whereHas('designation', fn ($q) => $q->where('demandeur_id', $examinateur->id));
    }

    public function examinateur(): ?Demandeur
    {
        return optional($this->designation)->demandeur;
    }

    public function estEnAttente(): bool
    {
        return $this->statut === self::EN_ATTENTE;
    }

    public function estAcceptee(): bool
    {
        return $this->statut === self::ACCEPTEE;
    }

    public function estAnnulable(): bool
    {
        return in_array($this->statut, [self::EN_ATTENTE, self::ACCEPTEE], true);
    }

    public function getCouleurAttribute(): string
    {
        return self::COULEURS[$this->statut] ?? 'secondary';
    }
}
