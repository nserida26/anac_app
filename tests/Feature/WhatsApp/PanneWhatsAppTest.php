<?php

namespace Tests\Feature\WhatsApp;

use App\Services\WhatsAppManager;
use App\Services\WhatsAppService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Une panne d'UltraMsg (abonnement suspendu) ne bloque ni l'utilisateur ni le journal.
 */
class PanneWhatsAppTest extends TestCase
{
    /** Service dont les appels HTTP sont simulés. */
    private function service(MockHandler $reponses, bool $actif = true): WhatsAppService
    {
        return new class($reponses, $actif) extends WhatsAppService {
            public function __construct(MockHandler $reponses, bool $actif)
            {
                parent::__construct('instance-test', 'jeton-secret', 'https://ultramsg.invalid', $actif);
                $this->client = new Client([
                    'base_uri' => 'https://ultramsg.invalid/',
                    'handler' => HandlerStack::create($reponses),
                ]);
            }
        };
    }

    private function suspendu(): Response
    {
        return new Response(404, [], '{"error":"Your instance has been Stopped due to non-payment. (jeton-secret)"}');
    }

    public function test_une_instance_suspendue_rend_un_echec_journalise_une_seule_fois(): void
    {
        Log::shouldReceive('error')->once()->withArgs(function ($message) {
            return strpos($message, 'non-payment') !== false && strpos($message, 'jeton-secret') === false;
        });
        $service = $this->service(new MockHandler([$this->suspendu(), $this->suspendu(), $this->suspendu()]));

        $reponse = $service->sendMessage('+22200000000', 'Test');
        $this->assertFalse($reponse['success']);
        $this->assertStringNotContainsString('jeton-secret', $reponse['error']);

        $this->assertFalse($service->sendRichMessage('+22200000000', 'Test')['success']);
        $this->assertFalse($service->sendWithAttachment('+22200000000', 'Test', 'https://x.invalid/a.pdf', 'a.pdf')['success']);
    }

    public function test_un_service_coupe_n_appelle_pas_ultramsg(): void
    {
        Log::shouldReceive('error')->never();
        $reponses = new MockHandler([$this->suspendu()]);
        $service = $this->service($reponses, false);

        $this->assertFalse($service->sendMessage('+22200000000', 'Test')['success']);
        $this->assertFalse($service->sendRichMessage('+22200000000', 'Test')['success']);
        $this->assertFalse($service->sendWithAttachment('+22200000000', 'Test', 'https://x.invalid/a.pdf', 'a.pdf')['success']);
        $this->assertCount(1, $reponses);
    }

    public function test_whatsapp_enabled_false_coupe_le_service_meme_sans_identifiants(): void
    {
        config(['services.ultramsg.enabled' => false, 'services.ultramsg.channels' => []]);

        $reponse = (new WhatsAppManager)->channel()->sendRichMessage('+22200000000', 'Test');

        $this->assertFalse($reponse['success']);
        $this->assertStringContainsString('WHATSAPP_ENABLED', $reponse['error']);
    }

    public function test_le_jeton_n_est_jamais_dans_l_adresse(): void
    {
        $ok = new Response(200, [], '{"sent":"true","id":7}');
        $reponses = new MockHandler([$ok, $ok]);
        $service = $this->service($reponses);

        foreach (['sendMessage', 'sendRichMessage'] as $methode) {
            $this->assertSame(7, $service->$methode('+22200000000', 'Bonjour *ANAC*')['message_id']);
            $requete = $reponses->getLastRequest();
            parse_str((string) $requete->getBody(), $corps);

            $this->assertSame('POST', $requete->getMethod());
            $this->assertSame('https://ultramsg.invalid/instance-test/messages/chat', (string) $requete->getUri());
            $this->assertSame(['token' => 'jeton-secret', 'to' => '+22200000000', 'body' => 'Bonjour *ANAC*'], $corps);
        }
    }

    /** @dataProvider valeursDeWhatsappEnabled */
    public function test_une_variable_vide_laisse_whatsapp_actif(string $valeur, bool $attendu): void
    {
        $avant = $_SERVER['WHATSAPP_ENABLED'] ?? null;
        $_SERVER['WHATSAPP_ENABLED'] = $valeur;

        try {
            $this->assertSame($attendu, (require config_path('services.php'))['ultramsg']['enabled']);
        } finally {
            $_SERVER['WHATSAPP_ENABLED'] = $avant;
        }
    }

    public function valeursDeWhatsappEnabled(): array
    {
        return ['vide' => ['', true], 'true' => ['true', true], 'false' => ['false', false], '0' => ['0', false]];
    }
}
