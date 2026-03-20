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
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'is_admin')) {
            $users = DB::table('users')
                ->where('is_admin', false)
                ->select('name', 'email', 'phone', 'address', 'email_verified_at', 'password', 'created_at', 'updated_at')
                ->get();

            foreach ($users as $user) {
                DB::table('customers')->updateOrInsert(
                    ['email' => $user->email],
                    [
                        'name' => $user->name,
                        'phone' => $user->phone,
                        'address' => $user->address,
                        'email_verified_at' => $user->email_verified_at,
                        'password' => $user->password,
                        'created_at' => $user->created_at,
                        'updated_at' => $user->updated_at,
                    ],
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
