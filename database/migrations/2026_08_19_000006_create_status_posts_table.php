<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('status_schedule_id')->nullable()->constrained('status_schedules')->nullOnDelete();
            $table->foreignId('status_schedule_rule_id')->nullable()->constrained('status_schedule_rules')->nullOnDelete();
            $table->foreignId('status_content_id')->nullable()->constrained('status_contents')->nullOnDelete();
            $table->string('type', 20);
            $table->timestamp('scheduled_for');
            $table->timestamp('published_at')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('gateway_status_id')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->text('error')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();

            $table->unique(['status_schedule_rule_id', 'scheduled_for'], 'status_posts_rule_scheduled_unique');
            $table->index(['user_id', 'status', 'scheduled_for']);
            $table->index(['whatsapp_session_id', 'status', 'scheduled_for']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_posts');
    }
};
