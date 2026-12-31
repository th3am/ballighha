<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('openwa_session_id')->unique();
            $table->string('whatsapp_number', 20);
            $table->string('name', 50);
            $table->string('status', 30)->default('created');
            $table->string('phone', 30)->nullable();
            $table->string('push_name')->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'whatsapp_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_sessions');
    }
};
