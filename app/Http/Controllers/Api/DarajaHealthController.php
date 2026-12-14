<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Payments\DarajaPaymentProvider;
use Illuminate\Http\JsonResponse;

class DarajaHealthController extends Controller
{
    public function test(DarajaPaymentProvider $provider): JsonResponse
    {
        return response()->json($provider->testConnection());
    }
}
