<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentIntent;
use App\Models\TapSession;
use App\Models\Trip;
use App\Services\Payments\DarajaPaymentProvider;
use App\Services\Payments\MockPaymentProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function initiate(Request $request)
    {
        $data = $request->validate([
            'challenge_id' => ['required', 'uuid'],
            'trip_id' => ['required', 'integer', 'exists:trips,id'],
            'phone' => ['required', 'string', 'max:20'],
            'amount_kes' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        abort_unless($user->isPassenger() || $user->isConductor(), 403, 'Passenger or conductor account required');

        $tapSessionQuery = TapSession::where('challenge_id', $data['challenge_id'])
            ->where('trip_id', $data['trip_id'])
            ->whereNotNull('consumed_at');

        if ($user->isPassenger()) {
            $tapSessionQuery->where('passenger_id', $user->id);
        }

        $tapSession = $tapSessionQuery->firstOrFail();

        $trip = Trip::findOrFail($data['trip_id']);

        $amountKes = $data['amount_kes'] ?? $trip->route->default_fare_kes;

        $intent = PaymentIntent::create([
            'reference' => (string) Str::uuid(),
            'passenger_id' => $user->id,
            'trip_id' => $trip->id,
            'amount_kes' => $amountKes,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(5),
        ]);

        $provider = config('daraja.enabled')
            ? app(DarajaPaymentProvider::class)
            : app(MockPaymentProvider::class);

        $providerResult = $provider->initiate($intent, $data['phone']);

        return response()->json([
            'reference' => $intent->reference,
            'amount_kes' => $intent->amount_kes,
            'status' => $intent->status,
            'provider_status' => $providerResult['status'],
        ], 201);
    }

    public function status(Request $request, string $reference)
    {
        $intent = PaymentIntent::where('reference', $reference)
            ->where('passenger_id', $request->user()->id)
            ->firstOrFail();

        return response()->json([
            'reference' => $intent->reference,
            'status' => $intent->status,
            'amount_kes' => $intent->amount_kes,
        ]);
    }
}
