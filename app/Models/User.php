<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'username',
        'whatsapp',
        'email',
        'photo',
        'status',
        'user_type',
        'password',
        'notify_whatsapp',
        'notify_email',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'desactive_le'      => 'datetime',
        'user_type'         => 'string',
        'notify_whatsapp'   => 'boolean',
        'notify_email'      => 'boolean',
    ];

    /** @var bool Le dernier enregistrement a remplacé l'adresse par une autre. */
    private $adresseRemplacee = false;

    protected static function booted()
    {
        // Relevé avant l'enregistrement : l'ancienne adresse n'est plus connue ensuite.
        static::updating(function (self $user) {
            $user->adresseRemplacee = $user->isDirty('email')
                && strcasecmp((string) $user->getOriginal('email'), (string) $user->email) !== 0;
        });
    }

    /** Compte bloqué par l'administrateur : connexion refusée, dossiers conservés. */
    public function estDesactive(): bool
    {
        return $this->desactive_le !== null;
    }

    /** Comptes pouvant se connecter. */
    public function scopeActifs($query)
    {
        return $query->whereNull('desactive_le');
    }

    // ── Relationships ──

    public function demandeur(): HasOne
    {
        return $this->hasOne(Demandeur::class, 'user_id');
    }

    public function evaluateur(): HasOne
    {
        return $this->hasOne(Evaluateur::class, 'user_id');
    }

    public function examinateur(): HasOne
    {
        return $this->hasOne(Examinateur::class, 'user_id');
    }

    public function signature(): HasOne
    {
        return $this->hasOne(Signature::class, 'user_id');
    }

    /** Permission du chef de service PEL (un compte admin). */
    public const PERMISSION_PEL = 'manage-dsv';

    /** Comptes du chef de service PEL. */
    public function scopePel($query)
    {
        return $query->role('admin')->whereHas('permissions', fn ($q) => $q->where('name', self::PERMISSION_PEL));
    }

    /** Le PEL signataire (le plus récent ayant une signature) : destinataire des notifications. */
    public static function pelSignataire(): ?self
    {
        return static::pel()->whereHas('signature', fn ($q) => $q->whereNotNull('signature'))->latest()->first();
    }

    public function estPel(): bool
    {
        return $this->hasRole('admin') && $this->permissions->contains('name', self::PERMISSION_PEL);
    }

    public function cachet(): HasOne
    {
        return $this->hasOne(Cachet::class, 'user_id');
    }

    public function compagnie(): HasOne
    {
        return $this->hasOne(Compagnie::class, 'user_id');
    }

    public function compagnies(): HasMany
    {
        return $this->hasMany(Compagnie::class, 'user_id');
    }

    public function centreFormation(): HasOne
    {
        return $this->hasOne(CentreFormation::class, 'user_id');
    }

    /** Centre d'expertise médicale dont ce compte est le titulaire (rôle centre_medical). */
    public function centreMedical(): HasOne
    {
        return $this->hasOne(CentreMedical::class, 'user_id');
    }

    public function demandeAutorisations(): HasMany
    {
        return $this->hasMany(DemandeAutorisation::class, 'user_id');
    }

    public function demandeApprobations(): HasMany
    {
        return $this->hasMany(DemandeApprobation::class, 'user_id');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(PaiementAutorisation::class, 'user_id');
    }

    // ── Notifications ──

    /** Rien n'est envoyé à un compte désactivé ; la page affiche le même message, pour ne pas révéler son état. */
    public function sendPasswordResetNotification($token): void
    {
        if ($this->estDesactive()) {
            return;
        }

        $this->notify(new ResetPasswordNotification($token));
    }

    /** Appelée par Laravel après une inscription. */
    public function sendEmailVerificationNotification(): void
    {
        $this->envoyerLienVerification(true);
    }

    /**
     * Envoie le lien de confirmation de l'adresse e-mail.
     *
     * Une panne d'envoi est journalisée sans interrompre l'appelant : le compte
     * existe déjà et le lien peut être redemandé depuis la page de vérification.
     *
     * Un compte désactivé n'en reçoit pas : le lien se renvoie après sa réactivation.
     *
     * @param  bool  $inscription  Vrai si le titulaire vient de s'inscrire lui-même
     * @return bool Faux si l'e-mail n'a pas pu être envoyé
     */
    public function envoyerLienVerification(bool $inscription = false): bool
    {
        if ($this->estDesactive()) {
            return true;
        }

        try {
            $this->notify(new VerifyEmailNotification($inscription));

            return true;
        } catch (\Throwable $e) {
            Log::error("Envoi du lien de vérification impossible (user {$this->id}) : " . $e->getMessage());

            return false;
        }
    }

    /**
     * Exige la confirmation de la nouvelle adresse si le dernier enregistrement
     * du compte a modifié l'e-mail, hors simple changement de majuscules.
     * À appeler juste après la sauvegarde.
     *
     * @return bool Faux si un lien était nécessaire mais n'a pas pu être envoyé
     */
    public function exigerNouvelleVerification(): bool
    {
        if (! $this->adresseRemplacee) {
            return true;
        }

        $this->forceFill(['email_verified_at' => null])->save();

        return $this->envoyerLienVerification();
    }
}
