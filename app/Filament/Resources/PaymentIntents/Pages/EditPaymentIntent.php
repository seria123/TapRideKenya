<?php

namespace App\Filament\Resources\PaymentIntents\Pages;

use App\Filament\Resources\PaymentIntents\PaymentIntentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaymentIntent extends EditRecord
{
    protected static string $resource = PaymentIntentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
