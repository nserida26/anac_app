<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Evaluateur
 *
 * @property $id
 * @property $np
 * @property $user_id
 * @property $created_at
 * @property $updated_at
 *
 * @property User $user
 * @package App
 * @mixin \Illuminate\Database\Eloquent\Builder
 */
class Evaluateur extends Model
{
    
    static $rules = [
		'np' => 'required',
		'user_id' => 'required',
    ];

    protected $perPage = 20;

    /**
     * Attributes that should be mass-assignable.
     *
     * @var array
     */
    protected $fillable = ['np','user_id'];


    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function user()
    {
        return $this->hasOne('App\Models\User', 'id', 'user_id');
    }

    /**
     * Fiche évaluateur d'un compte ayant le rôle « evaluateur ».
     * Les comptes sont créés dans Utilisateurs et la fiche à part (Admin → Évaluateurs) :
     * sans fiche, l'évaluateur ne pouvait ni donner d'avis ni valider. On la crée
     * donc au besoin à partir du compte (le nom reste modifiable par l'administrateur).
     */
    public static function pourCompte(User $user): self
    {
        return static::firstOrCreate(
            ['user_id' => $user->id],
            ['np' => $user->username ?: $user->email]
        );
    }
}
