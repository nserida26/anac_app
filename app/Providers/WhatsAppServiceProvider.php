<?php
// app/Providers/WhatsAppServiceProvider.php
namespace App\Providers;

use App\Services\DirectionNotificationService;
use App\Services\DtaApplicationNotificationService;
use App\Services\DtaAutorisationNotificationService;
use App\Services\WhatsAppManager;
use App\Services\WhatsAppService;
use Illuminate\Support\ServiceProvider;
use App\Services\WhatsApp\WhatsAppInterface;
use App\Services\WhatsApp\Providers\UltramsgService;

class WhatsAppServiceProvider extends ServiceProvider
{
    /**
     * Services du processus "gestion des autorisations" : ils reçoivent le canal autorisations.
     * Tous les autres consommateurs de WhatsAppService reçoivent le canal par défaut (licences).
     */
    private const AUTORISATIONS_CONSUMERS = [
        DtaAutorisationNotificationService::class,
        DirectionNotificationService::class,
        DtaApplicationNotificationService::class,
    ];

    public function register()
    {
        $this->app->singleton(WhatsAppManager::class);

        $this->app->bind(WhatsAppService::class, function ($app) {
            return $app->make(WhatsAppManager::class)->channel();
        });

        $this->app->when(self::AUTORISATIONS_CONSUMERS)
            ->needs(WhatsAppService::class)
            ->give(function ($app) {
                return $app->make(WhatsAppManager::class)->channel(WhatsAppManager::CHANNEL_AUTORISATIONS);
            });

        $this->app->bind(WhatsAppInterface::class, UltramsgService::class);
    }
}
