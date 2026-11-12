<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Déclaration de formation d'un centre (ou d'un instructeur), transmise au PEL.
 * Elle est « traitée » quand chaque participant a reçu une décision.
 */
class DeclarationFormation extends Model
{
    public const SOUMISE = 'soumise';
    public const TRAITEE = 'traitee';

    protected $table = 'declarations_formation';

    protected $fillable = [
        'centre_formation_id', 'type_formation_id', 'type_licence_id', 'intitule', 'date_formation', 'lieu',
        'instructeur_id', 'examinateur_id', 'dispositif_formation_id', 'document', 'rapport', 'statut', 'cree_par',
    ];

    protected $casts = ['date_formation' => 'date'];

    public function centreFormation()
    {
        return $this->belongsTo(CentreFormation::class);
    }

    public function participants()
    {
        return $this->hasMany(ParticipantDeclaration::class);
    }

    public function typeFormation()
    {
        return $this->belongsTo(TypeFormation::class);
    }

    public function typeLicence()
    {
        return $this->belongsTo(TypeLicence::class);
    }

    public function instructeur()
    {
        return $this->belongsTo(Instructeur::class);
    }

    public function examinateur()
    {
        return $this->belongsTo(ExaminateurCentre::class, 'examinateur_id');
    }

    public function dispositifFormation()
    {
        return $this->belongsTo(DispositifFormation::class);
    }

    public function estTraitee(): bool
    {
        return $this->statut === self::TRAITEE;
    }
}
