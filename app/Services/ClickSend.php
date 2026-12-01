<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Minimal ClickSend v3 SMS client. */
class ClickSend
{
    public function send(string $to, string $body): void
    {
        $username = config('services.clicksend.username');
        $key = config('services.clicksend.api_key');
        if (! $username || ! $key) {
            throw new RuntimeException('ClickSend is not configured (CLICKSEND_USERNAME / CLICKSEND_API_KEY).');
        }

        $response = Http::withBasicAuth($username, $key)->timeout(10)->post('https://rest.clicksend.com/v3/sms/send', [
            'messages' => [[
                'to' => self::normalise($to),
                'body' => $body,
                'from' => config('services.clicksend.from'),
                'source' => 'studio-crm',
            ]],
        ]);

        $status = $response->json('data.messages.0.status');
        if (! $response->successful() || ($status && $status !== 'SUCCESS')) {
            throw new RuntimeException('SMS could not be sent: '.($response->json('data.messages.0.status') ?? $response->json('response_msg') ?? $response->status()));
        }
    }

    /** UK mobile in any common form → E.164 (+447…). */
    public static function normalise(string $number): string
    {
        $digits = preg_replace('/\D+/', '', $number);
        if (str_starts_with($digits, '07') && strlen($digits) === 11) {
            return '+44'.substr($digits, 1);
        }
        if (str_starts_with($digits, '447') && strlen($digits) === 12) {
            return '+'.$digits;
        }

        return '+'.$digits;
    }

    public static function isMobile(?string $number): bool
    {
        $e164 = $number ? self::normalise($number) : '';

        return (bool) preg_match('/^\+447\d{9}$/', $e164);
    }
}
