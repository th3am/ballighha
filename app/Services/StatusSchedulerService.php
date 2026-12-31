<?php

namespace App\Services;

use App\Models\StatusContent;
use App\Models\StatusCategory;
use App\Models\StatusPost;
use App\Models\StatusSchedule;
use App\Models\StatusScheduleRule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use RuntimeException;

class StatusSchedulerService
{
    public function __construct(private readonly WhatsappGatewayClient $gateway)
    {
    }

    public function preview(StatusSchedule $schedule, int $days = 7): array
    {
        $schedule->loadMissing(['rules.category', 'user']);

        $now = CarbonImmutable::now($schedule->timezone);
        $items = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $date = $now->startOfDay()->addDays($offset);
            $dayName = strtolower($date->format('l'));

            foreach ($schedule->rules->where('is_active', true) as $rule) {
                if (!in_array($dayName, $rule->days ?? [], true)) {
                    continue;
                }

                $scheduledFor = CarbonImmutable::parse($date->toDateString().' '.$rule->time, $schedule->timezone);

                if ($scheduledFor->lessThan($now) || !$this->isInsideScheduleWindow($schedule, $scheduledFor)) {
                    continue;
                }

                $content = $this->selectContent($rule, false);

                $items[] = [
                    'schedule_id' => $schedule->id,
                    'rule_id' => $rule->id,
                    'rule_name' => $rule->name,
                    'scheduled_for' => $scheduledFor->toIso8601String(),
                    'day' => $dayName,
                    'time' => substr((string) $rule->time, 0, 5),
                    'content_type' => $rule->content_type,
                    'selection_mode' => $rule->selection_mode,
                    'content_source' => $rule->content_source,
                    'category' => $rule->category?->name,
                    'selected_content' => $content ? [
                        'id' => $content->id,
                        'title' => $content->title,
                        'type' => $content->type,
                        'visibility' => $content->visibility,
                    ] : null,
                    'note' => $content ? null : 'No matching active content found yet.',
                ];
            }
        }

        usort($items, fn (array $a, array $b) => strcmp($a['scheduled_for'], $b['scheduled_for']));

