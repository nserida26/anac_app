<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /** Une même panne n'est journalisée qu'une fois par période. */
    private const MINUTES_ENTRE_JOURNAUX = 15;

    protected $client;
    protected $instanceId;
    protected $token;
    protected $actif;

    /**
     * Les identifiants sont fournis par WhatsAppManager selon le canal (licences, autorisations).
     *
     * @param  bool  $actif  Faux : aucun message n'est envoyé (WHATSAPP_ENABLED=false)
     */
    public function __construct(string $instanceId, string $token, string $baseUrl = 'https://api.ultramsg.com', bool $actif = true)
    {
        $this->actif = $actif;
        $this->client = new Client([
            'base_uri' => rtrim($baseUrl, '/') . '/',
            'timeout'  => 10.0,
        ]);

        $this->instanceId = $instanceId;
        $this->token = $token;
    }

    public function sendMessage(string $to, string $message): array
    {
        return $this->envoyer('messages/chat', ['to' => $to, 'body' => $message]);
    }

    public function sendWithAttachment(
        string $to,
        string $message,
        string $documentUrl,
        string $filename
    ): array {
        return $this->envoyer('messages/document', [
            'to' => $to,
            'filename' => $filename,
            'document' => $documentUrl,
            'caption' => $message,
        ]);
    }

    public function sendRichMessage(string $to, string $message): array
    {
        return $this->envoyer('messages/chat', ['to' => $to, 'body' => $this->formatMessage($message)]);
    }

    /**
     * Appelle UltraMsg en POST : le jeton reste dans le corps, jamais dans l'URL.
     *
     * @param  string  $chemin
     * @param  array  $parametres
     * @return array  Clé « success » toujours présente ; ne lève pas d'exception en cas de panne
     */
    private function envoyer(string $chemin, array $parametres): array
    {
        if (! $this->actif) {
            return $this->reponseDesactivee();
        }

        try {
            return $this->handleResponse($this->client->post("{$this->instanceId}/{$chemin}", [
                'form_params' => ['token' => $this->token] + $parametres,
            ]));
        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    private function formatMessage(string $message): string
    {
        // Basic formatting (Ultramsg supports some Markdown)
        $replacements = [
            '/\*(.*?)\*/' => '*$1*',       // Bold
            '/\_(.*?)\_/' => '_$1_',       // Italic
            '/\~(.*?)\~/' => '~$1~',       // Strikethrough
            '/```(.*?)```/s' => '```$1```' // Monospace
        ];

        return preg_replace(array_keys($replacements), array_values($replacements), $message);
    }

    private function handleResponse($response): array
    {
        $data = json_decode($response->getBody(), true);

        return [
            'success' => $data['sent'] ?? false,
            'message_id' => $data['id'] ?? null,
            'response' => $data
        ];
    }

    /**
     * Traduit une panne d'UltraMsg en réponse d'échec, sans interrompre l'appelant.
     *
     * @param  \Exception  $e
     * @return array
     */
    private function handleError(\Exception $e): array
    {
        // Le message reprend la réponse d'UltraMsg : ne jamais y laisser le jeton.
        $erreur = str_replace($this->token, '***', $e->getMessage());

        $cle = 'whatsapp.panne.' . md5($this->instanceId . get_class($e) . $e->getCode());
        if (Cache::add($cle, true, now()->addMinutes(self::MINUTES_ENTRE_JOURNAUX))) {
            Log::error('WhatsApp Error: ' . $erreur);
        }

        return [
            'success' => false,
            'error' => $erreur,
            'solution' => 'Check formatting or API status'
        ];
    }

    /** Réponse d'un envoi ignoré parce que le service est coupé. */
    private function reponseDesactivee(): array
    {
        return [
            'success' => false,
            'error' => 'WhatsApp désactivé (WHATSAPP_ENABLED=false)',
        ];
    }
}
