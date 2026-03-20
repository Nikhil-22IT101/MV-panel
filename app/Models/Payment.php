<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'payment_method',
        'transaction_id',
        'amount',
        'status',
        'screenshot',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public static function syncMissingFromOrders(): void
    {
        Order::query()
            ->whereNull('deleted_at')
            ->whereDoesntHave('payments')
            ->get(['id', 'total_amount', 'status'])
            ->each(function (Order $order): void {
                static::query()->create([
                    'order_id' => $order->id,
                    'payment_method' => 'pending',
                    'transaction_id' => 'AUTO-ORD-' . $order->id,
                    'amount' => (float) $order->total_amount,
                    'status' => static::mapStatusFromOrder($order->status),
                ]);
            });
    }

    protected static function mapStatusFromOrder(string $orderStatus): string
    {
        return match ($orderStatus) {
            'completed', 'paid' => 'success',
            'cancelled' => 'failed',
            default => 'pending',
        };
    }
}
