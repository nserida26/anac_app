<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Examinateur ANAC « déclaré » (rattaché) par un centre de formation.
 *
 * Le lien porte sur la personne : il est actif tant qu'elle détient une autorisation
 * en vigueur, et le redevient seul avec une nouvelle autorisation. Le retrait par le
 * centre est historisé (retire_le), la ligne n'est jamais supprimée.
 *
 * @property int $id
 * @property int $centre_formation_id
 * @property int $demandeur_id
 * @property \Illuminate\Support\Carbon|null $retire_le
 * @property-read bool $autorisation_en_vigueur
 */
class RattachementExaminateurAnac extends Model
{
    protected $table = 'rattachements_examinateur_anac';

    protected $fillable = ['centre_formation_id', 'demandeur_id', 'rattache_par', 'retire_le', 'retire_par'];

    protected $casts = ['retire_le' => 'datetime'];

    public function centreFormation(): BelongsTo
    {
        return $this->belongsTo(CentreFormation::class);
    }

    public function examinateur(): BelongsTo
    {
        return $this->belongsTo(Demandeur::class, 'demandeur_id');
    }

    /**
     * Rattachements non retirés par le centre.
     *
     * @param  Builder $query
     * @return Builder
     */
    public function scopeActifs(Builder $query): Builder
    {
        return $query->whereNull('retire_le');
    }

    /**
     * Vrai si l'examinateur détient aujourd'hui une autorisation en vigueur.
     * Utilise la relation designationsExaminateur si elle est déjà chargée.
     *
     * @return bool
     */
    public function getAutorisationEnVigueurAttribute(): bool
    {
        $examinateur = $this->examinateur;
        if (!$examinateur) {
            return false;
        }

        return $examinateur->relationLoaded('designationsExaminateur')
            ? $examinateur->designationsExaminateur->contains->estEnVigueur()
            : $examinateur->estExaminateurDesigne();
    }
}
