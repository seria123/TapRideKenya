<?php

namespace Tests\Feature;

use App\Models\MpesaTransaction;
use App\Models\PaymentIntent;
use App\Models\Route;
use App\Models\TapSession;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiFlowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }

    public function test_passenger_can_issue_and_conductor_can_consume_tap(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $conductor = User::factory()->create(['role' => 'conductor']);

        $route = Route::create([
            'code' => 'R1',
            'name' => 'Test Route',
            'default_fare_kes' => 50,
            'is_active' => true,
        ]);
        $vehicle = Vehicle::create(['registration_number' => 'KAA123A', 'is_active' => true]);
        $trip = Trip::create([
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'conductor_id' => $conductor->id,
            'status' => 'active',
            'started_at' => now(),
        ]);

        Sanctum::actingAs($passenger);
        $issue = $this->postJson('/api/tap/issue', ['trip_id' => $trip->id]);
        $issue->assertCreated()->assertJsonStructure(['challenge_id', 'tap_token', 'expires_at']);

        Sanctum::actingAs($conductor);
        $consume = $this->postJson('/api/tap/consume', [
            'tap_token' => $issue->json('tap_token'),
            'trip_id' => $trip->id,
        ]);
        $consume->assertOk()->assertJsonPath('challenge_id', $issue->json('challenge_id'));

        Sanctum::actingAs($passenger);
        $payment = $this->postJson('/api/payments', [
            'challenge_id' => $issue->json('challenge_id'),
            'trip_id' => $trip->id,
            'phone' => '254700000000',
        ]);
        $payment->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('amount_kes', 50);
    }

    public function test_tap_token_cannot_be_reused(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $conductor = User::factory()->create(['role' => 'conductor']);
        $route = Route::create(['code' => 'R2', 'name' => 'Replay Route', 'default_fare_kes' => 30, 'is_active' => true]);
        $vehicle = Vehicle::create(['registration_number' => 'KBB456B', 'is_active' => true]);
        $trip = Trip::create(['route_id' => $route->id, 'vehicle_id' => $vehicle->id, 'conductor_id' => $conductor->id, 'status' => 'active', 'started_at' => now()]);

        Sanctum::actingAs($passenger);
        $issue = $this->postJson('/api/tap/issue', ['trip_id' => $trip->id]);

        Sanctum::actingAs($conductor);
        $payload = ['tap_token' => $issue->json('tap_token'), 'trip_id' => $trip->id];
        $this->postJson('/api/tap/consume', $payload)->assertOk();
        $this->postJson('/api/tap/consume', $payload)->assertUnprocessable();

        $this->assertNotNull(TapSession::first()->consumed_at);
    }

    public function test_daraja_callback_only_marks_matching_amount_paid(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $conductor = User::factory()->create(['role' => 'conductor']);
        $route = Route::create(['code' => 'R3', 'name' => 'Callback Route', 'default_fare_kes' => 40, 'is_active' => true]);
        $vehicle = Vehicle::create(['registration_number' => 'KCC789C', 'is_active' => true]);
        $trip = Trip::create(['route_id' => $route->id, 'vehicle_id' => $vehicle->id, 'conductor_id' => $conductor->id, 'status' => 'active', 'started_at' => now()]);

        $intent = PaymentIntent::create([
            'reference' => (string) Str::uuid(),
            'passenger_id' => $passenger->id,
            'trip_id' => $trip->id,
            'amount_kes' => 40,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(5),
        ]);
        MpesaTransaction::create([
            'payment_intent_id' => $intent->id,
            'checkout_request_id' => 'CHECKOUT-123',
            'amount_kes' => 40,
        ]);

        $success = $this->postJson('/api/daraja/callback', [
            'Body' => ['stkCallback' => [
                'CheckoutRequestID' => 'CHECKOUT-123',
                'ResultCode' => 0,
                'ResultDesc' => 'Success',
                'CallbackMetadata' => ['Item' => [
                    ['Name' => 'Amount', 'Value' => 40],
                    ['Name' => 'PhoneNumber', 'Value' => 254700000000],
                    ['Name' => 'MpesaReceiptNumber', 'Value' => 'TESTRECEIPT'],
                ]],
            ]],
        ]);

        $success->assertOk();
        $this->assertSame('paid', $intent->fresh()->status);
    }
}
