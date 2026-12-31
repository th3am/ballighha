<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('status_category_id')->nullable()->constrained('status_categories')->nullOnDelete();
            $table->string('visibility', 20)->default('private');
            $table->string('type', 20);
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->text('caption')->nullable();
            $table->string('file_path')->nullable();
            $table->text('file_url')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['visibility', 'type', 'is_active']);
            $table->index(['user_id', 'type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_contents');
    }
};
