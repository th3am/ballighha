<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MobilePushCampaign;
use App\Models\MobilePushDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobilePushController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'installation_id' => ['required', 'uuid'],
            'token' => ['required', 'string', 'min:20', 'max:4096', 'regex:/^[A-Za-z0-9_:.-]+$/'],
            'enabled' => ['required', 'boolean'],
            'app_version' => ['nullable', 'string', 'max:40'],
        ]);
        $hash = hash('sha256', $data['token']);
        DB::transaction(function () use ($request, $data, $hash) {
            // One FCM token belongs to one installation/account at a time.
            MobilePushDevice::where('token_hash', $hash)->where('installation_id', '!=', $data['installation_id'])->delete();
            MobilePushDevice::updateOrCreate(['installation_id' => $data['installation_id']], [
                'user_id' => $request->user()->id, 'token' => $data['token'], 'token_hash' => $hash,
                'enabled' => $data['enabled'], 'app_version' => $data['app_version'] ?? null, 'last_seen_at' => now(),
            ]);
        });
        return response()->json(['enabled' => (bool) $data['enabled']]);
    }

    public function disable(Request $request, string $installation)
    {
        MobilePushDevice::where('user_id', $request->user()->id)->where('installation_id', $installation)->update(['enabled' => false]);
        return response()->json(['enabled' => false]);
    }

    public function index(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $campaigns = MobilePushCampaign::latest()->paginate(20);
        $campaigns->getCollection()->transform(function ($campaign) {
            $campaign->counts = DB::table('mobile_push_deliveries')->where('campaign_id', $campaign->id)
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
            return $campaign;
        });
        return response()->json([
            'campaigns' => $campaigns,
            'enabled_devices' => MobilePushDevice::where('enabled', true)->where('last_seen_at', '>=', now()->subDays(90))->count(),
            'configured' => is_file((string) config('mobile_push.credentials')),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless(is_file((string) config('mobile_push.credentials')), 503, 'لم يتم إعداد خدمة الإشعارات على السيرفر.');
        $data = $request->validate(['title' => ['required', 'string', 'max:120'], 'body' => ['required', 'string', 'max:1000']]);
        abort_if(strlen(json_encode($data, JSON_UNESCAPED_UNICODE)) > 3500, 422, 'الإشعار أطول من الحد المتاح.');
        $campaign = MobilePushCampaign::enqueue($data + ['user_id' => $request->user()->id]);
        return response()->json(['campaign' => $campaign, 'message' => 'تمت إضافة الإشعار إلى قائمة الإرسال.'], 202);
    }

    public function cancel(Request $request, MobilePushCampaign $campaign)
    {
        abort_unless($request->user()->isAdmin(), 403);
        DB::transaction(function () use ($campaign) {
            $campaign->update(['status' => 'cancelled']);
            DB::table('mobile_push_deliveries')->where('campaign_id', $campaign->id)->where('status', 'pending')->update(['status' => 'cancelled']);
        });
        return response()->json(['message' => 'تم إلغاء الإرسال المتبقي.']);
    }
}
