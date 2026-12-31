<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('religious_sources', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            $table->string('provider', 40);
            $table->string('source_id', 80);
            $table->string('title');
            $table->longText('text');
            $table->string('grade', 120)->nullable();
            $table->text('attribution')->nullable();
            $table->text('reference')->nullable();
            $table->string('source_url', 500);
            $table->json('details')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at');
            $table->timestamps();

            $table->unique(['kind', 'provider', 'source_id']);
            $table->index(['kind', 'created_at']);
        });

        Schema::table('status_contents', function (Blueprint $table) {
            $table->foreignId('religious_source_id')->nullable()->constrained('religious_sources')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('status_contents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('religious_source_id');
        });
        Schema::dropIfExists('religious_sources');
    }
};
