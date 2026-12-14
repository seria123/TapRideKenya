<?php

namespace App\Services\Payments;

use App\Models\MpesaTransaction;
use App\Models\PaymentIntent;
use Illuminate\Support\Str;

class MockPaymentProvider implements PaymentProviderInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function initiate(PaymentIntent $intent, string $phone): array
    {
        $checkoutRequestId = 'MOCK-'.Str::upper(Str::random(20));

        MpesaTransaction::updateOrCreate(
            ['payment_intent_id' => $intent->id],
            [
                'checkout_request_id' => $checkoutRequestId,
                'merchant_request_id' => 'MOCK-MERCHANT-'.Str::upper(Str::random(12)),
                'phone' => $phone,
                'amount_kes' => $intent->amount_kes,
            ],
        );

        return [
            'checkout_request_id' => $checkoutRequestId,
            'merchant_request_id' => 'MOCK-MERCHANT-'.Str::upper(Str::random(12)),
            'status' => 'pending',
        ];
    }

    public function testConnection(): array
    {
        return ['connected' => true, 'message' => 'mock payment provider'];
    }
}
