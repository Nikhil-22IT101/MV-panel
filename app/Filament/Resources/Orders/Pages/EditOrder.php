<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\Payment;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function beforeSave(): void
    {
        $state = $this->form->getRawState();

        OrderResource::validateItemsStock($state['items'] ?? [], $this->record?->getKey());
    }

    protected function afterSave(): void
    {
        $order = $this->record;

        if (! $order) {
            return;
        }

        $payment = Payment::query()->firstOrCreate(
            ['order_id' => $order->id],
            [
                'payment_method' => 'pending',
                'transaction_id' => 'AUTO-ORD-' . $order->id,
            ],
        );

        if (str_starts_with((string) $payment->transaction_id, 'AUTO-ORD-')) {
            $payment->update([
                'amount' => (float) $order->total_amount,
                'status' => match ($order->status) {
                    'completed', 'paid' => 'success',
                    'cancelled' => 'failed',
                    default => 'pending',
                },
            ]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewPayment')
                ->label('View Screenshot')
                ->icon('heroicon-o-eye')
                ->modalHeading('Order Screenshot')
                ->modalContent(function (Order $record) {
                    return view('filament.modals.view-payment', ['order' => $record]);
                })
                ->modal(),
            DeleteAction::make(),
        ];
    }
}
