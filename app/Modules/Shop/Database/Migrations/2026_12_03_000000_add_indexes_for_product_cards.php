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
        // photos: быстрый поиск фото по товару, модели, типу и сортировке.
        Schema::table('photos', function (Blueprint $table) {
            $table->index(
                ['imageable_id', 'model_type', 'type', 'sort'],
                'idx_photos_lookup'
            );
        });

        // product_prices: последняя/предыдущая цена по (product_id, type) с сортировкой по id.
        Schema::table('product_prices', function (Blueprint $table) {
            $table->index(
                ['product_id', 'type', 'id'],
                'idx_product_prices_lookup'
            );
        });

        // products_sizes: выборка активных размеров товара.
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
        Schema::table('photos', function (Blueprint $table) {
            $table->dropIndex('idx_photos_lookup');
        });

        Schema::table('product_prices', function (Blueprint $table) {
            $table->dropIndex('idx_product_prices_lookup');
        });

        Schema::table('products_sizes', function (Blueprint $table) {
            $table->dropIndex('idx_products_sizes_active');
        });
    }
};
