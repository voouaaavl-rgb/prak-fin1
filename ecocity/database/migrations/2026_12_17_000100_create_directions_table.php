<?php

use Illuminate\Database\Migrations\Migration; // Migration — базовый класс миграции
use Illuminate\Database\Schema\Blueprint; // Blueprint — описание столбцов и индексов таблицы
use Illuminate\Support\Facades\Schema; // Schema — фасад для создания и изменения таблиц

/** Миграция: справочник направлений деятельности */
return new class extends Migration
{
    /** Создание таблиц, индексов и ограничений. */
    public function up(): void
    {
        // Справочник направлений экологической деятельности
        Schema::create('directions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 60)->unique();
            $table->string('description', 500);
            // изображение-заглушка для мероприятий без картинки (public/images/...)
            $table->string('placeholder', 100);
            $table->string('icon', 50);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    /** Откат миграции: удаление созданного. */
    public function down(): void
    {
        Schema::dropIfExists('directions');
    }
};
