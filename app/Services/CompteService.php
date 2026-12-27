<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Désactivation et réactivation des comptes, inscrites au journal d'activité.
 */
class CompteService
{
    /**
     * Bloque la connexion du compte et ferme ses accès à l'API. Les sessions déjà
     * ouvertes sont fermées à la requête suivante (middleware RefuserCompteDesactive).
     *
     * @param  User  $user
     * @return void
     */
    public function desactiver(User $user): void
    {
        if ($user->estDesactive()) {
            return;
        }

        DB::transaction(function () use ($user) {
            $user->forceFill(['desactive_le' => now(), 'remember_token' => null])->save();
            $user->tokens()->delete();
            $this->tracer('compte_desactive', $user);
        });
    }

    /**
     * @param  User  $user
     * @return void
     */
    public function reactiver(User $user): void
    {
        if (! $user->estDesactive()) {
            return;
        }

        DB::transaction(function () use ($user) {
            $user->forceFill(['desactive_le' => null])->save();
            $this->tracer('compte_reactive', $user);
        });
    }

    /** L'auteur est le compte connecté ; « type » identifie le compte concerné. */
    private function tracer(string $action, User $user): void
    {
        if (auth()->check()) {
            Activity::log($action, null, mb_substr("compte:{$user->id} {$user->email}", 0, 255));
        }
    }
}
