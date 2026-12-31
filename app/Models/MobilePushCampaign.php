<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MobilePushCampaign extends Model
{
    protected $guarded = [];
    protected $casts = ['data' => 'array'];

    public static function enqueue(array $attributes): self
    {
        return DB::transaction(function () use ($attributes) {
            $campaign = static::create($attributes);
            MobilePushDevice::where('enabled', true)->where('last_seen_at', '>=', now()->subDays(90))
                ->select('id')->chunkById(500, function ($devices) use ($campaign) {
                    DB::table('mobile_push_deliveries')->insert($devices->map(fn ($device) => [
                        'campaign_id' => $campaign->id, 'device_id' => $device->id,
                        'status' => 'pending', 'attempts' => 0, 'created_at' => now(), 'updated_at' => now(),
                    ])->all());
                });
            return $campaign;
        });
    }
}
