<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Participant d'une déclaration de formation : un titulaire (demandeur_id),
 * ou un ressortissant mauritanien non titulaire (nom, prénom, date de naissance, NNI).
 */
class ParticipantDeclaration extends Model
{
    public const EN_ATTENTE = 'en_attente';
    public const VALIDEE = 'validee';
    public const REJETEE = 'rejetee';

    public const COULEURS = [self::EN_ATTENTE => 'warning', self::VALIDEE => 'success', self::REJETEE => 'danger'];

    protected $table = 'participants_declaration';

    protected $fillable = [
        'declaration_formation_id', 'demandeur_id', 'nom', 'prenom', 'date_naissance', 'nni', 'attestation',
        'statut', 'motif_rejet', 'traite_par', 'traite_le', 'formation_id',
    ];

    protected $casts = [
        'date_naissance' => 'date',
        'traite_le' => 'datetime',
    ];

    public function declaration()
    {
        return $this->belongsTo(DeclarationFormation::class, 'declaration_formation_id');
    }

    public function demandeur()
    {
        return $this->belongsTo(Demandeur::class);
    }

    public function formation()
    {
        return $this->belongsTo(Formation::class);
    }

    public function traitePar()
    {
        return $this->belongsTo(User::class, 'traite_par');
    }

    public function estTitulaire(): bool
    {
        return $this->demandeur_id !== null;
    }

    public function estEnAttente(): bool
    {
        return $this->statut === self::EN_ATTENTE;
    }

    public function getNomCompletAttribute(): string
    {
        return $this->estTitulaire()
            ? (string) optional($this->demandeur)->np
            : trim($this->prenom . ' ' . $this->nom);
    }

    public function getCouleurAttribute(): string
    {
        return self::COULEURS[$this->statut] ?? 'secondary';
    }
}
