<?php

namespace App\Services;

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
        $config = config("services.ultramsg.channels.{$name}");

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
