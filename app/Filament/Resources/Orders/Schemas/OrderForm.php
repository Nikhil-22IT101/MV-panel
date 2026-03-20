<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Product;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('total_amount')
                    ->required()
                    ->numeric()
                    ->readOnly(),
                Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'paid' => 'Paid',
                        'shipped' => 'Shipped',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ])
                    ->required()
                    ->default('pending'),
                Textarea::make('full_address')
                    ->required()
                    ->rows(3)
                    ->columnSpanFull(),
                FileUpload::make('screenshot')
                    ->label('Order Screenshot')
                    ->image()
                    ->disk('public')
                    ->directory('order-screenshots')
                    ->maxSize(5120)
                    ->helperText('Upload order proof/screenshot (Max 5MB)')
                    ->nullable()
                    ->columnSpanFull(),
                Repeater::make('items')
                    ->relationship('items')
                    ->schema([
                        Select::make('product_id')
                            ->label('Product')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $set('price', (float) (Product::find($state)?->price ?? 0));
                            }),
                        TextInput::make('quantity')
                            ->numeric()
                            ->required()
                            ->default(1)
                            ->minValue(1)
                            ->maxValue(function (Get $get): ?int {
                                $productId = $get('product_id');

                                if (! $productId) {
                                    return null;
                                }

                                return Product::query()->whereKey($productId)->value('stock');
                            })
                            ->helperText(function (Get $get): ?string {
                                $productId = $get('product_id');

                                if (! $productId) {
                                    return null;
                                }

                                $stock = Product::query()->whereKey($productId)->value('stock');

                                return $stock === null ? null : "Available stock: {$stock}";
                            })
                            ->live(),
                        TextInput::make('price')
                            ->numeric()
                            ->required()
                            ->prefix('₹')
                            ->live(),
                    ])
                    ->columns(3)
                    ->defaultItems(1)
                    ->minItems(1)
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $items = $get('items') ?? [];
                        $total = collect($items)->sum(fn ($item): float => ((float) ($item['price'] ?? 0)) * ((int) ($item['quantity'] ?? 0)));
                        $set('total_amount', round($total, 2));
                    })
                    ->columnSpanFull(),
            ]);
    }
}
