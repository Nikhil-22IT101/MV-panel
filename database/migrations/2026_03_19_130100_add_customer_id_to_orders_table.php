<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'customer_id')) {
                $table->foreignId('customer_id')->nullable()->after('user_id')->constrained('customers')->nullOnDelete();
            }
        });

        if (
            Schema::hasTable('orders') &&
            Schema::hasTable('users') &&
            Schema::hasTable('customers') &&
            Schema::hasColumn('orders', 'user_id') &&
            Schema::hasColumn('orders', 'customer_id')
        ) {
            $orders = DB::table('orders')
                ->whereNull('customer_id')
                ->whereNotNull('user_id')
                ->select('id', 'user_id')
                ->get();

            foreach ($orders as $order) {
                $email = DB::table('users')->where('id', $order->user_id)->value('email');

                if (! $email) {
                    continue;
                }

                $customerId = DB::table('customers')->where('email', $email)->value('id');

                if ($customerId) {
                    DB::table('orders')->where('id', $order->id)->update(['customer_id' => $customerId]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'customer_id')) {
                $table->dropConstrainedForeignId('customer_id');
            }
        });
    }
};
