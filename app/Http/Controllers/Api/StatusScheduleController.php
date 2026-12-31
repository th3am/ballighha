<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StatusSchedule;
use App\Models\StatusCategory;
use App\Models\StatusContent;
use App\Models\StatusScheduleRule;
use App\Services\StatusSchedulerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StatusScheduleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $schedules = $request->user()
            ->statusSchedules()
            ->with(['whatsappSession', 'rules.category'])
            ->latest()
            ->get();

        return response()->json(['schedules' => $schedules]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatePayload($request);

        $schedule = $request->user()->statusSchedules()->create($data);

        return response()->json(['schedule' => $schedule->load(['whatsappSession', 'rules'])], 201);
    }

    public function storeSimple(Request $request): JsonResponse
    {
        [$data, $category] = $this->validateSimple($request);

        $schedule = DB::transaction(function () use ($request, $data, $category) {
            $name = $data['name'] ?? $category->name;
            $schedule = $request->user()->statusSchedules()->create([
                'whatsapp_session_id' => $data['whatsapp_session_id'],
                'name' => $name,
                'timezone' => $data['timezone'],
                'max_posts_per_day' => null,
                'is_active' => true,
            ]);
            $schedule->rules()->create($this->simpleRuleData($data, $category, $name));

            return $schedule;
        });

        return response()->json(['schedule' => $schedule->load(['whatsappSession', 'rules.category'])], 201);
    }

    public function updateSimple(Request $request, StatusSchedule $statusSchedule): JsonResponse
    {
        $this->ensureOwner($request, $statusSchedule);
        $rule = $statusSchedule->rules()->first();
        if ($statusSchedule->rules()->count() !== 1 || !$rule
            || $rule->content_type !== StatusScheduleRule::CONTENT_TYPE_AUTO
            || $rule->content_source !== StatusScheduleRule::SOURCE_BOTH
            || $rule->allow_fallback || $rule->prevent_repeat_days !== 0
            || $statusSchedule->starts_at || $statusSchedule->ends_at) {
            throw ValidationException::withMessages(['schedule' => ['Only schedules with one rule can be edited here.']]);
        }

        [$data, $category] = $this->validateSimple($request);
        DB::transaction(function () use ($statusSchedule, $data, $category) {
            $name = $data['name'] ?? $statusSchedule->name;
            $statusSchedule->update([
                'whatsapp_session_id' => $data['whatsapp_session_id'],
                'name' => $name,
                'timezone' => $data['timezone'],
                'max_posts_per_day' => null,
            ]);
            $statusSchedule->rules()->firstOrFail()->update($this->simpleRuleData($data, $category, $name));
        });

        return response()->json(['schedule' => $statusSchedule->fresh()->load(['whatsappSession', 'rules.category'])]);
    }

    public function show(Request $request, StatusSchedule $statusSchedule): JsonResponse
    {
        $this->ensureOwner($request, $statusSchedule);

        return response()->json(['schedule' => $statusSchedule->load(['whatsappSession', 'rules.category'])]);
    }

    public function update(Request $request, StatusSchedule $statusSchedule): JsonResponse
    {
        $this->ensureOwner($request, $statusSchedule);

        $statusSchedule->update($this->validatePayload($request, true));

        return response()->json(['schedule' => $statusSchedule->fresh()->load(['whatsappSession', 'rules.category'])]);
    }

    public function destroy(Request $request, StatusSchedule $statusSchedule): JsonResponse
    {
        $this->ensureOwner($request, $statusSchedule);
        $statusSchedule->delete();

        return response()->json(['message' => 'Schedule deleted successfully.']);
    }

    public function pause(Request $request, StatusSchedule $statusSchedule): JsonResponse
    {
        $this->ensureOwner($request, $statusSchedule);
        $statusSchedule->update(['is_active' => false]);

        return response()->json(['schedule' => $statusSchedule->fresh()]);
    }

    public function resume(Request $request, StatusSchedule $statusSchedule): JsonResponse
    {
        $this->ensureOwner($request, $statusSchedule);
        $statusSchedule->update(['is_active' => true]);

        return response()->json(['schedule' => $statusSchedule->fresh()]);
    }

    public function preview(Request $request, StatusSchedule $statusSchedule, StatusSchedulerService $scheduler): JsonResponse
    {
        $this->ensureOwner($request, $statusSchedule);

        $data = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:31'],
        ]);

        return response()->json([
            'schedule_id' => $statusSchedule->id,
            'upcoming' => $scheduler->preview($statusSchedule, $data['days'] ?? 7),
        ]);
    }

    private function validatePayload(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'whatsapp_session_id' => [
                $updating ? 'sometimes' : 'required',
                'integer',
                Rule::exists('whatsapp_sessions', 'id')->where('user_id', $request->user()->id),
            ],
            'name' => [$updating ? 'sometimes' : 'required', 'string', 'max:120'],
            'timezone' => ['sometimes', 'timezone'],
            'is_active' => ['sometimes', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'max_posts_per_day' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
    }

    private function validateSimple(Request $request): array
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:3', 'max:120'],
            'whatsapp_session_id' => [
                'required', 'integer',
                Rule::exists('whatsapp_sessions', 'id')->where('user_id', $request->user()->id),
            ],
            'category_id' => ['required', 'integer', Rule::exists('status_categories', 'id')->where('is_active', true)],
            'content_ids' => ['sometimes', 'array', 'max:100'],
            'content_ids.*' => ['integer', 'distinct'],
            'days' => ['required', 'array', 'min:1', 'max:7'],
            'days.*' => ['string', 'distinct', Rule::in(StatusScheduleRule::DAYS)],
            'time' => ['required', 'date_format:H:i'],
            'timezone' => ['sometimes', 'timezone'],
            'order' => ['required', Rule::in(['random', 'sequence'])],
        ]);

        $category = StatusCategory::query()->availableForUser($request->user())->findOrFail($data['category_id']);
        $data['timezone'] = $data['timezone'] ?? $request->user()->timezone ?? config('app.timezone', 'UTC');
        $query = StatusContent::query()
            ->availableForUser($request->user())
            ->where('is_active', true)
            ->whereIn('status_category_id', $category->descendantsAndSelfIds());

        if (array_key_exists('content_ids', $data) && count($data['content_ids'])) {
            if ((clone $query)->whereIn('id', $data['content_ids'])->count() !== count($data['content_ids'])) {
                throw ValidationException::withMessages(['content_ids' => ['Some selected items are unavailable in this folder.']]);
            }
        } elseif (!(clone $query)->exists()) {
            throw ValidationException::withMessages(['category_id' => ['This folder has no active content available to you.']]);
        }

        return [$data, $category];
    }

    private function simpleRuleData(array $data, StatusCategory $category, string $name): array
    {
        return [
            'name' => $name,
            'status_category_id' => $category->id,
            'content_ids' => $data['content_ids'] ?? [],
            'days' => $data['days'],
            'time' => $data['time'],
            'content_type' => StatusScheduleRule::CONTENT_TYPE_AUTO,
            'selection_mode' => $data['order'],
            'content_source' => StatusScheduleRule::SOURCE_BOTH,
            'prevent_repeat_days' => 0,
            'allow_fallback' => false,
            'is_active' => true,
        ];
    }

    private function ensureOwner(Request $request, StatusSchedule $schedule): void
    {
        abort_unless($schedule->user_id === $request->user()->id, 404);
    }
}
