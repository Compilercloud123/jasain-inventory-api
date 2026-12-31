<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Schema\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('service_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained()->onDelete('set null');
            $table->integer('available_quantity')->default(0);
            $table->integer('minimum_stock')->default(5);
            $table->timestamp('available_from')->nullable();
            $table->timestamp('available_to')->nullable();
            $table->string('unit')->default('unit');
            $table->decimal('price_per_unit', 10, 2);
            $table->timestamps();

            $table->index(['tenant_id', 'service_id']);
            $table->index('available_quantity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
