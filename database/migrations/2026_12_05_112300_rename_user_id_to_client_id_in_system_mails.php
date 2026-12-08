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
        $hasUserId = Schema::hasColumn('system_mails', 'user_id');
        $hasClientId = Schema::hasColumn('system_mails', 'client_id');

        // 2. Если уже есть client_id — пропускаем
        if ($hasClientId) {
            return;
        }

        // 1. Если есть user_id — переименовываем и меняем ключ
        if ($hasUserId) {
            // Снимаем старый внешний ключ user_id -> users
            $this->dropForeignIfExists('system_mails', 'user_id');

            Schema::table('system_mails', function (Blueprint $table) {
                $table->renameColumn('user_id', 'client_id');
            });

            Schema::table('system_mails', function (Blueprint $table) {
                $table->unsignedBigInteger('client_id')->nullable()->change();
            });

            Schema::table('system_mails', function (Blueprint $table) {
                $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            });

            return;
        }

        // 3. Нет ни user_id, ни client_id — создаём client_id
        Schema::table('system_mails', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->after('id');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

    }

    /**
     * Удаляет внешний ключ для указанной колонки таблицы, если он существует.
     */
    private function dropForeignIfExists(string $table, string $column): void
    {
        $constraint = DB::selectOne(
            "SELECT kcu.CONSTRAINT_NAME AS name
             FROM information_schema.KEY_COLUMN_USAGE kcu
             INNER JOIN information_schema.TABLE_CONSTRAINTS tc
                 ON tc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
                AND tc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
             WHERE kcu.TABLE_SCHEMA = DATABASE()
               AND kcu.TABLE_NAME = ?
               AND kcu.COLUMN_NAME = ?
               AND tc.CONSTRAINT_TYPE = 'FOREIGN KEY'
             LIMIT 1",
            [$table, $column]
        );

        if ($constraint && isset($constraint->name)) {
            Schema::table($table, function (Blueprint $table) use ($constraint) {
                $table->dropForeign($constraint->name);
            });
        }
    }
};
