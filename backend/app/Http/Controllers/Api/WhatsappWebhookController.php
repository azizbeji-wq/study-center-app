<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoginVerificationCode;
use App\Support\TunisianPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsappWebhookController extends Controller
{
    /**
     * GET /api/webhooks/whatsapp
     * Vérification initiale du webhook Meta Cloud API.
     */
    public function verify(Request $request): Response|JsonResponse
    {
        $mode = (string) $request->query('hub_mode', $request->query('hub.mode', ''));
        $token = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
        $challenge = (string) $request->query('hub_challenge', $request->query('hub.challenge', ''));

        $expectedToken = (string) config('services.whatsapp.verify_token', '');

        if ($mode === 'subscribe' && $expectedToken !== '' && hash_equals($expectedToken, $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response()->json(['message' => 'Token de vérification invalide.'], 403);
    }

    /**
     * POST /api/webhooks/whatsapp
     * Réception d'un message WhatsApp entrant via Meta Cloud API.
     */
    public function handle(Request $request): JsonResponse
    {
        $entries = $request->input('entry', []);
        if (!is_array($entries)) {
            return response()->json(['status' => 'ignored']);
        }

        foreach ($entries as $entry) {
            $changes = $entry['changes'] ?? [];
            if (!is_array($changes)) {
                continue;
            }

            foreach ($changes as $change) {
                $messages = $change['value']['messages'] ?? [];
                if (!is_array($messages)) {
                    continue;
                }

                foreach ($messages as $message) {
                    $fromRaw = $message['from'] ?? null;
                    $body = trim((string) ($message['text']['body'] ?? ''));

                    if (!$fromRaw || $body === '') {
                        continue;
                    }

                    if (!preg_match('/\b(LOGIN-[A-Z0-9]{5})\b/i', $body, $matches)) {
                        continue;
                    }

                    $code = strtoupper($matches[1]);
                    $senderE164 = TunisianPhone::toE164((string) $fromRaw);
                    if (!$senderE164) {
                        continue;
                    }

                    $record = LoginVerificationCode::where('channel', 'whatsapp')
                        ->where('code_lookup', $code)
                        ->whereNull('consumed_at')
                        ->whereNull('verified_at')
                        ->where('expires_at', '>', now())
                        ->first();

                    if (!$record) {
                        continue;
                    }

                    if ($record->phone !== $senderE164) {
                        continue;
                    }

                    $record->update([
                        'verified_at' => now(),
                    ]);
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
