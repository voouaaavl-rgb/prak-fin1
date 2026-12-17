<?php

use Illuminate\Database\Migrations\Migration; // Migration — базовый класс миграции
use Illuminate\Database\Schema\Blueprint; // Blueprint — описание столбцов и индексов таблицы
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use Illuminate\Support\Facades\Schema; // Schema — фасад для создания и изменения таблиц

/** Миграция: пользователи, токены сброса пароля и сессии */
return new class extends Migration
{
    /** Создание таблиц, индексов и ограничений. */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->index();
            // email хранится в нижнем регистре; уникальность — на уровне БД
            $table->string('email')->unique();
            // телефон в нормализованном виде +7XXXXXXXXXX
            $table->string('phone', 12)->unique();
            $table->string('password');
            $table->string('role', 10)->default('user')->index();
            $table->boolean('is_blocked')->default(false)->index();
            $table->string('blocked_reason', 500)->nullable();
            $table->dateTime('blocked_at')->nullable();
            // пользователь из заявки волонтёра обязан сменить временный пароль
            $table->boolean('must_change_password')->default(false);
            $table->rememberToken();
            $table->timestamps();
            $table->index('created_at');
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('user','admin'))");

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /** Откат миграции: удаление созданного. */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
