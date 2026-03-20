<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Models\Order;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Set;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('order_id')
                    ->label('Order ID')
                    ->relationship('order', 'id')
                    ->getOptionLabelFromRecordUsing(fn (Order $record): string => "Order #{$record->id} - ₹ " . number_format((float) $record->total_amount, 2))
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        if (! $state) {
                            $set('amount', null);

                            return;
                        }

                        $amount = Order::query()->whereKey($state)->value('total_amount');

                        $set('amount', $amount !== null ? (float) $amount : null);
                    })
                    ->required(),
                TextInput::make('payment_method')
                    ->required()
                    ->maxLength(255),
                TextInput::make('transaction_id')
                    ->label('Transaction ID')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('amount')
                    ->numeric()
                    ->required()
                    ->prefix('₹')
                    ->readOnly()
                    ->minValue(0),
                Select::make('status')
                    ->options([
                        'success' => 'Success',
                        'failed' => 'Failed',
                        'pending' => 'Pending',
                    ])
                    ->required()
                    ->default('pending'),
            ]);
    }
}
