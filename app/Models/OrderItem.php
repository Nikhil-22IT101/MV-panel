<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'quantity',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (OrderItem $item): void {
            $productId = (int) ($item->product_id ?? 0);
            $quantity = (int) ($item->quantity ?? 0);

            if ($productId <= 0 || $quantity <= 0) {
                return;
            }

            $order = $item->order_id ? Order::query()->find($item->order_id) : null;

            if ($order && $order->status === 'cancelled') {
                return;
            }

            $product = Product::query()->find($productId);

            if (! $product) {
                return;
            }

            $alreadyReserved = static::query()
                ->where('product_id', $productId)
                ->when($item->exists, fn ($query) => $query->whereKeyNot($item->getKey()))
                ->whereHas('order', fn ($query) => $query->where('status', '!=', 'cancelled'))
                ->sum('quantity');

            $available = max((int) $product->stock - (int) $alreadyReserved, 0);

            if ($quantity <= $available) {
                return;
            }

            throw ValidationException::withMessages([
                'data.items' => "Requested quantity ({$quantity}) exceeds available stock ({$available}) for {$product->name}.",
            ]);
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
