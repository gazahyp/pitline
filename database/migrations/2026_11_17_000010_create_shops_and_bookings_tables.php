<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('area');
            $table->string('address');
            $table->decimal('rating', 2, 1);
            $table->unsignedInteger('reviews');
            $table->decimal('distance_km', 4, 1);
            $table->string('hours');
            $table->string('image');
            $table->json('tags');
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('time', 5);
            $table->json('services');
            $table->unsignedInteger('total');
            $table->string('motor');
            $table->string('plate', 15);
            $table->string('status')->default('confirmed');
            $table->timestamps();
            $table->unique(['shop_id', 'date', 'time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('shops');
    }
};
