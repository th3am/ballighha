<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_session_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('timezone', 80)->default('Africa/Cairo');
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedSmallInteger('max_posts_per_day')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
            $table->index(['whatsapp_session_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_schedules');
    }
};
