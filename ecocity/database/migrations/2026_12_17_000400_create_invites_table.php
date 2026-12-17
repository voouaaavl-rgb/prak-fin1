<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // хранится только SHA-256 от токена
            $table->char('token_hash', 64)->unique();
            $table->dateTime('expires_at')->index();
            $table->unsignedSmallInteger('max_uses');
            $table->unsignedSmallInteger('uses')->default(0);
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE invites ADD CONSTRAINT invites_uses_check CHECK (uses <= max_uses AND max_uses > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('invites');
    }
};
