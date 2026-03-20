<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminStatsOverview extends StatsOverviewWidget
{
    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 2;
    }

    protected function getStats(): array
    {
        $totalOrders = Order::count();
        $totalSales = (float) Order::sum('total_amount');
        $totalCustomers = Customer::count();
        $totalProducts = Product::count();

        return [
            Stat::make('Total Orders', number_format($totalOrders))
                ->description('All recorded orders')
                ->color('primary'),
            Stat::make('Total Sales', '₹ ' . number_format($totalSales, 2))
                ->description('Sum of order amounts')
                ->color('success'),
            Stat::make('Total Customers', number_format($totalCustomers))
                ->description('Registered customers')
                ->color('info'),
            Stat::make('Total Products', number_format($totalProducts))
                ->description('Active catalog items')
                ->color('warning'),
        ];
    }
}
