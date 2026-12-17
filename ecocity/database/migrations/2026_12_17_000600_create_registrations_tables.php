<?php

use Illuminate\Database\Migrations\Migration; // Migration — базовый класс миграции
use Illuminate\Database\Schema\Blueprint; // Blueprint — описание столбцов и индексов таблицы
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use Illuminate\Support\Facades\Schema; // Schema — фасад для создания и изменения таблиц

/** Миграция: регистрации команд на мероприятия и снимки состава с отметками присутствия */
return new class extends Migration
{
    /** Создание таблиц, индексов и ограничений. */
    public function up(): void
    {
        // Регистрации команд на мероприятия
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('status', 30);
            // учитываемый размер команды (для листа ожидания и отчётов)
            $table->unsignedSmallInteger('team_size');
            // момент постановки в лист ожидания — порядок FIFO
            $table->dateTime('waitlisted_at', 6)->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->string('end_reason', 1000)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            // не более одной действующей регистрации команды на мероприятие
            $table->unsignedBigInteger('active_team_id')
                ->nullable()
                ->storedAs("IF(status IN ('confirmed','waitlisted'), team_id, NULL)");
            $table->timestamps();

            $table->unique(['event_id', 'active_team_id']);
            $table->index(['event_id', 'status']);
            $table->index(['team_id', 'status']);
            $table->index('waitlisted_at');
        });

        DB::statement("ALTER TABLE registrations ADD CONSTRAINT registrations_status_check CHECK (status IN ('confirmed','waitlisted','cancelled_by_team','excluded_by_admin','cancelled_by_event','waitlist_expired'))");
        DB::statement('ALTER TABLE registrations ADD CONSTRAINT registrations_team_size_check CHECK (team_size > 0)');

        // Состав (снимок) регистрации и отметки присутствия
        Schema::create('registration_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->boolean('attended')->nullable();
            $table->dateTime('attendance_marked_at')->nullable();
            $table->timestamps();

            $table->unique(['registration_id', 'user_id']);
        });
    }

    /** Откат миграции: удаление созданного. */
    public function down(): void
    {
        Schema::dropIfExists('registration_members');
        Schema::dropIfExists('registrations');
    }
};
