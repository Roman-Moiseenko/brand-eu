<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products_sizes', function (Blueprint $table) {
            $table->index(
                ['product_id', 'is_active'],
                'idx_products_sizes_active'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products_sizes', function (Blueprint $table) {
            $table->dropIndex('idx_products_sizes_active');
        });
    }
};
