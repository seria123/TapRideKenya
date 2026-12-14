<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MpesaTransaction;
use App\Models\PaymentIntent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DarajaCallbackController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->json('Body.stkCallback');
        if (! is_array($payload)) {
            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Invalid callback'], 400);
        }

        $checkoutId = $payload['CheckoutRequestID'] ?? null;
        $transaction = MpesaTransaction::where('checkout_request_id', $checkoutId)->first();
        if (! $transaction) {
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        DB::transaction(function () use ($payload, $transaction): void {
            /** @var PaymentIntent $intent */
            $intent = $transaction->paymentIntent()->lockForUpdate()->firstOrFail();
            $items = collect($payload['CallbackMetadata']['Item'] ?? [])->pluck('Value', 'Name');
            $resultCode = (int) ($payload['ResultCode'] ?? -1);
            $amountKes = isset($items['Amount'])
                ? (int) $items['Amount']
                : null;

            $transaction->update([
                'result_code' => $resultCode,
                'result_description' => $payload['ResultDesc'] ?? null,
                'mpesa_receipt_number' => $items['MpesaReceiptNumber'] ?? null,
                'amount_kes' => $amountKes,
                'phone' => isset($items['PhoneNumber']) ? (string) $items['PhoneNumber'] : null,
                'paid_at' => $resultCode === 0 ? now() : null,
                'callback_payload' => $payload,
            ]);

            if ($resultCode === 0
                && $amountKes === $intent->amount_kes
                && $items['PhoneNumber']
                && $items['MpesaReceiptNumber']) {
                $intent->update(['status' => 'paid']);
            } elseif ($resultCode !== 0 && $intent->status !== 'paid') {
                $intent->update(['status' => 'failed']);
            }
        });

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
