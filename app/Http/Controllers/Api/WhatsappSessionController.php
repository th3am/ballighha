<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StatusPost;
use App\Models\StatusContent;
use App\Models\WhatsappSession;
use App\Services\WhatsappGatewayClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class WhatsappSessionController extends Controller
{
    public function __construct(private readonly WhatsappGatewayClient $gateway)
    {
        $this->middleware(function (Request $request, callable $next) {
            $session = $request->route('whatsappSession');
            abort_if($session instanceof WhatsappSession && $session->user_id !== $request->user()?->id, 404);
            return $next($request);
        });
    }

    public function index(Request $request): JsonResponse
    {
        $sessions = $request->user()->whatsappSessions()->latest()->get();
        foreach ($sessions as $session) {
            try {
                $response = $this->gateway->get("sessions/{$session->gateway_session_id}");
                if ($response->successful()) $this->syncSession($session, $response->json());
            } catch (ConnectionException) {
                // Keep local records visible while the gateway restarts.
            }
        }
        return response()->json(['sessions' => $sessions]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['whatsapp_number' => ['required', 'string', 'max:20']]);
        $number = $this->normalizePhoneNumber($data['whatsapp_number']);
        $this->ensureValidPhoneNumber($number);
        if ($request->user()->whatsappSessions()->where('whatsapp_number', $number)->exists()) {
            throw ValidationException::withMessages(['whatsapp_number' => ['This number already exists in your account.']]);
        }
        $max = (int) config('services.whatsapp_gateway.max_sessions_per_user', 3);
        if ($request->user()->whatsappSessions()->count() >= $max) {
            return response()->json(['message' => "You can add up to {$max} WhatsApp sessions only."], 422);
        }
        return $this->proxy(function () use ($request, $number) {
            $id = 'u'.$request->user()->id.'-'.$number;
            $response = $this->gateway->post('sessions', ['id' => $id]);
            if (!$response->successful()) return $response;
            $summary = $response->json('session') ?? [];
            $session = $request->user()->whatsappSessions()->create([
                'gateway_session_id' => $summary['id'] ?? $id,
                'whatsapp_number' => $number, 'name' => $number, 'status' => 'created',
            ]);
            $this->syncSession($session, $summary);
            return response()->json(['session' => $session, 'gateway' => $summary], 201);
        });
    }

    public function show(WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->proxy(function () use ($whatsappSession) {
            $response = $this->gateway->get("sessions/{$whatsappSession->gateway_session_id}");
            if ($response->successful()) $this->syncSession($whatsappSession, $response->json());
            return $response;
        });
    }

    public function info(WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->proxy(fn () => $this->gateway->get("sessions/{$whatsappSession->gateway_session_id}/info"));
    }

    public function statuses(WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->proxy(fn () => $this->gateway->get("sessions/{$whatsappSession->gateway_session_id}/statuses"));
    }

    public function allStatuses(WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->proxy(fn () => $this->gateway->get("sessions/{$whatsappSession->gateway_session_id}/statuses/all"));
    }

    public function start(WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->proxy(function () use ($whatsappSession) {
            $id = $whatsappSession->gateway_session_id;
            $state = $this->gateway->get("sessions/{$id}");
            if ($state->status() === 404) {
                $created = $this->gateway->post('sessions', ['id' => $id]);
                return $created->successful()
                    ? response()->json($created->json('session') ?? [], 202) : $created;
            }
            if (!$state->successful() || $state->json('connection') === 'open') return $state;
            $response = $this->gateway->post("sessions/{$id}/connect");
            if ($response->successful()) $this->syncSession($whatsappSession, $response->json('state'));
            return $response;
        });
    }

    public function qrCode(Request $request, WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->proxy(function () use ($whatsappSession) {
            $id = $whatsappSession->gateway_session_id;
            $state = $this->gateway->get("sessions/{$id}");
            if ($state->status() === 404) {
                $created = $this->gateway->post('sessions', ['id' => $id]);
                if (!$created->successful()) return $created;
            } elseif (!$state->successful()) return $state;
            elseif ($state->json('connection') === 'open') {
                $this->syncSession($whatsappSession, $state->json());
                return response()->json(['message' => 'This session is already linked.', 'session' => $whatsappSession], 409);
            }
            $qr = $this->gateway->get("sessions/{$id}/qr");
            if (!$qr->successful()) return $qr;
            return $qr->json('qr') ? response()->json($qr->json())
                : response()->json(['message' => 'QR code is not ready yet.', 'retry_after' => 3], 202);
        });
    }

    public function pairingCode(Request $request, WhatsappSession $whatsappSession): JsonResponse
    {
        $data = $request->validate(['phoneNumber' => ['nullable', 'string'], 'phone_number' => ['nullable', 'string']]);
        $number = $this->normalizePhoneNumber($data['phoneNumber'] ?? $data['phone_number'] ?? $whatsappSession->whatsapp_number);
        $this->ensureValidPhoneNumber($number);
        return $this->proxy(function () use ($whatsappSession, $number) {
            $id = $whatsappSession->gateway_session_id;
            $state = $this->gateway->get("sessions/{$id}");
            if ($state->status() === 404) {
                $created = $this->gateway->post('sessions', ['id' => $id]);
                if (!$created->successful()) return $created;
            } elseif (!$state->successful()) return $state;
            return $this->gateway->post("sessions/{$id}/pair", ['phoneNumber' => $number]);
        });
    }

    public function stop(WhatsappSession $whatsappSession): JsonResponse
    {
        return response()->json(['message' => 'This gateway keeps linked sessions connected. Use logout to unlink.'], 409);
    }

    public function kill(WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->stop($whatsappSession);
    }

    public function logout(WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->proxy(function () use ($whatsappSession) {
            $response = $this->gateway->post("sessions/{$whatsappSession->gateway_session_id}/logout");
            if ($response->successful()) $whatsappSession->update(['status' => 'disconnected', 'connected_at' => null]);
            return $response;
        });
    }

    public function destroy(WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->proxy(function () use ($whatsappSession) {
            $response = $this->gateway->delete("sessions/{$whatsappSession->gateway_session_id}");
            if ($response->successful() || ($response->status() === 404 && $response->json('error.code') === 'session_not_found')) {
                $whatsappSession->delete();
                return response()->json(['ok' => true, 'message' => 'تم حذف الرقم وجلسة الخدمة.']);
            }
            return $response;
        });
    }

    public function sendTextStatus(Request $request, WhatsappSession $whatsappSession): JsonResponse
    {
        $payload = $request->validate([
            'text' => ['required', 'string', 'max:700'],
            'font' => ['nullable', 'integer', 'between:0,5'],
            'backgroundColor' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'audience' => ['nullable', 'in:privacy,contacts,all-known'],
            'recipients' => ['nullable', 'array'], 'recipients.*' => ['string'],
        ]);
        $payload['audience'] ??= 'privacy';
        return $this->publish($whatsappSession, 'text', $payload);
    }

    public function sendImageStatus(Request $request, WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->publishMedia($request, $whatsappSession, 'image');
    }

    public function sendVideoStatus(Request $request, WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->publishMedia($request, $whatsappSession, 'video');
    }

    public function sendVoiceStatus(Request $request, WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->publishMedia($request, $whatsappSession, 'audio');
    }

    public function sendTestMediaStatus(Request $request, WhatsappSession $whatsappSession, StatusContentController $contents): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:image,video,audio'],
            'caption' => ['nullable', 'string', 'max:1024'],
            'backgroundColor' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $type = $data['type'];
        $media = $contents->prepareTemporaryMedia($request, $type);

        try {
            $body = [
                $type => ['url' => $media['file_url']],
                'mimetype' => $media['mime_type'],
                'audience' => 'privacy',
            ];
            if ($type === 'audio') {
                $body['backgroundColor'] = $data['backgroundColor'] ?? '#1B4332';
                $body['seconds'] = $media['metadata']['seconds'];
            } elseif (!empty($data['caption'])) {
                $body['caption'] = $data['caption'];
            }

            return $this->publish($whatsappSession, $type === 'audio' ? 'voice' : $type, $body, $type);
        } finally {
            Storage::disk('public')->delete($media['file_path']);
        }
    }

    private function publishMedia(Request $request, WhatsappSession $session, string $type): JsonResponse
    {
        $payload = $request->validate([
            'content_id' => ['required', 'integer'],
            'caption' => ['nullable', 'string', 'max:1024'],
            'audience' => ['nullable', 'in:privacy,contacts,all-known'],
            'backgroundColor' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $content = StatusContent::query()
            ->availableForUser($request->user())
            ->where('type', $type)
            ->whereNotNull('file_path')
            ->findOrFail($payload['content_id']);

        $body = [
            $type => ['url' => $content->file_url],
            'mimetype' => $content->mime_type,
            'audience' => $payload['audience'] ?? 'privacy',
        ];
        if ($type !== StatusContent::TYPE_AUDIO && ($payload['caption'] ?? $content->caption)) {
            $body['caption'] = $payload['caption'] ?? $content->caption;
        }
        if ($type === StatusContent::TYPE_AUDIO) {
            $body['backgroundColor'] = $payload['backgroundColor']
                ?? $content->metadata['backgroundColor']
                ?? '#1B4332';
            if (isset($content->metadata['seconds'])) {
                $body['seconds'] = (int) $content->metadata['seconds'];
            }
        }

        return $this->publish($session, $type === StatusContent::TYPE_AUDIO ? 'voice' : $type, $body, $type);
    }

    public function stories(WhatsappSession $whatsappSession): JsonResponse
    {
        return $this->statuses($whatsappSession);
    }

    public function deleteStatus(WhatsappSession $whatsappSession, string $status): JsonResponse
    {
        return $this->proxy(fn () => $this->gateway->delete(
            "sessions/{$whatsappSession->gateway_session_id}/statuses/".rawurlencode($status)
        ));
    }

    private function publish(WhatsappSession $session, string $type, array $payload, ?string $recordType = null): JsonResponse
    {
        return $this->proxy(function () use ($session, $type, $payload, $recordType) {
            $response = $this->gateway->postStatus("sessions/{$session->gateway_session_id}/status/{$type}", $payload);
            if ($response->successful()) {
                $body = $response->json() ?? [];
                StatusPost::query()->create([
                    'user_id' => $session->user_id, 'whatsapp_session_id' => $session->id,
                    'type' => $recordType ?? $type, 'scheduled_for' => now(), 'published_at' => now(),
                    'status' => StatusPost::STATUS_PUBLISHED,
                    'gateway_status_id' => $body['messageId'] ?? null,
                    'request_payload' => $payload, 'response_payload' => $body, 'attempts' => 1,
                ]);
            }
            return $response;
        });
    }

    private function proxy(callable $callback): JsonResponse
    {
        try {
            $result = $callback();
        } catch (ConnectionException $exception) {
            return response()->json(['message' => 'WhatsApp gateway is not reachable.', 'error' => $exception->getMessage()], 503);
        }
        if ($result instanceof JsonResponse) return $result;
        if ($result instanceof Response) return response()->json($result->json() ?? [], $result->status());
        return response()->json($result);
    }

    private function syncSession(WhatsappSession $session, ?array $payload): void
    {
        if (!$payload) return;
        $connection = $payload['connection'] ?? null;
        $session->fill([
            'status' => $connection === 'open' ? 'ready' : ($connection ?? $session->status),
            'phone' => $payload['me']['id'] ?? $session->phone,
            'push_name' => $payload['me']['name'] ?? $session->push_name,
            'connected_at' => $connection === 'open' ? ($session->connected_at ?? now()) : $session->connected_at,
            'last_active_at' => $connection === 'open' ? now() : $session->last_active_at,
        ])->save();
    }

    private function normalizePhoneNumber(string $number): string
    {
        return preg_replace('/\D+/', '', $number) ?? '';
    }

    private function ensureValidPhoneNumber(string $number): void
    {
        if (!preg_match('/^[0-9]{6,15}$/', $number)) {
            throw ValidationException::withMessages(['whatsapp_number' => ['Use 6 to 15 digits in international format.']]);
        }
    }
}
