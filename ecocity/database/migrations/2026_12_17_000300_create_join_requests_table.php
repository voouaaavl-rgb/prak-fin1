<?php

use Illuminate\Database\Migrations\Migration; // Migration — базовый класс миграции
use Illuminate\Database\Schema\Blueprint; // Blueprint — описание столбцов и индексов таблицы
use Illuminate\Support\Facades\DB; // DB — фасад для транзакций и SQL-запросов к базе данных
use Illuminate\Support\Facades\Schema; // Schema — фасад для создания и изменения таблиц

/** Миграция: заявки на вступление в команду */
return new class extends Migration
{
    /** Создание таблиц, индексов и ограничений. */
    public function up(): void
    {
        // Заявки на вступление в команду
        Schema::create('join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('message', 500)->nullable();
            $table->string('captain_comment', 500)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            // одна заявка «на рассмотрении» от пользователя в команду
            $table->unsignedBigInteger('pending_team_id')
                ->nullable()
                ->storedAs("IF(status = 'pending', team_id, NULL)");
            $table->timestamps();
            $table->unique(['user_id', 'pending_team_id']);
            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        DB::statement("ALTER TABLE join_requests ADD CONSTRAINT join_requests_status_check CHECK (status IN ('pending','approved','rejected','withdrawn','annulled'))");
    }

    /** Откат миграции: удаление созданного. */
    public function down(): void
    {
        Schema::dropIfExists('join_requests');
    }
};
