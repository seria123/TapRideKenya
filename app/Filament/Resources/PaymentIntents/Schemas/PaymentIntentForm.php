<?php

namespace App\Filament\Resources\PaymentIntents\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaymentIntentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('reference')
                    ->required(),
                Select::make('passenger_id')
                    ->relationship('passenger', 'name')
                    ->required(),
                Select::make('trip_id')
                    ->relationship('trip', 'id')
                    ->required(),
                TextInput::make('amount_cents')
                    ->required()
                    ->numeric(),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                DateTimePicker::make('expires_at')
                    ->required(),
            ]);
    }
}
