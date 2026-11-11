<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Demandeur extends Model
{
    use HasFactory;


    protected $fillable = [

        'np',
        'date_naissance',
        'lieu_naissance',
        'adresse',
        'adresse_employeur',
        'signature',
        'photo',
        'user_id',
        'compagnie_id',
        'nationalite',
        'valider_compagnie',
        'dossier',
        'is_instructeur'
    ];
    public function userAccount()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function compagnie()
    {
        return $this->belongsTo(Compagnie::class, 'compagnie_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function examens()
    {
        return $this->hasMany(ExamenMedical::class, 'demandeur_id');
    }


    public function demandes()
    {
        return $this->hasMany(Demande::class);
    }
    public function formations()
    {
        return $this->hasMany(Formation::class, 'demandeur_id');
    }
    /**
     * Un demandeur peut détenir plusieurs licences (une par type, voir la règle
     * d'unicité dans licences()). Cette relation hasOne reste utilisée par de
     * nombreux écrans qui n'affichent qu'« une » licence : ofMany() choisit de
     * façon déterministe celle dont la date d'expiration est la plus tardive
     * (typiquement la licence la plus récente/la plus élevée dans la carrière),
     * plutôt qu'une ligne arbitraire comme le faisait le hasOne simple.
     */
    public function licence()
    {
        return $this->hasOne(Licence::class, 'demandeur_id')->ofMany('date_expiration', 'max');
    }

    /**
     * Toutes les licences détenues par le demandeur (une par type de licence).
     */
    public function licences()
    {
        return $this->hasMany(Licence::class, 'demandeur_id');
    }

    /** Un demandeur ne peut détenir qu'une seule licence par type. */
    public function detientLicenceDeType(string $typeLicence): bool
    {
        return $this->licences()->where('type_licence', $typeLicence)->exists();
    }

    /** Employeurs déclarés dans ses demandes de licence. */
    public function employeursDeclares()
    {
        return $this->hasManyThrough(EmployeurDemandeur::class, Demande::class, 'demandeur_id', 'demande_id');
    }

    /** Employeur : l'opérateur rattaché ; à défaut, l'employeur déclaré dans sa dernière demande. */
    public function getEmployeurAttribute(): ?string
    {
        return optional($this->compagnie)->nom_entreprise
            ?? optional($this->employeursDeclares()->latest('employeur_demandeurs.id')->first())->employeur;
    }

    /** Au moins une licence validée, non bloquée et non expirée. */
    public function detientLicenceValide(): bool
    {
        return $this->licences()->valid()->exists();
    }

    public function designationsExaminateur()
    {
        return $this->hasMany(DesignationExaminateur::class);
    }

    /**
     * Examinateur désigné par l'ANAC à la date donnée (aujourd'hui par défaut),
     * éventuellement pour un type de licence précis. Remplace l'ancienne case is_examinateur.
     */
    public function estExaminateurDesigne($date = null, ?int $typeLicenceId = null): bool
    {
        return $this->designationsExaminateur()->enVigueur($date)->couvrant($typeLicenceId)->exists();
    }

    /** Examinateur ANAC : le rôle « examinateur_anac » ouvre son espace (lecture seule si l'autorisation a expiré). */
    public function estExaminateurAnac(): bool
    {
        return (bool) optional($this->user)->hasRole('examinateur_anac');
    }

    /** Instructeur agréé par l'ANAC : le rôle « instructeur » fait foi (la case is_instructeur n'est plus lue). */
    public function estInstructeur(): bool
    {
        return (bool) optional($this->user)->hasRole('instructeur');
    }

    /** Peut enregistrer des formations depuis son compte : instructeur ou examinateur désigné. */
    public function estFormateur(): bool
    {
        return $this->estInstructeur() || $this->estExaminateurDesigne();
    }
}
