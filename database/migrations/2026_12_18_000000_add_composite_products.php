<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('product_type', 16)->default('simple')->index();
            $table->string('sales_unit', 64)->nullable();
            $table->decimal('quantity_step', 18, 6)->default(1);
        });
        Schema::create('product_package_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('package_product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('component_product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('consumption', 18, 6);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['package_product_id', 'component_product_id'], 'product_package_component_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_package_items');
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['product_type', 'sales_unit', 'quantity_step']));
    }
};
