<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Nfc\TapChallengeService;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Http\Request;

class TapController extends Controller
{
    public function issue(Request $request, TapChallengeService $service)
    {
        $request->validate([
            'trip_id' => ['nullable', 'integer', 'exists:trips,id'],
        ]);

        $user = $request->user();
        abort_unless($user->isPassenger(), 403, 'Passenger account required');

        $session = $service->issue(
            passengerId: $user->id,
            tripId: $request->integer('trip_id'),
            ttlSeconds: 60,
        );

        return response()->json([
            'challenge_id' => $session->challenge_id,
            'tap_token' => $session->tap_token,
            'expires_at' => $session->expires_at->toIso8601String(),
        ], 201);
    }

    public function consume(Request $request, TapChallengeService $service)
    {
        $data = $request->validate([
            'tap_token' => ['required', 'string', 'size:64'],
            'trip_id' => ['required', 'integer', 'exists:trips,id'],
        ]);

        abort_unless($request->user()->isConductor(), 403, 'Conductor account required');

        try {
            $session = $service->consume($data['tap_token'], (int) $data['trip_id']);
        } catch (RecordsNotFoundException) {
            return response()->json(['message' => 'Invalid or expired tap'], 422);
        }

        return response()->json([
            'passenger_id' => $session->passenger_id,
            'challenge_id' => $session->challenge_id,
        ]);
    }
}
