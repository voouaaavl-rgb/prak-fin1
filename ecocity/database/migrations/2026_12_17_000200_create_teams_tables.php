<?php

use Illuminate\Database\Migrations\Migration; // Migration — базовый класс миграции
use Illuminate\Database\Schema\Blueprint; // Blueprint — описание столбцов и индексов таблицы
use Illuminate\Support\Facades\Schema; // Schema — фасад для создания и изменения таблиц

/** Миграция: команды и их участники; уникальность названия и одного членства через генерируемые столбцы */
return new class extends Migration
{
    /** Создание таблиц, индексов и ограничений. */
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->index();
            $table->text('description')->nullable();
            $table->dateTime('disbanded_at')->nullable()->index();
            // Ключ уникальности названия: нижний регистр, схлопнутые пробелы,
            // NULL для расформированных команд (уникальный индекс пропускает NULL).
            // Так в MySQL эмулируется частичный уникальный индекс.
            $table->string('active_name_key', 50)
                ->nullable()
                ->storedAs("IF(disbanded_at IS NULL, LOWER(TRIM(REGEXP_REPLACE(name, '[[:space:]]+', ' '))), NULL)")
                ->unique();
            $table->timestamps();
        });

        // История членства: записи не удаляются, а закрываются датой и причиной
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->boolean('is_captain')->default(false);
            $table->dateTime('joined_at');
            $table->dateTime('left_at')->nullable();
            $table->string('end_reason', 30)->nullable();
            // не более одного активного членства пользователя
            $table->unsignedBigInteger('active_user_id')
                ->nullable()
                ->storedAs('IF(left_at IS NULL, user_id, NULL)')
                ->unique();
            // не более одного капитана в команде
            $table->unsignedBigInteger('active_captain_team_id')
                ->nullable()
                ->storedAs('IF(left_at IS NULL AND is_captain = 1, team_id, NULL)')
                ->unique();
            $table->timestamps();
            $table->index(['team_id', 'left_at']);
        });
    }

    /** Откат миграции: удаление созданного. */
    public function down(): void
    {
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
    }
};
