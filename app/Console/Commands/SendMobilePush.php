<?php

namespace App\Console\Commands;

use App\Models\MobilePushCampaign;
use App\Models\MobilePushDevice;
use App\Services\FcmService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendMobilePush extends Command
{
    protected $signature = 'mobile-push:send {--limit=100} {--check-auth}';
    protected $description = 'Process the persistent mobile notification outbox';

    public function handle(FcmService $fcm): int
    {
        if ($this->option('check-auth')) {
            try { $fcm->accessToken(); $this->info('Firebase authentication succeeded. No notification sent.'); return self::SUCCESS; }
            catch (Throwable $e) { $this->error('Firebase authentication failed. Check credentials and connectivity.'); return self::FAILURE; }
        }
        DB::table('mobile_push_deliveries')->where('status', 'sending')->where('attempts', '>=', 3)->where('claimed_at', '<', now()->subMinutes(5))
            ->update(['status' => 'failed', 'error_code' => 'worker_interrupted']);
        DB::table('mobile_push_deliveries')->where('status', 'sending')->where('attempts', '<', 3)->where('claimed_at', '<', now()->subMinutes(5))
            ->update(['status' => 'pending', 'next_attempt_at' => now()]);
        $rows = DB::table('mobile_push_deliveries')->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->orderBy('id')->limit(max(1, min(500, (int) $this->option('limit'))))->get();
        $started = microtime(true);
        foreach ($rows as $row) {
            if (microtime(true) - $started > 45) break;
            $campaign = MobilePushCampaign::find($row->campaign_id);
            $device = MobilePushDevice::find($row->device_id);
            if (!$campaign || !$device || !$device->enabled || $campaign->status === 'cancelled') {
                DB::table('mobile_push_deliveries')->where('id', $row->id)->update(['status' => 'cancelled']);
                continue;
            }
            if (!DB::table('mobile_push_deliveries')->where('id', $row->id)->where('status', 'pending')
                ->update(['status' => 'sending', 'claimed_at' => now(), 'attempts' => DB::raw('attempts + 1')])) continue;
            MobilePushCampaign::whereKey($campaign->id)->whereIn('status', ['queued', 'sending'])->update(['status' => 'sending']);
            if ($campaign->fresh()->status === 'cancelled') {
                DB::table('mobile_push_deliveries')->where('id', $row->id)->update(['status' => 'cancelled']);
                continue;
            }
            try {
                $result = $fcm->send($device->token, [
                    'title' => $campaign->title, 'body' => $campaign->body, 'kind' => $campaign->kind,
                    'campaign_id' => (string) $campaign->id,
                ] + ($campaign->data ?? []));
            } catch (Throwable $e) { $result = ['sent' => false, 'retry' => true, 'code' => 'transport_or_auth_error']; }
            $retry = !$result['sent'] && ($result['retry'] ?? false) && $row->attempts < 2;
            DB::table('mobile_push_deliveries')->where('id', $row->id)->update([
                'status' => $result['sent'] ? 'sent' : ($retry ? 'pending' : 'failed'),
                'error_code' => $result['code'] ?? null, 'updated_at' => now(),
                'next_attempt_at' => $retry ? now()->addMinutes(2 ** ($row->attempts + 1)) : null,
            ]);
            if (($result['code'] ?? null) === 'UNREGISTERED') $device->update(['enabled' => false]);
        }
        MobilePushCampaign::whereIn('status', ['queued', 'sending'])->each(function ($campaign) {
            $pending = DB::table('mobile_push_deliveries')->where('campaign_id', $campaign->id)->whereIn('status', ['pending', 'sending'])->exists();
            if (!$pending) $campaign->update(['status' => 'completed']);
        });
        return self::SUCCESS;
    }
}
