<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StatusPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StatusPostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in([
                StatusPost::STATUS_PENDING,
                StatusPost::STATUS_PROCESSING,
                StatusPost::STATUS_PUBLISHED,
                StatusPost::STATUS_FAILED,
                StatusPost::STATUS_SKIPPED,
            ])],
            'schedule_id' => ['nullable', 'integer', 'exists:status_schedules,id'],
            'whatsapp_session_id' => ['nullable', 'integer', 'exists:whatsapp_sessions,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $posts = StatusPost::query()
            ->with(['schedule:id,name', 'rule:id,name', 'content:id,title,type,visibility', 'whatsappSession:id,whatsapp_number,name'])
            ->where('user_id', $request->user()->id)
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($data['schedule_id'] ?? null, fn ($query, $scheduleId) => $query->where('status_schedule_id', $scheduleId))
            ->when($data['whatsapp_session_id'] ?? null, fn ($query, $sessionId) => $query->where('whatsapp_session_id', $sessionId))
            ->when($data['from'] ?? null, fn ($query, $from) => $query->where('scheduled_for', '>=', $from))
            ->when($data['to'] ?? null, fn ($query, $to) => $query->where('scheduled_for', '<=', $to))
            ->latest('scheduled_for')
            ->paginate((int) $request->query('per_page', 20));

        return response()->json($posts);
    }

    public function published(Request $request): JsonResponse
    {
        $data = $request->validate([
            'schedule_id' => ['nullable', 'integer', 'exists:status_schedules,id'],
            'whatsapp_session_id' => ['nullable', 'integer', 'exists:whatsapp_sessions,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $posts = StatusPost::query()
            ->with(['schedule:id,name', 'rule:id,name', 'content:id,title,type,visibility,file_url,caption', 'whatsappSession:id,whatsapp_number,name'])
            ->where('user_id', $request->user()->id)
            ->where('status', StatusPost::STATUS_PUBLISHED)
            ->when($data['schedule_id'] ?? null, fn ($query, $scheduleId) => $query->where('status_schedule_id', $scheduleId))
            ->when($data['whatsapp_session_id'] ?? null, fn ($query, $sessionId) => $query->where('whatsapp_session_id', $sessionId))
            ->when($data['from'] ?? null, fn ($query, $from) => $query->where('published_at', '>=', $from))
            ->when($data['to'] ?? null, fn ($query, $to) => $query->where('published_at', '<=', $to))
            ->latest('published_at')
            ->paginate((int) $request->query('per_page', 20));

        return response()->json($posts);
    }
}
