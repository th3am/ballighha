<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_sessions', function (Blueprint $table) {
            $table->string('gateway_session_id', 40)->nullable();
        });
        DB::table('whatsapp_sessions')->select('id', 'openwa_session_id')->orderBy('id')
            ->chunk(100, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('whatsapp_sessions')->where('id', $row->id)
                        ->update(['gateway_session_id' => $row->openwa_session_id]);
                }
            });
        Schema::table('whatsapp_sessions', function (Blueprint $table) {
            $table->dropUnique('whatsapp_sessions_openwa_session_id_unique');
            $table->dropColumn('openwa_session_id');
            $table->unique('gateway_session_id');
        });

        // Existing credentials belong to a different engine and cannot be reused.
        DB::table('whatsapp_sessions')->update(['status' => 'disconnected']);
    }

    public function down(): void
    {
        throw new \RuntimeException('Gateway credential migration cannot be rolled back automatically.');
    }
};
