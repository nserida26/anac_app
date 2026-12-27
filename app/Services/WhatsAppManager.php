<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Fabrique les instances WhatsAppService par canal (un canal = une instance UltraMsg).
 * Les canaux sont déclarés dans config/services.php > ultramsg.channels.
 */
class WhatsAppManager
{
    public const CHANNEL_LICENCES = 'licences';
    public const CHANNEL_AUTORISATIONS = 'autorisations';

    /**
     * Correspondance users.user_type => canal.
     */
    private const USER_TYPE_CHANNELS = [
        'licence'      => self::CHANNEL_LICENCES,
        'autorisation' => self::CHANNEL_AUTORISATIONS,
    ];

    /** @var WhatsAppService[] */
    protected $channels = [];

    public function channel(?string $name = null): WhatsAppService
    {
        $name = $name ?: $this->getDefaultChannel();

        return $this->channels[$name] ?? ($this->channels[$name] = $this->resolve($name));
    }

    /**
     * Canal correspondant au type d'utilisateur choisi à l'inscription (canal par défaut sinon).
     */
    public function forUserType(?string $userType): WhatsAppService
    {
        return $this->channel(self::USER_TYPE_CHANNELS[$userType] ?? null);
    }

    public function getDefaultChannel(): string
    {
        return config('services.ultramsg.default', self::CHANNEL_LICENCES);
    }

    protected function resolve(string $name): WhatsAppService
    {
        // Service coupé : aucun identifiant n'est nécessaire, rien ne sera envoyé.
        if (! config('services.ultramsg.enabled', true)) {
            return new WhatsAppService('', '', 'https://api.ultramsg.com', false);
        }

        $config = config("services.ultramsg.channels.{$name}");

        // Hors production, un canal non configuré ne doit pas bloquer l'application :
        // on réutilise les identifiants d'un autre canal configuré. WhatsApp reste
        // actif (aucun envoi n'est ignoré) et la production garde son comportement strict.
        if ((empty($config['instance_id']) || empty($config['token'])) && !app()->environment('production')) {
            foreach (config('services.ultramsg.channels', []) as $fallbackName => $fallback) {
                if ($fallbackName !== $name && !empty($fallback['instance_id']) && !empty($fallback['token'])) {
                    Log::warning("Canal WhatsApp [{$name}] non configuré : repli sur le canal [{$fallbackName}].");

                    $config = $fallback;
                    break;
                }
            }
        }

        if (empty($config['instance_id']) || empty($config['token'])) {
            throw new InvalidArgumentException("Canal WhatsApp [{$name}] non configuré.");
        }

        return new WhatsAppService(
            $config['instance_id'],
            $config['token'],
            config('services.ultramsg.base_url', 'https://api.ultramsg.com')
        );
    }
}
