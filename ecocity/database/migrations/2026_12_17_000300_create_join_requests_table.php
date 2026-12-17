<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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

    public function down(): void
    {
        Schema::dropIfExists('join_requests');
    }
};
