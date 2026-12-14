<?php

namespace App\Services\Payments;

use App\Models\MpesaTransaction;
use App\Models\PaymentIntent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DarajaPaymentProvider implements PaymentProviderInterface
{
    public function initiate(PaymentIntent $intent, string $phone): array
    {
        if (! config('daraja.enabled')) {
            throw new RuntimeException('Daraja is disabled');
        }

        $environment = config('daraja.environment', 'sandbox');
        $baseUrl = $environment === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';

        $tokenResponse = Http::acceptJson()
            ->withBasicAuth(
                (string) config('daraja.consumer_key'),
                (string) config('daraja.consumer_secret'),
            )
            ->get($baseUrl.'/oauth/v1/generate', ['grant_type' => 'client_credentials']);

        if (! $tokenResponse->successful()) {
            throw new RuntimeException('Daraja authentication failed');
        }

        $timestamp = Carbon::now('Africa/Nairobi')->format('YmdHis');
        $shortCode = (string) config('daraja.short_code');
        $password = base64_encode($shortCode.config('daraja.passkey').$timestamp);

        $phone = preg_replace('/^0/', '254', preg_replace('/^\+/', '', $phone)) ?? $phone;

        $response = Http::acceptJson()
            ->withToken((string) $tokenResponse->json('access_token'))
            ->post($baseUrl.'/mpesa/stkpush/v1/processrequest', [
                'BusinessShortCode' => $shortCode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => max(1, (int) $intent->amount_kes),
                'PartyA' => $phone,
                'PartyB' => $shortCode,
                'PhoneNumber' => $phone,
                'CallBackURL' => (string) config('daraja.callback_url'),
                'AccountReference' => 'TapRide-'.$intent->reference,
                'TransactionDesc' => 'TapRide fare payment',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Daraja STK Push request failed');
        }

        $checkoutRequestId = (string) $response->json('CheckoutRequestID');
        if ($checkoutRequestId === '') {
            throw new RuntimeException('Daraja returned no checkout request identifier');
        }

        MpesaTransaction::updateOrCreate(
            ['payment_intent_id' => $intent->id],
            [
                'merchant_request_id' => $response->json('MerchantRequestID'),
                'checkout_request_id' => $checkoutRequestId,
                'phone' => $phone,
                'amount_cents' => $intent->amount_cents,
            ],
        );

        return [
            'merchant_request_id' => (string) $response->json('MerchantRequestID'),
            'checkout_request_id' => $checkoutRequestId,
            'status' => 'pending',
        ];
    }

    public function testConnection(): array
    {
        if (! config('daraja.enabled')) {
            return ['connected' => false, 'message' => 'Daraja is disabled'];
        }

        $environment = config('daraja.environment', 'sandbox');
        $baseUrl = $environment === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';

        try {
            $response = Http::acceptJson()
                ->withBasicAuth(
                    (string) config('daraja.consumer_key'),
                    (string) config('daraja.consumer_secret'),
                )
                ->timeout(10)
                ->get($baseUrl.'/oauth/v1/generate', ['grant_type' => 'client_credentials']);

            if ($response->successful() && $response->json('access_token')) {
                return ['connected' => true, 'message' => 'Daraja API reachable and authenticated'];
            }

            return ['connected' => false, 'message' => 'Daraja authentication failed: '.$response->status()];
        } catch (\Throwable $e) {
            return ['connected' => false, 'message' => 'Daraja connection error: '.$e->getMessage()];
        }
    }
}
