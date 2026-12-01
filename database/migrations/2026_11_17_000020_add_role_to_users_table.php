<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('email');
            $table->string('phone', 20)->nullable()->after('role');
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('tags');
        });

        // slot yang dibatalkan boleh dipesan lagi, jadi pengecekan bentrok dilakukan di aplikasi
        Schema::table('bookings', function (Blueprint $table) {
            $table->index('shop_id');
            $table->dropUnique(['shop_id', 'date', 'time']);
            $table->index(['shop_id', 'date', 'time']);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'phone']));
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn('is_active'));
    }
};
