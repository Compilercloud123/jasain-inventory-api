<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Schema\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('service_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->timestamp('booking_datetime');
            $table->integer('duration_minutes')->default(60);
            $table->text('notes')->nullable();
            $table->foreignId('staff_id')->nullable()->constrained('users')->onDelete('set null');
            $table->decimal('price', 10, 2);
            $table->string('payment_method')->default('cash');
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled', 'unavailable'])->default('pending');
            $table->timestamps();

            $table->index('booking_datetime');
            $table->index('status');
            $table->index(['tenant_id', 'booking_datetime']);
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
