<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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

    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
    }
};
