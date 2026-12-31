<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StatusCategory;
use App\Models\StatusContent;
use App\Models\ReligiousSource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class StatusContentController extends Controller
{
    private const MAX_IMAGE_KB = 10240;
    private const MAX_VIDEO_KB = 102400;
    private const MAX_AUDIO_KB = 10240;

    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_VIDEO_MIMES = [
        'video/mp4' => 'mp4',
        'video/quicktime' => 'mov',
        'video/webm' => 'webm',
    ];

    private const ALLOWED_AUDIO_MIMES = ['audio/ogg', 'audio/webm', 'video/webm', 'audio/mp4', 'video/mp4', 'audio/x-m4a', 'audio/mpeg'];

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in([StatusContent::TYPE_TEXT, StatusContent::TYPE_IMAGE, StatusContent::TYPE_VIDEO, StatusContent::TYPE_AUDIO])],
            'visibility' => ['nullable', Rule::in([StatusContent::VISIBILITY_PUBLIC, StatusContent::VISIBILITY_PRIVATE])],
            'category_id' => ['nullable', 'integer', 'exists:status_categories,id'],
            'include_descendants' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
        ]);

        $categoryIds = null;

        if (!empty($data['category_id'])) {
            $category = StatusCategory::query()->availableForUser($request->user())->findOrFail($data['category_id']);
            $categoryIds = $request->boolean('include_descendants', true)
                ? $category->descendantsAndSelfIds()
                : [$category->id];
        }

        $contents = StatusContent::query()
            ->with('category:id,parent_id,user_id,name,slug')
            ->availableForUser($request->user())
            ->when($data['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($data['visibility'] ?? null, fn ($query, $visibility) => $query->where('visibility', $visibility))
            ->when($categoryIds, fn ($query, $categoryIds) => $query->whereIn('status_category_id', $categoryIds))
            ->when(array_key_exists('active', $data), fn ($query) => $query->where('is_active', $data['active']))
            ->latest()
            ->paginate((int) $request->query('per_page', 20));

        return response()->json($contents);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatePayload($request);
        $category = $this->ensureCategoryAvailable($request, $data['category_id'] ?? null, true);
        $visibility = $category && $category->user_id === null
            ? StatusContent::VISIBILITY_PUBLIC
            : ($data['visibility'] ?? StatusContent::VISIBILITY_PRIVATE);
        $this->guardVisibility($request, $visibility);
        $request->merge(['visibility' => $visibility]);

        $source = null;
        if (isset($data['religious_source_id'])) {
            abort_unless($request->user()?->isAdmin(), 403);
            $source = ReligiousSource::query()->findOrFail($data['religious_source_id']);
            if (!in_array($data['type'], [StatusContent::TYPE_IMAGE, StatusContent::TYPE_TEXT], true)) {
                throw ValidationException::withMessages(['type' => ['احفظ النص الديني كنص أو صورة فقط.']]);
            }
        }

        $fileData = $this->storeFileIfPresent($request);
        $attributes = array_merge([
            'user_id' => $request->user()->id,
            'status_category_id' => $data['category_id'] ?? null,
            'visibility' => $visibility,
            'type' => $data['type'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'] ?? null,
            'caption' => $data['caption'] ?? null,
            'file_url' => null,
            'is_active' => $data['is_active'] ?? true,
            'metadata' => $data['metadata'] ?? null,
            'religious_source_id' => $source?->id,
        ], $fileData);

        if (isset($fileData['metadata']) && isset($data['metadata'])) {
            $attributes['metadata'] = array_merge($data['metadata'], $fileData['metadata']);
        }

        if ($source) {
            if ($data['type'] === StatusContent::TYPE_TEXT) {
                $attributes['body'] = $this->sourceTextBody($source);
            }
            $attributes['metadata'] = array_merge($attributes['metadata'] ?? [], $this->sourceMetadata($source));
        }

        $content = StatusContent::query()->create($attributes);

        return response()->json(['content' => $content->load('category')], 201);
    }

    public function storeReligiousPair(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        $request->merge(['type' => StatusContent::TYPE_IMAGE]);
        $data = $this->validatePayload($request);
        if (empty($data['religious_source_id'])) {
            throw ValidationException::withMessages(['religious_source_id' => ['اختر نصًا مُراجعًا أولًا.']]);
        }

        $source = ReligiousSource::query()->findOrFail($data['religious_source_id']);
        $body = $this->sourceTextBody($source);
        $category = $this->ensureCategoryAvailable($request, $data['category_id'] ?? null, true);
        $visibility = $category && $category->user_id === null
            ? StatusContent::VISIBILITY_PUBLIC
            : ($data['visibility'] ?? StatusContent::VISIBILITY_PRIVATE);
        $this->guardVisibility($request, $visibility);
        $request->merge(['visibility' => $visibility]);

        $fileData = $this->storeFileIfPresent($request);
        $common = [
            'user_id' => $request->user()->id,
            'status_category_id' => $category?->id,
            'visibility' => $visibility,
            'title' => $source->title,
            'caption' => $data['caption'] ?? null,
            'religious_source_id' => $source->id,
            'is_active' => true,
        ];

        try {
            [$image, $text] = DB::transaction(function () use ($common, $data, $fileData, $source, $body) {
                $image = StatusContent::query()->create(array_merge($common, $fileData, [
                    'type' => StatusContent::TYPE_IMAGE,
                    'metadata' => array_merge($data['metadata'] ?? [], $fileData['metadata'] ?? [], $this->sourceMetadata($source)),
                ]));
                $text = StatusContent::query()->create(array_merge($common, [
                    'type' => StatusContent::TYPE_TEXT,
                    'body' => $body,
                    'metadata' => $this->sourceMetadata($source),
                ]));

                return [$image, $text];
            });
        } catch (\Throwable $exception) {
            if (!empty($fileData['file_path'])) Storage::disk('public')->delete($fileData['file_path']);
            throw $exception;
        }

        return response()->json(['image' => $image->load('category'), 'text' => $text->load('category')], 201);
    }

    private function sourceTextBody(ReligiousSource $source): string
    {
        $citation = trim((string) ($source->reference ?: $source->attribution ?: $source->provider));
        $body = trim($source->text).($citation !== '' ? "\n\n".$citation : '');
        if (mb_strlen($body) > 4096) {
            throw ValidationException::withMessages(['religious_source_id' => ['النص طويل لحالة واتساب واحدة؛ اختر نطاقًا أقصر أو احفظه كصورة.']]);
        }

        return $body;
    }

    private function sourceMetadata(ReligiousSource $source): array
    {
        return [
            'content_kind' => $source->kind,
            'source_name' => $source->provider,
            'source_id' => $source->source_id,
            'source_text' => $source->text,
            'source_url' => $source->source_url,
            'grade' => $source->grade,
            'reference' => $source->reference,
        ];
    }

    public function prepareTemporaryMedia(Request $request, string $type): array
    {
        $request->merge(['type' => $type, 'visibility' => StatusContent::VISIBILITY_PRIVATE]);
        $this->validatePayload($request);

        return $this->storeFileIfPresent($request, null, true);
    }

    public function show(Request $request, StatusContent $statusContent): JsonResponse
    {
        $this->ensureCanView($request, $statusContent);

        return response()->json(['content' => $statusContent->load('category')]);
    }

    public function update(Request $request, StatusContent $statusContent): JsonResponse
    {
        $this->ensureCanModify($request, $statusContent);

        $data = $this->validatePayload($request, $statusContent);
        if ($statusContent->religious_source_id && (array_key_exists('body', $data) || array_key_exists('type', $data))) {
            throw ValidationException::withMessages(['body' => ['لا يمكن تغيير نص أو نوع محتوى مرتبط بأصل مُراجع. أنشئ نسخة جديدة من الاستوديو.']]);
        }
        $targetCategory = $statusContent->category;
        if (array_key_exists('category_id', $data)) {
            $targetCategory = $this->ensureCategoryAvailable($request, $data['category_id'], true);
        }

        $visibility = $targetCategory && $targetCategory->user_id === null
            ? StatusContent::VISIBILITY_PUBLIC
            : ($data['visibility'] ?? $statusContent->visibility);
        $this->guardVisibility($request, $visibility);
        if (($targetCategory && $targetCategory->user_id === null) || isset($data['visibility'])) {
            $data['visibility'] = $visibility;
        }
        $request->merge(['visibility' => $visibility]);

        $fileData = $this->storeFileIfPresent($request, $statusContent);
        $updates = $this->onlyProvided($data, [
            'category_id' => 'status_category_id',
            'visibility' => 'visibility',
            'type' => 'type',
            'title' => 'title',
            'body' => 'body',
            'caption' => 'caption',
            'is_active' => 'is_active',
            'metadata' => 'metadata',
        ]);

        $updates = array_merge($updates, $fileData);

        if (isset($fileData['metadata']) && isset($data['metadata'])) {
            $updates['metadata'] = array_merge($data['metadata'], $fileData['metadata']);
        }

        $statusContent->update($updates);

        return response()->json(['content' => $statusContent->fresh()->load('category')]);
    }

    public function destroy(Request $request, StatusContent $statusContent): JsonResponse
    {
        $this->ensureCanModify($request, $statusContent);

        if ($statusContent->file_path) {
            Storage::disk('public')->delete($statusContent->file_path);
        }

        $statusContent->delete();

        return response()->json(['message' => 'Content deleted successfully.']);
    }

    private function validatePayload(Request $request, ?StatusContent $content = null): array
    {
        $validator = Validator::make($request->all(), [
            'type' => [$content ? 'sometimes' : 'required', Rule::in([StatusContent::TYPE_TEXT, StatusContent::TYPE_IMAGE, StatusContent::TYPE_VIDEO, StatusContent::TYPE_AUDIO])],
            'category_id' => ['nullable', 'integer', 'exists:status_categories,id'],
            'visibility' => ['sometimes', Rule::in([StatusContent::VISIBILITY_PUBLIC, StatusContent::VISIBILITY_PRIVATE])],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:4096'],
            'caption' => ['nullable', 'string', 'max:1024'],
            'file' => ['nullable', 'file', 'max:'.self::MAX_VIDEO_KB],
            'file_url' => ['prohibited'],
            'recorded' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'metadata' => ['nullable', 'array'],
            'religious_source_id' => [$content ? 'prohibited' : 'nullable', 'integer', 'exists:religious_sources,id'],
            'metadata.backgroundColor' => ['sometimes', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'metadata.content_kind' => ['sometimes', Rule::in(['hadith', 'dhikr', 'quran'])],
            'metadata.template_key' => ['sometimes', Rule::in(['portrait', 'sharit', 'tahriri', 'quran-emerald', 'quran-noor', 'quran-night', 'quran-minimal', 'quran-portrait'])],
            'metadata.source_name' => ['sometimes', 'string', 'max:120'],
            'metadata.source_text' => ['sometimes', 'string', 'max:15000'],
            'metadata.source_id' => ['sometimes', 'string', 'max:20'],
            'metadata.source_url' => ['sometimes', 'url', 'max:500'],
            'metadata.grade' => ['sometimes', 'string', 'max:120'],
            'metadata.reference' => ['sometimes', 'string', 'max:4000'],
        ]);

        $validator->after(function ($validator) use ($request, $content) {
            $type = $request->input('type', $content?->type);

            if ($type === StatusContent::TYPE_TEXT && !$request->filled('body') && !$content?->body && !$request->filled('religious_source_id')) {
                $validator->errors()->add('body', 'Text content requires body.');
            }

            if ($type === StatusContent::TYPE_TEXT && $request->hasFile('file')) {
                $validator->errors()->add('file', 'Text content cannot include a media file.');
            }

            if (in_array($type, [StatusContent::TYPE_IMAGE, StatusContent::TYPE_VIDEO, StatusContent::TYPE_AUDIO], true)) {
                $hasExistingFile = $content && ($content->file_path || $content->file_url);

                if (!$request->hasFile('file') && !$hasExistingFile) {
                    $validator->errors()->add('file', 'Media content requires an uploaded file.');
                }

                if ($request->hasFile('file')) {
                    $this->validateUploadedFile($validator, $request, $type);
                }

            }
        });

        return $validator->validate();
    }

    private function storeFileIfPresent(Request $request, ?StatusContent $content = null, bool $temporary = false): array
    {
        if (!$request->hasFile('file')) {
            return [];
        }

        if ($content?->file_path) {
            Storage::disk('public')->delete($content->file_path);
        }

        $file = $request->file('file');
        $type = (string) $request->input('type', $content?->type);
        if ($type === StatusContent::TYPE_AUDIO) {
            return $this->storeAudioFile($request, $file, $content, $temporary);
        }
        $mime = (string) $file->getMimeType();
        $extension = $this->safeExtensionForMime($type, $mime);
        $directory = sprintf(
            '%s/%s/%s/%s',
            $temporary ? 'temporary-status-media' : 'status-contents',
            $request->input('visibility', $content?->visibility ?? StatusContent::VISIBILITY_PRIVATE),
            $type,
            now()->format('Y/m')
        );
        $filename = (string) Str::uuid().'.'.$extension;
        $path = Storage::disk('public')->putFileAs($directory, $file, $filename);

        return [
            'file_path' => $path,
            'file_url' => asset(Storage::url($path)),
            'mime_type' => $mime,
            'size_bytes' => $file->getSize(),
            'metadata' => array_merge($content?->metadata ?? [], [
                'sha256' => hash_file('sha256', $file->getRealPath()),
                'storage_disk' => 'public',
                'upload_extension' => $extension,
            ]),
        ];
    }

    private function guardVisibility(Request $request, string $visibility): void
    {
        if ($visibility === StatusContent::VISIBILITY_PUBLIC && !$request->user()?->isAdmin()) {
            throw ValidationException::withMessages([
                'visibility' => ['Only admins can create public content.'],
            ]);
        }
    }

    private function ensureCategoryAvailable(Request $request, ?int $categoryId, bool $forWrite = false): ?StatusCategory
    {
        if ($categoryId === null) return null;

        $category = StatusCategory::query()->availableForUser($request->user())
            ->where('is_active', true)->findOrFail($categoryId);

        if ($forWrite && $category->user_id === null) {
            abort_unless(
                $request->user()?->isAdmin(),
                403,
                'هذا فولدر أساسي محمي؛ الأدمن فقط يمكنه إضافة أو نقل المحتوى إليه.'
            );
        }

        return $category;
    }

    private function ensureCanView(Request $request, StatusContent $content): void
    {
        abort_unless(
            $content->visibility === StatusContent::VISIBILITY_PUBLIC || $content->user_id === $request->user()->id,
            404
        );
    }

    private function ensureCanModify(Request $request, StatusContent $content): void
    {
        if ($content->category?->user_id === null && $content->status_category_id !== null) {
            abort_unless(
                $request->user()?->isAdmin(),
                403,
                'محتوى الفولدرات الأساسية محمي ولا يمكن تعديله أو حذفه إلا بواسطة الأدمن.'
            );
        }

        abort_unless($request->user()?->isAdmin() || $content->user_id === $request->user()->id, 404);
    }

    private function validateUploadedFile($validator, Request $request, string $type): void
    {
        $file = $request->file('file');
        $mime = (string) $file->getMimeType();
        $sizeKb = (int) ceil($file->getSize() / 1024);

        if ($type === StatusContent::TYPE_IMAGE) {
            if (!array_key_exists($mime, self::ALLOWED_IMAGE_MIMES)) {
                $validator->errors()->add('file', 'Images must be JPG, PNG, or WebP.');
            }

            if ($sizeKb > self::MAX_IMAGE_KB) {
                $validator->errors()->add('file', 'Images must not be larger than 10 MB.');
            }
        }

        if ($type === StatusContent::TYPE_VIDEO) {
            if (!array_key_exists($mime, self::ALLOWED_VIDEO_MIMES)) {
                $validator->errors()->add('file', 'Videos must be MP4, MOV, or WebM.');
            }

            if ($sizeKb > self::MAX_VIDEO_KB) {
                $validator->errors()->add('file', 'Videos must not be larger than 100 MB.');
            }
        }

        if ($type === StatusContent::TYPE_AUDIO) {
            if (!in_array($mime, self::ALLOWED_AUDIO_MIMES, true)) {
                $validator->errors()->add('file', 'Audio must be OGG, WebM, MP4, M4A, or MP3.');
            }

            if ($sizeKb > self::MAX_AUDIO_KB) {
                $validator->errors()->add('file', 'Audio must not be larger than 10 MB.');
            }
        }
    }

    private function safeExtensionForMime(string $type, string $mime): string
    {
        $map = $type === StatusContent::TYPE_IMAGE ? self::ALLOWED_IMAGE_MIMES : self::ALLOWED_VIDEO_MIMES;

        return $map[$mime] ?? throw ValidationException::withMessages([
            'file' => ['Unsupported uploaded file type.'],
        ]);
    }


    private function storeAudioFile(Request $request, $file, ?StatusContent $content, bool $temporary = false): array
    {
        $temporary = tempnam(sys_get_temp_dir(), 'status-voice-');
        $intermediate = null;
        if ($temporary === false) {
            throw ValidationException::withMessages(['file' => ['Could not prepare the audio upload.']]);
        }

        try {
            $input = $file->getRealPath();
            if ($request->boolean('recorded')) {
                $intermediate = tempnam(sys_get_temp_dir(), 'status-voice-first-');
                if ($intermediate === false) {
                    throw ValidationException::withMessages(['file' => ['Could not prepare the audio recording.']]);
                }
                $this->transcodeVoice($input, $intermediate);
                $input = $intermediate;
            }
            $this->transcodeVoice($input, $temporary);

            $probe = new Process([
                'ffprobe', '-v', 'error', '-select_streams', 'a:0',
                '-show_entries', 'stream=codec_name,sample_rate,channels:format=duration',
                '-of', 'json', $temporary,
            ]);
            $probe->setTimeout(30);
            $probe->run();
            $details = json_decode($probe->getOutput(), true);
            $streamDetails = $details['streams'][0] ?? [];
            $duration = (float) ($details['format']['duration'] ?? 0);
            if (!$probe->isSuccessful()
                || ($streamDetails['codec_name'] ?? null) !== 'opus'
                || (int) ($streamDetails['sample_rate'] ?? 0) !== 48000
                || (int) ($streamDetails['channels'] ?? 0) !== 1
                || $duration < 0.5) {
                throw ValidationException::withMessages(['file' => ['The recorded audio is invalid or too short. Record at least one second and try again.']]);
            }

            $path = ($temporary ? 'temporary-status-media' : 'status-contents').'/'.$request->input('visibility', $content?->visibility ?? StatusContent::VISIBILITY_PRIVATE)
                .'/audio/'.now()->format('Y/m').'/'.Str::uuid().'.ogg';
            $stream = fopen($temporary, 'rb');
            try {
                if (!$stream || !Storage::disk('public')->put($path, $stream)) {
                    throw ValidationException::withMessages(['file' => ['Could not store the voice recording.']]);
                }
            } finally {
                if ($stream) {
                    fclose($stream);
                }
            }

            if ($content?->file_path) {
                Storage::disk('public')->delete($content->file_path);
            }

            return [
                'file_path' => $path,
                'file_url' => asset(Storage::url($path)),
                'mime_type' => 'audio/ogg; codecs=opus',
                'size_bytes' => filesize($temporary),
                'metadata' => array_merge($content?->metadata ?? [], [
                    'sha256' => hash_file('sha256', $temporary),
                    'storage_disk' => 'public',
                    'upload_extension' => 'ogg',
                    'seconds' => max(1, (int) ceil($duration)),
                    'conversion_passes' => $request->boolean('recorded') ? 2 : 1,
                ]),
            ];
        } catch (\Symfony\Component\Process\Exception\ExceptionInterface $exception) {
            throw ValidationException::withMessages(['file' => ['ffmpeg and ffprobe are required on the server for voice recordings.']]);
        } finally {
            @unlink($temporary);
            if ($intermediate !== null) {
                @unlink($intermediate);
            }
        }
    }

    private function transcodeVoice(string $input, string $output): void
    {
        $process = new Process([
            'ffmpeg', '-hide_banner', '-loglevel', 'error', '-nostdin', '-y',
            '-protocol_whitelist', 'file,pipe', '-i', $input,
            '-map', '0:a:0', '-vn', '-t', '90',
            '-af', 'aresample=async=1:first_pts=0',
            '-ac', '1', '-ar', '48000',
            '-c:a', 'libopus', '-b:a', '32k',
            '-map_metadata', '-1', '-map_chapters', '-1', '-f', 'ogg', $output,
        ]);
        $process->setTimeout(120);
        $process->run();
        if (!$process->isSuccessful() || filesize($output) === 0) {
            throw ValidationException::withMessages(['file' => ['Could not convert audio to a WhatsApp voice recording. Check ffmpeg on the server.']]);
        }
    }

    private function onlyProvided(array $data, array $map): array
    {
        $result = [];

        foreach ($map as $inputKey => $databaseKey) {
            if (array_key_exists($inputKey, $data)) {
                $result[$databaseKey] = $data[$inputKey];
            }
        }

        return $result;
    }
}
