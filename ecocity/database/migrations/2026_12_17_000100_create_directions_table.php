<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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

    public function down(): void
    {
        Schema::dropIfExists('directions');
    }
};
