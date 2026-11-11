<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Autorisation d'Examinateur ANAC : délivrée par l'ANAC à un détenteur de licence
 * déjà instructeur, pour des types de licence et une période donnés
 * (date_debut = délivrance, date_fin = expiration), avec son numéro et son document.
 */
class DesignationExaminateur extends Model
{
    /** Le document d'autorisation est confidentiel (ANAC + examinateur). */
    public const DISQUE_DOCUMENT = 'prive';

    protected $table = 'designations_examinateur';

    protected $fillable = ['demandeur_id', 'numero', 'document', 'date_debut', 'date_fin', 'designe_par', 'retiree_le', 'retiree_par'];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
        'retiree_le' => 'datetime',
    ];

    public function demandeur()
    {
        return $this->belongsTo(Demandeur::class);
    }

    public function typesLicence()
    {
        return $this->belongsToMany(TypeLicence::class, 'designation_examinateur_type_licence', 'designation_examinateur_id', 'type_licence_id');
    }

    public function designePar()
    {
        return $this->belongsTo(User::class, 'designe_par');
    }

    public function sollicitations()
    {
        return $this->hasMany(SollicitationExaminateur::class);
    }

    /** Non retirée par l'ANAC (en vigueur ou non). */
    public function scopeActives($query)
    {
        return $query->whereNull('retiree_le');
    }

    /** Non retirée et couvrant la date donnée (aujourd'hui par défaut). */
    public function scopeEnVigueur($query, $date = null)
    {
        $date = ($date ? Carbon::parse($date) : now())->toDateString();

        return $query->actives()
            ->whereDate('date_debut', '<=', $date)
            ->whereDate('date_fin', '>=', $date);
    }

    /** Autorisant le type de licence donné (aucun filtre si null). */
    public function scopeCouvrant($query, ?int $typeLicenceId)
    {
        return $query->when($typeLicenceId, fn ($q) => $q->whereHas('typesLicence', fn ($t) => $t->where('type_licences.id', $typeLicenceId)));
    }

    public function estEnVigueur(): bool
    {
        return !$this->retiree_le && $this->date_debut->lte(today()) && $this->date_fin->gte(today());
    }

    /** Statut affiché : retiree, en_vigueur, a_venir ou expiree. */
    public function getStatutAttribute(): string
    {
        if ($this->retiree_le) {
            return 'retiree';
        }
        if ($this->date_debut->gt(today())) {
            return 'a_venir';
        }

        return $this->date_fin->lt(today()) ? 'expiree' : 'en_vigueur';
    }

    public function couvre(int $typeLicenceId): bool
    {
        return $this->typesLicence->contains('id', $typeLicenceId);
    }
}
