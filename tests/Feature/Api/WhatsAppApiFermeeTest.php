<?php

namespace Tests\Feature\Api;

use App\Services\WhatsAppManager;
use Tests\TestCase;

/**
 * L'envoi WhatsApp est réservé à l'application : aucune adresse publique ne
 * doit permettre d'écrire au nom de l'ANAC.
 */
class WhatsAppApiFermeeTest extends TestCase
{
    /** @dataProvider adresses */
    public function test_l_adresse_n_existe_plus(string $methode, string $adresse): void
    {
        // Aucun message réel ne part, même si l'adresse était rétablie par erreur.
        $this->mock(WhatsAppManager::class)->shouldNotReceive('channel');

        $this->json($methode, $adresse, ['phone' => '+22200000000', 'message' => 'Test'])
            ->assertNotFound();
    }

    public function adresses(): array
    {
        return [
            'envoi simple' => ['POST', '/api/whatsapp/send'],
            'envoi mis en forme' => ['POST', '/api/whatsapp/send-template'],
            'état du compte' => ['GET', '/api/whatsapp/status'],
        ];
    }
}
