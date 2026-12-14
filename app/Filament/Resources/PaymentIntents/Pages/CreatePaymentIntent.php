<?php

namespace App\Filament\Resources\PaymentIntents\Pages;

use App\Filament\Resources\PaymentIntents\PaymentIntentResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePaymentIntent extends CreateRecord
{
    protected static string $resource = PaymentIntentResource::class;
}
