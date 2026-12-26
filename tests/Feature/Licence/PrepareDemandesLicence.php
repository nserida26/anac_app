<?php

namespace Tests\Feature\Licence;

use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\TypeLicence;
use App\Models\User;
use App\Services\LicenseApplicationNotificationService;
use Mockery;

/** Comptes et demandes de licence des tests d'accès ; aucune notification n'est réellement envoyée. */
trait PrepareDemandesLicence
{
    private function sansNotification(): void
    {
        $this->app->instance(
            LicenseApplicationNotificationService::class,
            Mockery::mock(LicenseApplicationNotificationService::class)->shouldIgnoreMissing()
        );
    }

    private function compte(string $role): User
    {
        $user = User::forceCreate([
            'email' => $role . '.' . uniqid() . '@example.invalid', 'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function demande(array $etat = [], int $typeDemande = 2): Demande
    {
        $demandeur = Demandeur::forceCreate([
            'np' => 'Titulaire ' . uniqid(), 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte('user')->id,
        ]);
        $demande = Demande::forceCreate([
            'demandeur_id' => $demandeur->id, 'code' => 'T-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => $typeDemande,
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'En attente',
        ]);
        EtatDemande::forceCreate(['demande_id' => $demande->id] + $etat);

        return $demande->fresh();
    }

    /** Change de compte sans hériter de la session précédente. */
    private function connecter(User $user): self
    {
        return $this->flushSession()->actingAs($user);
    }
}
