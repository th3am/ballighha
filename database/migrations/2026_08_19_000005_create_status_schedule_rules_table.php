<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_schedule_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_schedule_id')->constrained('status_schedules')->cascadeOnDelete();
            $table->foreignId('status_category_id')->nullable()->constrained('status_categories')->nullOnDelete();
            $table->string('name')->nullable();
            $table->json('days');
            $table->time('time');
            $table->string('content_type', 20)->default('auto');
            $table->string('selection_mode', 20)->default('random');
            $table->string('content_source', 20)->default('both');
            $table->json('content_ids')->nullable();
            $table->boolean('allow_fallback')->default(true);
            $table->unsignedSmallInteger('prevent_repeat_days')->default(7);
            $table->boolean('is_active')->default(true);
            $table->foreignId('last_content_id')->nullable()->constrained('status_contents')->nullOnDelete();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();

            $table->index(['status_schedule_id', 'is_active']);
            $table->index(['time', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_schedule_rules');
    }
};
