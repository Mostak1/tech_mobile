<?php

namespace App\Services;

use App\Models\MetaEventLog;
use App\Models\OnlineOrder;
use Illuminate\Support\Facades\Http;

class MetaConversionsService
{
    public function sendPurchase(OnlineOrder $order, array $attribution = [], ?string $email = null, ?string $phone = null): void
    {
        $s = store_settings();
        if (! ($s->meta_pixel_enabled ?? true) || ! ($s->meta_capi_enabled ?? true)) {
            return;
        }
        $pixelId = preg_replace('/[^0-9]/', '', (string) ($s->meta_pixel_id ?? ''));
        $token = trim((string) ($s->meta_capi_token ?? ''));

        if ($pixelId === '' || $token === '') {
            return;
        }

        $eventId = 'order_' . $order->id;
        $userData = array_filter([
            'em' => $email ? [hash('sha256', strtolower(trim($email)))] : null,
            'ph' => $phone ? [hash('sha256', preg_replace('/[^0-9]/', '', $phone))] : null,
            'fbp' => $attribution['fbp'] ?? null,
            'fbc' => $attribution['fbc'] ?? null,
            'client_ip_address' => request()->ip(),
            'client_user_agent' => request()->userAgent(),
        ]);

        $payload = [
            'data' => [
                [
                    'event_name' => 'Purchase',
                    'event_time' => time(),
                    'event_id' => $eventId,
                    'action_source' => 'website',
                    'event_source_url' => $attribution['landing_url'] ?? url('/'),
                    'user_data' => $userData,
                    'custom_data' => [
                        'currency' => $this->normalizeCurrency($s->currency_code ?? 'BDT'),
                        'value' => (float) $order->total,
                        'order_id' => (string) $order->ref,
                    ],
                ],
            ],
        ];

        if (! empty($s->meta_capi_test_code)) {
            $payload['test_event_code'] = trim((string) $s->meta_capi_test_code);
        }

        try {
            $res = Http::timeout(5)
                ->post("https://graph.facebook.com/v19.0/{$pixelId}/events?access_token=" . urlencode($token), $payload);

            MetaEventLog::create([
                'online_order_id' => $order->id,
                'event_name' => 'Purchase',
                'event_id' => $eventId,
                'status' => $res->successful() ? 'sent' : 'failed',
                'response_body' => substr($res->body(), 0, 2000),
            ]);
        } catch (\Throwable $e) {
            MetaEventLog::create([
                'online_order_id' => $order->id,
                'event_name' => 'Purchase',
                'event_id' => $eventId,
                'status' => 'error',
                'response_body' => substr($e->getMessage(), 0, 2000),
            ]);
        }
    }

    protected function normalizeCurrency(string $code): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z]/', '', $code));
        if (strlen($clean) === 3) {
            return $clean;
        }
        return str_contains($code, '৳') ? 'BDT' : 'USD';
    }
}
