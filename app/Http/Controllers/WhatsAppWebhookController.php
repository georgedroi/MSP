<?php

namespace App\Http\Controllers;

use App\Services\PhoneVerificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receives WhatsApp Cloud API webhooks. Only signed deliveries are read, and only text messages are used,
 * to match phone-verification codes.
 */
class WhatsAppWebhookController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected PhoneVerificationService $phoneVerification) {}

    /**
     * Answer Meta's one-time subscription check.
     */
    public function verify(Request $request): Response
    {
        $expected = (string) config('manpleasure-whatsapp.verify_token');

        if (
            $expected === ''
            || $request->query('hub_mode') !== 'subscribe'
            || ! hash_equals($expected, (string) $request->query('hub_verify_token'))
        ) {
            return response('Forbidden', 403);
        }

        return response((string) $request->query('hub_challenge'), 200, ['Content-Type' => 'text/plain']);
    }

    /**
     * Process a signed delivery and always acknowledge it so Meta does not retry.
     */
    public function receive(Request $request): Response
    {
        $secret = (string) config('manpleasure-whatsapp.app_secret');

        $signature = (string) $request->header('X-Hub-Signature-256');

        if ($secret === '' || ! hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), $signature)) {
            return response('Forbidden', 403);
        }

        if (! $this->phoneVerification->enabled()) {
            return response('OK', 200);
        }

        $phoneNumberId = (string) config('manpleasure-whatsapp.phone_number_id');

        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);

                if ($phoneNumberId !== '' && (string) data_get($value, 'metadata.phone_number_id') !== $phoneNumberId) {
                    continue;
                }

                foreach ((array) ($value['messages'] ?? []) as $message) {
                    if (($message['type'] ?? null) === 'text' && isset($message['from'], $message['text']['body'])) {
                        $this->phoneVerification->receive((string) $message['from'], (string) $message['text']['body']);
                    }
                }
            }
        }

        return response('OK', 200);
    }
}
