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
        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn('sameas_json');

            $table->string('color')->nullable();
            $table->string('country')->nullable();
            $table->string('tag_line')->nullable();
            $table->integer('sort')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->json('sameas_json')->nullable();
            $table->dropColumn('color');
            $table->dropColumn('country');
            $table->dropColumn('tag_line');
            $table->dropColumn('sort');
        });
    }
};
