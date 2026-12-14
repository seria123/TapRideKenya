<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MpesaTransaction extends Model
{
    protected $fillable = [
        'payment_intent_id',
        'merchant_request_id',
        'checkout_request_id',
        'mpesa_receipt_number',
        'result_code',
        'result_description',
        'amount_kes',
        'phone',
        'paid_at',
        'callback_payload',
    ];

    protected function casts(): array
    {
        return [
            'amount_kes' => 'integer',
            'result_code' => 'integer',
            'paid_at' => 'datetime',
            'callback_payload' => 'array',
        ];
    }

    public function paymentIntent(): BelongsTo
    {
        return $this->belongsTo(PaymentIntent::class);
    }
}
