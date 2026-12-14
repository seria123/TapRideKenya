<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Nfc\TapChallengeService;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TapChallengeTest extends TestCase
{
    use RefreshDatabase;

    public function test_challenge_is_single_use(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $service = app(TapChallengeService::class);
        $session = $service->issue($passenger->id, null, 60);

        $consumed = $service->consume($session->tap_token, 1);
        $this->assertNotNull($consumed->consumed_at);

        $this->expectException(RecordsNotFoundException::class);
        $service->consume($session->tap_token, 1);
    }

    public function test_expired_challenge_is_rejected(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $service = app(TapChallengeService::class);
        $session = $service->issue($passenger->id, null, -1);

        $this->expectException(RecordsNotFoundException::class);
        $service->consume($session->tap_token, 1);
    }
}
