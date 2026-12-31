<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StatusContent;
use App\Models\StatusCategory;
use App\Models\StatusSchedule;
use App\Models\StatusScheduleRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StatusScheduleRuleController extends Controller
{
    public function store(Request $request, StatusSchedule $statusSchedule): JsonResponse
    {
        $this->ensureScheduleOwner($request, $statusSchedule);

        $data = $this->validatePayload($request, $statusSchedule);

        $rule = $statusSchedule->rules()->create($data);

        return response()->json(['rule' => $rule->load('category')], 201);
    }

    public function update(Request $request, StatusSchedule $statusSchedule, StatusScheduleRule $rule): JsonResponse
    {
        $this->ensureRuleOwner($request, $statusSchedule, $rule);

        $rule->update($this->validatePayload($request, $statusSchedule, $rule));

        return response()->json(['rule' => $rule->fresh()->load('category')]);
    }

    public function destroy(Request $request, StatusSchedule $statusSchedule, StatusScheduleRule $rule): JsonResponse
    {
        $this->ensureRuleOwner($request, $statusSchedule, $rule);

        $rule->delete();

        return response()->json(['message' => 'Schedule rule deleted successfully.']);
    }

    private function validatePayload(Request $request, StatusSchedule $schedule, ?StatusScheduleRule $rule = null): array
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'days' => [$rule ? 'sometimes' : 'required', 'array', 'min:1'],
            'days.*' => ['string', Rule::in(StatusScheduleRule::DAYS)],
            'time' => [$rule ? 'sometimes' : 'required', 'date_format:H:i'],
            'content_type' => ['sometimes', Rule::in([
                StatusScheduleRule::CONTENT_TYPE_AUTO,
                StatusScheduleRule::CONTENT_TYPE_TEXT,
                StatusScheduleRule::CONTENT_TYPE_IMAGE,
                StatusScheduleRule::CONTENT_TYPE_VIDEO,
                StatusScheduleRule::CONTENT_TYPE_AUDIO,
            ])],
            'selection_mode' => ['sometimes', Rule::in([
                StatusScheduleRule::SELECTION_RANDOM,
                StatusScheduleRule::SELECTION_MANUAL,
                StatusScheduleRule::SELECTION_SEQUENCE,
            ])],
            'content_source' => ['sometimes', Rule::in([
                StatusScheduleRule::SOURCE_ADMIN,
                StatusScheduleRule::SOURCE_USER,
                StatusScheduleRule::SOURCE_BOTH,
            ])],
            'category_id' => ['nullable', 'integer', 'exists:status_categories,id'],
            'content_ids' => ['nullable', 'array'],
            'content_ids.*' => ['integer', 'distinct'],
            'allow_fallback' => ['sometimes', 'boolean'],
            'prevent_repeat_days' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['days'])) {
            $data['days'] = array_values(array_unique(array_map('strtolower', $data['days'])));
        }

        if (isset($data['category_id'])) {
            abort_unless(StatusCategory::query()->availableForUser($request->user())->whereKey($data['category_id'])->exists(), 404);
            $data['status_category_id'] = $data['category_id'];
            unset($data['category_id']);
        }

        $selectionMode = $data['selection_mode'] ?? $rule?->selection_mode ?? StatusScheduleRule::SELECTION_RANDOM;

        if ($selectionMode === StatusScheduleRule::SELECTION_MANUAL && empty($data['content_ids'] ?? $rule?->content_ids)) {
            throw ValidationException::withMessages([
                'content_ids' => ['Manual selection requires at least one content item.'],
            ]);
        }

        $contentIds = $data['content_ids'] ?? [];

        if ($contentIds) {
            $this->ensureContentsAvailable($schedule, $contentIds);
            $data['content_ids'] = array_values(array_unique(array_map('intval', $contentIds)));
        }

        return Arr::except($data, ['category_id']);
    }

    private function ensureContentsAvailable(StatusSchedule $schedule, array $contentIds): void
    {
        $count = StatusContent::query()
            ->availableForUser($schedule->user)
            ->where('is_active', true)
            ->whereIn('id', $contentIds)
            ->count();

        if ($count !== count(array_unique($contentIds))) {
            throw ValidationException::withMessages([
                'content_ids' => ['One or more selected content items are not available for this user.'],
            ]);
        }
    }

    private function ensureScheduleOwner(Request $request, StatusSchedule $schedule): void
    {
        abort_unless($schedule->user_id === $request->user()->id, 404);
    }

    private function ensureRuleOwner(Request $request, StatusSchedule $schedule, StatusScheduleRule $rule): void
    {
        $this->ensureScheduleOwner($request, $schedule);
        abort_unless($rule->status_schedule_id === $schedule->id, 404);
    }
}
