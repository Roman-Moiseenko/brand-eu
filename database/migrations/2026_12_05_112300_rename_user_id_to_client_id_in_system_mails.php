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
        // Снимаем старый внешний ключ user_id -> users (если он существует в реальной БД)
        $this->dropForeignIfExists('system_mails', 'user_id');

        // Переименовываем колонку
        Schema::table('system_mails', function (Blueprint $table) {
            $table->renameColumn('user_id', 'client_id');
        });

        // Приводим тип к unsignedBigInteger для совместимости с clients.id
        Schema::table('system_mails', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->change();
        });

        // Новый внешний ключ client_id -> clients
        Schema::table('system_mails', function (Blueprint $table) {
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropForeignIfExists('system_mails', 'client_id');

        Schema::table('system_mails', function (Blueprint $table) {
            $table->renameColumn('client_id', 'user_id');
        });

        Schema::table('system_mails', function (Blueprint $table) {
            $table->integer('user_id')->nullable(false)->change();
        });

        Schema::table('system_mails', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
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
