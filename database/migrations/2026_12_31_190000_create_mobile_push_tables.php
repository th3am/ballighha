<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mobile_push_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('installation_id')->unique();
            $table->char('token_hash', 64)->unique();
            $table->text('token');
            $table->boolean('enabled')->default(false)->index();
            $table->string('app_version', 40)->nullable();
            $table->timestamp('last_seen_at');
            $table->timestamps();
        });
        Schema::create('mobile_push_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id')->nullable()->unique();
            $table->string('kind', 20)->default('announcement');
            $table->string('title', 120);
            $table->text('body');
            $table->json('data')->nullable();
            $table->string('status', 30)->default('queued')->index();
            $table->timestamps();
        });
        Schema::create('mobile_push_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('mobile_push_campaigns')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('mobile_push_devices')->cascadeOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('error_code', 80)->nullable();
            $table->timestamp('next_attempt_at')->nullable()->index();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_push_deliveries');
        Schema::dropIfExists('mobile_push_campaigns');
        Schema::dropIfExists('mobile_push_devices');
    }
};
