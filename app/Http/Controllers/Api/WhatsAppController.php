<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

// app/Http/Controllers/WhatsAppController.php
use App\Services\WhatsAppManager;
use App\Services\WhatsAppService;

class WhatsAppController extends Controller
{
    protected $whatsAppManager;

    public function __construct(WhatsAppManager $whatsAppManager)
    {
        $this->whatsAppManager = $whatsAppManager;
    }

    /**
     * Canal choisi via le paramètre ?channel=licences|autorisations (canal par défaut sinon).
     */
    protected function whatsApp(Request $request): WhatsAppService
    {
        $request->validate([
            'channel' => 'nullable|in:' . implode(',', array_keys(config('services.ultramsg.channels'))),
        ]);

        return $this->whatsAppManager->channel($request->input('channel'));
    }

    public function send(Request $request)
    {
        $response = $this->whatsApp($request)->sendMessage(
            $request->input('phone'),
            $request->input('message')
        );

        if (!$response['success']) {
            return response()->json([
                'error' => $response['error'] ?? 'Failed to send message'
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message_id' => $response['message_id']
        ]);
    }
    // app/Http/Controllers/WhatsAppController.php

    public function sendRichMessage(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string',
            'message' => 'required|string'
        ]);

        $response = $this->whatsApp($request)->sendRichMessage(
            $validated['phone'],
            $validated['message'],
        );

        return response()->json($response);
    }


    public function status(Request $request)
    {
        return response()->json(
            $this->whatsApp($request)->checkInstanceStatus()
        );
    }
}
