<?php

use Illuminate\Database\Migrations\Migration; // Migration — базовый класс миграции
use Illuminate\Database\Schema\Blueprint; // Blueprint — описание столбцов и индексов таблицы
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use Illuminate\Support\Facades\Schema; // Schema — фасад для создания и изменения таблиц

/** Миграция: мероприятия и история их статусов; CHECK-ограничения дат и лимита */
return new class extends Migration
{
    /** Создание таблиц, индексов и ограничений. */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('direction_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('address', 255);
            $table->unsignedInteger('max_participants');
            $table->dateTime('registration_starts_at');
            $table->dateTime('registration_ends_at');
            $table->string('status', 20)->default('draft');
            $table->string('cancel_reason', 1000)->nullable();
            // базовое имя файлов изображения (…-thumb.webp / …-full.webp)
            $table->string('image', 100)->nullable();
            // версия записи для оптимистической блокировки
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index('starts_at');
            $table->index('registration_ends_at');
            $table->index('title');
        });

        DB::statement("ALTER TABLE events ADD CONSTRAINT events_status_check CHECK (status IN ('draft','open','closed','completed','cancelled'))");
        DB::statement('ALTER TABLE events ADD CONSTRAINT events_max_participants_check CHECK (max_participants > 0)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT events_dates_check CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT events_registration_dates_check CHECK (registration_ends_at >= registration_starts_at)');

        // История смены статусов (user_id = NULL — «Система»)
        Schema::create('event_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('comment', 1000)->nullable();
            $table->dateTime('created_at')->index();
        });
    }

    /** Откат миграции: удаление созданного. */
    public function down(): void
    {
        Schema::dropIfExists('event_status_histories');
        Schema::dropIfExists('events');
    }
};
