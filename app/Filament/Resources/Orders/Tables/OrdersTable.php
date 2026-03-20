<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['customer', 'items.product', 'payments']))
            ->columns([
                TextColumn::make('customer.name')
                    ->label('Customer')
                    ->searchable()
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('product_names')
                    ->label('Product Name')
                    ->state(function (Order $record): string {
                        $names = $record->items->pluck('product.name')->filter()->implode(', ');

                        return $names !== '' ? $names : 'No items';
                    })
                    ->wrap(),
                TextColumn::make('total_quantity')
                    ->label('Quantity')
                    ->state(fn (Order $record): string => (string) $record->items->sum('quantity')),
                ImageColumn::make('product_image')
                    ->label('Product Image')
                    ->state(fn (Order $record): ?string => $record->items->first()?->product?->image)
                    ->disk('public')
                    ->square(),
                TextColumn::make('total_amount')
                    ->formatStateUsing(fn ($state): string => '₹ ' . number_format((float) $state, 2))
                    ->sortable(),
                TextColumn::make('payments.transaction_id')
                    ->label('Transaction ID')
                    ->placeholder('-')
                    ->limit(20),
                TextColumn::make('full_address')
                    ->searchable()
                    ->limit(50)
                    ->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'paid' => 'info',
                        'shipped' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('viewPayment')
                    ->label('View Payment')
                    ->icon('heroicon-o-eye')
                    ->modalHeading('Order Screenshot')
                    ->modalContent(function (Order $record) {
                        return view('filament.modals.view-payment', ['order' => $record]);
                    })
                    ->modal(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
