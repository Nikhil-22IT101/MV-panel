<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Payment;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected function beforeCreate(): void
    {
        $state = $this->form->getRawState();

        OrderResource::validateItemsStock($state['items'] ?? []);
    }

    protected function afterCreate(): void
    {
        $order = $this->record;

        if (! $order) {
            return;
        }

        Payment::query()->firstOrCreate(
            ['order_id' => $order->id],
            [
                'payment_method' => 'pending',
                'transaction_id' => 'AUTO-ORD-' . $order->id,
                'amount' => (float) $order->total_amount,
                'status' => match ($order->status) {
                    'completed', 'paid' => 'success',
                    'cancelled' => 'failed',
                    default => 'pending',
                },
            ],
        );
    }
}