        return $items;
    }

    public function runDue(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $results = [];

        StatusSchedule::query()
            ->with(['user', 'whatsappSession', 'rules.category'])
            ->where('is_active', true)
            ->chunkById(50, function ($schedules) use ($now, &$results) {
                foreach ($schedules as $schedule) {
                    $localNow = $now->setTimezone($schedule->timezone);
                    $dayName = strtolower($localNow->format('l'));
                    $currentTime = $localNow->format('H:i');

                    foreach ($schedule->rules->where('is_active', true) as $rule) {
                        if (!in_array($dayName, $rule->days ?? [], true) || substr((string) $rule->time, 0, 5) !== $currentTime) {
                            continue;
                        }

                        $scheduledFor = CarbonImmutable::parse($localNow->toDateString().' '.$rule->time, $schedule->timezone);

                        if (!$this->isInsideScheduleWindow($schedule, $scheduledFor)) {
                            continue;
                        }

                        $results[] = $this->publishDueRule($rule, $scheduledFor);
                    }
                }
            });

        return $results;
    }

    public function selectContent(StatusScheduleRule $rule, bool $avoidRecent = true): ?StatusContent
    {
        $rule->loadMissing('schedule.user');

        $query = $this->candidateQuery($rule, $avoidRecent);
        $content = $this->pickFromQuery($query, $rule);

        if ($content || !$rule->allow_fallback || $rule->content_type === StatusScheduleRule::CONTENT_TYPE_AUTO) {
            return $content;
        }

        $fallbackRule = clone $rule;
        $fallbackRule->content_type = StatusScheduleRule::CONTENT_TYPE_AUTO;

        return $this->pickFromQuery($this->candidateQuery($fallbackRule, $avoidRecent), $fallbackRule);
    }

    public function buildPayload(StatusContent $content): array
    {
        $metadata = $content->metadata ?? [];

        if ($content->type === StatusContent::TYPE_TEXT) {
            $payload = ['text' => $content->body, 'audience' => 'privacy'];

            foreach (['backgroundColor', 'font'] as $key) {
                if (array_key_exists($key, $metadata)) {
                    $payload[$key] = $metadata[$key];
                }
            }

            return $payload;
        }

        $url = $content->file_url;

        if (!$url) {
            throw new RuntimeException('Media content has no public URL.');
        }

        $key = $content->type === StatusContent::TYPE_AUDIO ? 'audio' : ($content->type === StatusContent::TYPE_VIDEO ? 'video' : 'image');

        return array_filter([
            $key => [
                'url' => $url,
            ],
            'audience' => 'privacy',
            'caption' => $content->type === StatusContent::TYPE_AUDIO ? null : $content->caption,
            'mimetype' => $content->mime_type,
            'backgroundColor' => $content->type === StatusContent::TYPE_AUDIO
                ? ($metadata['backgroundColor'] ?? '#1B4332') : null,
            'seconds' => $content->type === StatusContent::TYPE_AUDIO
                ? ($metadata['seconds'] ?? null) : null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    private function publishDueRule(StatusScheduleRule $rule, CarbonImmutable $scheduledFor): array
    {
        $rule->loadMissing(['schedule.user', 'schedule.whatsappSession']);

        $schedule = $rule->schedule;
        $session = $schedule->whatsappSession;
        $scheduledForUtc = $scheduledFor->utc();

        if ($this->alreadyHandled($rule, $scheduledForUtc)) {
            return ['rule_id' => $rule->id, 'status' => 'duplicate'];
        }

        if ($schedule->max_posts_per_day && $this->dailyCountReached($schedule, $scheduledFor)) {
            $this->createPost($rule, null, $scheduledForUtc, StatusPost::STATUS_SKIPPED, 'Daily post limit reached.');

            return ['rule_id' => $rule->id, 'status' => StatusPost::STATUS_SKIPPED, 'reason' => 'daily_limit'];
        }

        try {
            $state = $this->gateway->get("sessions/{$session->gateway_session_id}");
            $connected = $state->successful() && $state->json('connection') === 'open';
        } catch (\Illuminate\Http\Client\ConnectionException) {
            $connected = false;
        }
        if (!$connected) {
            $this->createPost($rule, null, $scheduledForUtc, StatusPost::STATUS_SKIPPED, 'WhatsApp session is not ready.');

            return ['rule_id' => $rule->id, 'status' => StatusPost::STATUS_SKIPPED, 'reason' => 'session_not_ready'];
        }

        $content = $this->selectContent($rule);

        if (!$content) {
            $this->createPost($rule, null, $scheduledForUtc, StatusPost::STATUS_SKIPPED, 'No matching active content found.');

            return ['rule_id' => $rule->id, 'status' => StatusPost::STATUS_SKIPPED, 'reason' => 'no_content'];
        }

        $payload = $this->buildPayload($content);

        $post = $this->createPost($rule, $content, $scheduledForUtc, StatusPost::STATUS_PROCESSING, null, $payload);

        try {
            $response = $this->sendToGateway($session->gateway_session_id, $content->type, $payload);
            $body = $response->json();

            $post->fill([
                'status' => $response->successful() ? StatusPost::STATUS_PUBLISHED : StatusPost::STATUS_FAILED,
                'published_at' => $response->successful() ? now() : null,
                'gateway_status_id' => Arr::get($body, 'messageId'),
                'response_payload' => $body,
                'error' => $response->successful() ? null : ($body['message'] ?? $response->body()),
                'attempts' => $post->attempts + 1,
            ])->save();

            if ($response->successful()) {
                $rule->forceFill([
                    'last_content_id' => $content->id,
                    'last_run_at' => now(),
                ])->save();
            }

            return [
                'rule_id' => $rule->id,
                'post_id' => $post->id,
                'content_id' => $content->id,
                'status' => $post->status,
            ];
        } catch (\Throwable $exception) {
            $post->fill([
                'status' => StatusPost::STATUS_FAILED,
                'error' => $exception->getMessage(),
                'attempts' => $post->attempts + 1,
            ])->save();

            return [
                'rule_id' => $rule->id,
                'post_id' => $post->id,
                'content_id' => $content->id,
                'status' => StatusPost::STATUS_FAILED,
                'error' => $exception->getMessage(),
            ];
        }
    }

    private function candidateQuery(StatusScheduleRule $rule, bool $avoidRecent): Builder
    {
        $user = $rule->schedule->user;

        $categoryIds = null;

        if ($rule->status_category_id) {
            $category = StatusCategory::query()->find($rule->status_category_id);
            $categoryIds = $category?->descendantsAndSelfIds() ?? [$rule->status_category_id];
        }

        $query = StatusContent::query()
            ->where('is_active', true)
            ->when($rule->content_type !== StatusScheduleRule::CONTENT_TYPE_AUTO, fn (Builder $query) => $query->where('type', $rule->content_type))
            ->when($categoryIds, fn (Builder $query, array $categoryIds) => $query->whereIn('status_category_id', $categoryIds));

        if ($rule->content_source === StatusScheduleRule::SOURCE_ADMIN) {
            $query->where('visibility', StatusContent::VISIBILITY_PUBLIC);
        } elseif ($rule->content_source === StatusScheduleRule::SOURCE_USER) {
            $query->where('user_id', $user->id)->where('visibility', StatusContent::VISIBILITY_PRIVATE);
        } else {
            $query->availableForUser($user);
        }

        if (!empty($rule->content_ids)) {
            $query->whereIn('id', $rule->content_ids);
        }

        if ($avoidRecent && $rule->prevent_repeat_days > 0) {
            $recentIds = StatusPost::query()
                ->where('user_id', $user->id)
                ->where('status', StatusPost::STATUS_PUBLISHED)
                ->where('published_at', '>=', now()->subDays($rule->prevent_repeat_days))
                ->whereNotNull('status_content_id')
                ->pluck('status_content_id');

            if ($recentIds->isNotEmpty()) {
                $query->whereNotIn('id', $recentIds);
            }
        }

        return $query;
    }

    private function pickFromQuery(Builder $query, StatusScheduleRule $rule): ?StatusContent
    {
        if ($rule->selection_mode === StatusScheduleRule::SELECTION_SEQUENCE) {
            $ordered = (clone $query)->orderBy('id');

            if ($rule->last_content_id) {
                $next = (clone $ordered)->where('id', '>', $rule->last_content_id)->first();

                if ($next) {
                    return $next;
                }
            }

            return $ordered->first();
        }

        return $query->inRandomOrder()->first();
    }

    private function sendToGateway(string $gatewaySessionId, string $type, array $payload): Response
    {
        $endpoint = match ($type) {
            StatusContent::TYPE_TEXT => 'text',
            StatusContent::TYPE_IMAGE => 'image',
            StatusContent::TYPE_VIDEO => 'video',
            StatusContent::TYPE_AUDIO => 'voice',
            default => throw new RuntimeException("Unsupported content type [{$type}]."),
        };

        return $this->gateway->postStatus("sessions/{$gatewaySessionId}/status/{$endpoint}", $payload);
    }

    private function createPost(
        StatusScheduleRule $rule,
        ?StatusContent $content,
        CarbonImmutable $scheduledForUtc,
        string $status,
        ?string $error = null,
        ?array $payload = null
    ): StatusPost {
        $schedule = $rule->schedule;

        return StatusPost::query()->create([
            'user_id' => $schedule->user_id,
            'whatsapp_session_id' => $schedule->whatsapp_session_id,
            'status_schedule_id' => $schedule->id,
            'status_schedule_rule_id' => $rule->id,
            'status_content_id' => $content?->id,
            'type' => $content?->type ?? $rule->content_type,
            'scheduled_for' => $scheduledForUtc,
            'status' => $status,
            'error' => $error,
            'request_payload' => $payload,
        ]);
    }

    private function alreadyHandled(StatusScheduleRule $rule, CarbonImmutable $scheduledForUtc): bool
    {
        return StatusPost::query()
            ->where('status_schedule_rule_id', $rule->id)
            ->where('scheduled_for', $scheduledForUtc)
            ->exists();
    }

    private function dailyCountReached(StatusSchedule $schedule, CarbonImmutable $scheduledFor): bool
    {
        $start = $scheduledFor->startOfDay()->utc();
        $end = $scheduledFor->endOfDay()->utc();

        return StatusPost::query()
            ->where('status_schedule_id', $schedule->id)
            ->whereBetween('scheduled_for', [$start, $end])
            ->whereIn('status', [StatusPost::STATUS_PROCESSING, StatusPost::STATUS_PUBLISHED])
            ->count() >= $schedule->max_posts_per_day;
    }

    private function isInsideScheduleWindow(StatusSchedule $schedule, CarbonImmutable $scheduledFor): bool
    {
        if ($schedule->starts_at && $scheduledFor->utc()->lessThan($schedule->starts_at)) {
            return false;
        }

        if ($schedule->ends_at && $scheduledFor->utc()->greaterThan($schedule->ends_at)) {
            return false;
        }

        return true;
    }
}
