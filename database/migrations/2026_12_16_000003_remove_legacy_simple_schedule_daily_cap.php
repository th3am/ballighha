<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('status_schedules')
            ->where('max_posts_per_day', 1)
            ->whereNull('starts_at')
            ->whereNull('ends_at')
            ->orderBy('id')
            ->chunkById(100, function ($schedules) {
                foreach ($schedules as $schedule) {
                    $rules = DB::table('status_schedule_rules')
                        ->where('status_schedule_id', $schedule->id)
                        ->get(['content_type', 'content_source', 'allow_fallback', 'prevent_repeat_days']);

                    if ($rules->count() !== 1) {
                        continue;
                    }

                    $rule = $rules->first();
                    if ($rule->content_type !== 'auto'
                        || $rule->content_source !== 'both'
                        || (bool) $rule->allow_fallback
                        || (int) $rule->prevent_repeat_days !== 0) {
                        continue;
                    }

                    DB::table('status_schedules')
                        ->where('id', $schedule->id)
                        ->update(['max_posts_per_day' => null]);
                }
            });
    }

    public function down(): void
    {
        // The previous cap cannot be distinguished from a user-selected cap after migration.
    }
};
