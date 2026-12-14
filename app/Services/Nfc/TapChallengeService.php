<?php

namespace App\Services\Nfc;

use App\Models\TapSession;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TapChallengeService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function issue(int $passengerId, ?int $tripId = null, int $ttlSeconds = 60): TapSession
    {
        $tapToken = bin2hex(random_bytes(32));

        $session = TapSession::create([
            'challenge_id' => (string) Str::uuid(),
            'passenger_id' => $passengerId,
            'trip_id' => $tripId,
            'token_hash' => hash('sha256', $tapToken),
            'expires_at' => now()->addSeconds($ttlSeconds),
        ]);

        $session->tap_token = $tapToken;

        return $session;
    }

    public function consume(string $tapToken, int $tripId): TapSession
    {
        return DB::transaction(function () use ($tapToken, $tripId): TapSession {
            $session = TapSession::where('token_hash', hash('sha256', $tapToken))
                ->lockForUpdate()
                ->first();

            if (! $session
                || $session->consumed_at !== null
                || $session->expires_at->isPast()
                || ($session->trip_id !== null && $session->trip_id !== $tripId)) {
                throw new RecordsNotFoundException('Invalid or expired tap');
            }

            $session->update(['consumed_at' => now()]);

            return $session;
        });
    }
}
