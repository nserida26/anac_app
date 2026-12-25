<?php

namespace Tests\Feature\Auth;

use App\Models\User;

/**
 * Création des comptes utilisés par les tests d'authentification.
 */
trait CreeComptes
{
    private function compte(string $role = 'user', bool $verifie = true): User
    {
        $user = User::forceCreate([
            'email' => $role . '.' . uniqid() . '@example.invalid',
            'password' => bcrypt('secret-123'),
            'user_type' => 'autorisation',
            'email_verified_at' => $verifie ? now() : null,
        ]);
        $user->assignRole($role);

        return $user;
    }
}
