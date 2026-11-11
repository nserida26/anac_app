<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Imputation d'une demande : qui (auteur, rôle), quoi (type), à qui (destinataire), quand.
 */
class ImputationDemande extends Model
{
    /** Vers un évaluateur médical de l'ANAC. */
    public const VERS_EVALUATEUR = 'evaluateur';
    /** Vers la section de médecine aéronautique (PEL uniquement). */
    public const VERS_SMA = 'sma';
    /** Gardée par le PEL, qui la traite lui-même (PEL uniquement). */
    public const TRAITEE_PAR_PEL = 'pel';

    public const ROLE_PEL = 'pel';
    public const ROLE_SMA = 'sma';

    protected $table = 'imputations_demande';

    protected $fillable = ['demande_id', 'auteur_id', 'role_auteur', 'type', 'destinataire_id', 'commentaire', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function demande()
    {
        return $this->belongsTo(Demande::class);
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function destinataire()
    {
        return $this->belongsTo(User::class, 'destinataire_id');
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    /**
     * Qui valide l'étape médicale : la SMA, ou le PEL s'il a gardé la demande
     * ou l'a imputée lui-même à un évaluateur (la validation revient à l'imputeur).
     */
    public function valideur(): string
    {
        if ($this->type === self::VERS_SMA) {
            return self::ROLE_SMA;
        }

        return $this->type === self::TRAITEE_PAR_PEL ? self::ROLE_PEL : $this->role_auteur;
    }
}
