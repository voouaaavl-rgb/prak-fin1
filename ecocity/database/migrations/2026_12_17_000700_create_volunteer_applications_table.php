<?php

use Illuminate\Database\Migrations\Migration; // Migration — базовый класс миграции
use Illuminate\Database\Schema\Blueprint; // Blueprint — описание столбцов и индексов таблицы
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use Illuminate\Support\Facades\Schema; // Schema — фасад для создания и изменения таблиц

/** Миграция: заявки волонтёров с сайта */
return new class extends Migration
{
    /** Создание таблиц, индексов и ограничений. */
    public function up(): void
    {
        // Предварительные заявки волонтёров с публичной формы /volunteer
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->string('email')->index();
            $table->string('phone', 12);
            $table->string('participation', 20);
            $table->string('team_name', 50)->nullable();
            $table->foreignId('direction_id')->constrained()->restrictOnDelete();
            $table->json('time_slots');
            $table->text('comment')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('reject_reason', 1000)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            // пользователь, созданный при одобрении
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('full_name');
        });

        DB::statement("ALTER TABLE volunteer_applications ADD CONSTRAINT volunteer_applications_status_check CHECK (status IN ('pending','approved','rejected'))");
        DB::statement("ALTER TABLE volunteer_applications ADD CONSTRAINT volunteer_applications_participation_check CHECK (participation IN ('individual','team'))");
    }

    /** Откат миграции: удаление созданного. */
    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
    }
};
