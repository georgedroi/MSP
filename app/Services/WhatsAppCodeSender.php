<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Send a one-time verification code to a customer's WhatsApp through the official Cloud API,
 * using an approved "Authentication" template with a copy-code button.
 */
class WhatsAppCodeSender
{
    /**
     * Whether the Cloud API number and token are configured.
     */
    public function configured(): bool
    {
        return (string) config('manpleasure-whatsapp.phone_number_id') !== ''
            && (string) config('manpleasure-whatsapp.access_token') !== '';
    }

    /**
     * Send the code to an E.164 phone number. Returns false when Meta refuses or cannot be reached.
     */
    public function send(string $phone, string $code): bool
    {
        if (! $this->configured()) {
            return false;
        }

        $url = sprintf(
            'https://graph.facebook.com/%s/%s/messages',
            config('manpleasure-whatsapp.graph_version'),
            config('manpleasure-whatsapp.phone_number_id')
        );

        try {
            $response = Http::withToken((string) config('manpleasure-whatsapp.access_token'))
                ->acceptJson()
                ->timeout(10)
                ->post($url, $this->payload($phone, $code));
        } catch (ConnectionException $exception) {
            Log::warning('WhatsApp verification code could not reach Meta.', ['error' => $exception->getMessage()]);

            return false;
        }

        if ($response->failed()) {
            Log::warning('WhatsApp verification code was refused by Meta.', [
                'status' => $response->status(),
                'error' => $response->json('error.message'),
                'code' => $response->json('error.code'),
            ]);

            return false;
        }

        return true;
    }

    /**
     * The template message body Meta expects for an authentication code.
     */
    public function payload(string $phone, string $code): array
    {
        return [
            'messaging_product' => 'whatsapp',
            'to' => preg_replace('/\D/', '', $phone),
            'type' => 'template',
            'template' => [
                'name' => config('manpleasure-whatsapp.template'),
                'language' => ['code' => config('manpleasure-whatsapp.template_language')],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => [['type' => 'text', 'text' => $code]],
                    ],
                    [
                        'type' => 'button',
                        'sub_type' => 'url',
                        'index' => '0',
                        'parameters' => [['type' => 'text', 'text' => $code]],
                    ],
                ],
            ],
        ];
    }
}
