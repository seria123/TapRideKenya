<?php

namespace App\Filament\Resources\PaymentIntents;

use App\Filament\Resources\PaymentIntents\Pages\CreatePaymentIntent;
use App\Filament\Resources\PaymentIntents\Pages\EditPaymentIntent;
use App\Filament\Resources\PaymentIntents\Pages\ListPaymentIntents;
use App\Filament\Resources\PaymentIntents\Schemas\PaymentIntentForm;
use App\Filament\Resources\PaymentIntents\Tables\PaymentIntentsTable;
use App\Models\PaymentIntent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PaymentIntentResource extends Resource
{
    protected static ?string $model = PaymentIntent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return PaymentIntentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentIntentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentIntents::route('/'),
            'create' => CreatePaymentIntent::route('/create'),
            'edit' => EditPaymentIntent::route('/{record}/edit'),
        ];
    }
}
