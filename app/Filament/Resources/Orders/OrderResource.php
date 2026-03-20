<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Schemas\OrderForm;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return OrderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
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
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }

    public static function validateItemsStock(array $items, ?int $exceptOrderId = null): void
    {
        $requestedByProduct = [];
        $itemIndexesByProduct = [];

        foreach ($items as $index => $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);

            if ($productId <= 0 || $quantity <= 0) {
                continue;
            }

            $requestedByProduct[$productId] = ($requestedByProduct[$productId] ?? 0) + $quantity;
            $itemIndexesByProduct[$productId][] = $index;
        }

        if ($requestedByProduct === []) {
            return;
        }

        $products = Product::query()
            ->whereIn('id', array_keys($requestedByProduct))
            ->get(['id', 'name', 'stock'])
            ->keyBy('id');

        $alreadyOrderedByProduct = OrderItem::query()
            ->selectRaw('product_id, SUM(quantity) as ordered_quantity')
            ->whereIn('product_id', array_keys($requestedByProduct))
            ->whereHas('order', function ($query) use ($exceptOrderId): void {
                $query->whereNull('deleted_at')
                    ->where('status', '!=', 'cancelled');

                if ($exceptOrderId) {
                    $query->whereKeyNot($exceptOrderId);
                }
            })
            ->groupBy('product_id')
            ->pluck('ordered_quantity', 'product_id');

        $errors = [];

        foreach ($requestedByProduct as $productId => $requestedQuantity) {
            $product = $products->get($productId);

            if (! $product) {
                continue;
            }

            $alreadyOrderedQuantity = (int) ($alreadyOrderedByProduct[$productId] ?? 0);
            $availableStock = max((int) $product->stock - $alreadyOrderedQuantity, 0);

            if ($requestedQuantity <= $availableStock) {
                continue;
            }

            $message = "Requested quantity ({$requestedQuantity}) exceeds available stock ({$availableStock}) for {$product->name}.";

            foreach ($itemIndexesByProduct[$productId] as $itemIndex) {
                $errors["data.items.{$itemIndex}.quantity"] = $message;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
