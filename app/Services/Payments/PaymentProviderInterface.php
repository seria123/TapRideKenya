<?php

namespace App\Services\Payments;

use App\Models\PaymentIntent;

interface PaymentProviderInterface
{
    /**
     * @return array{merchant_request_id?: string, checkout_request_id: string, status: string}
     */
    public function initiate(PaymentIntent $intent, string $phone): array;

    /**
     * Verify the provider credentials can authenticate against the remote API.
     *
     * @return array{connected: bool, message?: string}
     */
    public function testConnection(): array;
}
