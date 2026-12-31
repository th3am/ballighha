<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReligiousSource;
use App\Services\QuranSourceClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReligiousSourceController extends Controller
{
    public function lookup(Request $request): JsonResponse
    {
        $this->admin($request);
        $data = $request->validate([
            'kind' => ['required', Rule::in(['hadith', 'quran'])],
            'source_id' => ['required', 'string', 'max:80'],
        ]);

        $source = ReligiousSource::query()
            ->where('kind', $data['kind'])
            ->where('source_id', $data['source_id'])
            ->first();

        if (!$source) {
            return response()->json(['exists' => false, 'source' => null, 'renderings' => []]);
        }

        $source->loadCount('renderings');
        $renderings = $source->renderings()
            ->with('category:id,name')
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn ($content) => [
                'id' => $content->id,
                'type' => $content->type,
                'caption' => $content->caption,
                'body' => $content->type === 'text' ? $content->body : null,
                'preview_url' => $content->file_path
                    ? Storage::url($content->file_path)
                    : $content->file_url,
                'category_name' => $content->category?->name,
                'created_at' => $content->created_at,
            ]);

        return response()->json(['exists' => true, 'source' => $source, 'renderings' => $renderings]);
    }

    public function index(Request $request): JsonResponse
    {
        $this->admin($request);
        $data = $request->validate(['kind' => ['nullable', Rule::in(['hadith', 'quran'])]]);

        return response()->json(ReligiousSource::query()
            ->withCount('renderings')
            ->when($data['kind'] ?? null, fn ($query, $kind) => $query->where('kind', $kind))
            ->latest()->paginate(20));
    }

    public function show(Request $request, ReligiousSource $religiousSource): JsonResponse
    {
        $this->admin($request);

        return response()->json(['source' => $religiousSource->loadCount('renderings')]);
    }

    public function store(Request $request, QuranSourceClient $quran): JsonResponse
    {
        $this->admin($request);
        $data = $request->validate([
            'kind' => ['required', Rule::in(['hadith', 'quran'])],
            'source_id' => ['required', 'string', 'max:80'],
            'reviewed' => ['required', 'accepted'],
        ]);
        $kind = $data['kind'];
        $id = $data['source_id'];

        if ($kind === 'hadith') {
            if (!ctype_digit($id) || strlen($id) > 12) {
                throw ValidationException::withMessages(['source_id' => ['معرّف الحديث غير صالح.']]);
            }
            $item = $this->fetch("https://hadeethenc.com/api/v1/hadeeths/one/?id={$id}&language=ar");
            if (!is_array($item) || empty($item['hadeeth']) || (string) ($item['id'] ?? '') !== $id) {
                return response()->json(['message' => 'تعذر التحقق من الحديث في المصدر.'], 502);
            }
            if (trim((string) ($item['grade'] ?? '')) !== 'صحيح') {
                throw ValidationException::withMessages(['source_id' => ['درجة الحديث ليست «صحيح» في المصدر.']]);
            }
            $attributes = [
                'kind' => 'hadith', 'provider' => 'HadeethEnc', 'source_id' => $id,
                'title' => (string) ($item['title'] ?? 'حديث صحيح'),
                'text' => (string) $item['hadeeth'],
                'grade' => (string) $item['grade'],
                'attribution' => (string) ($item['attribution'] ?? ''),
                'reference' => (string) ($item['reference'] ?? ''),
                'source_url' => "https://hadeethenc.com/ar/browse/hadith/{$id}",
                'details' => null,
            ];
        } else {
            if (!preg_match('/^([1-9][0-9]{0,2}):([1-9][0-9]{0,2})(?:-([1-9][0-9]{0,2}))?$/', $id, $matches)) {
                throw ValidationException::withMessages(['source_id' => ['نطاق الآيات غير صالح.']]);
            }
            $passage = $quran->passage((int) $matches[1], (int) $matches[2], (int) ($matches[3] ?? $matches[2]));
            $id = $passage['id'];
            $attributes = [
                'kind' => 'quran', 'provider' => 'Al Quran Cloud', 'source_id' => $id,
                'title' => $passage['title'],
                'text' => $passage['text'],
                'grade' => null,
                'attribution' => null,
                'reference' => $passage['reference'],
                'source_url' => $passage['source_url'],
                'details' => [
                    'surah' => $passage['surah'], 'surah_name' => $passage['surah_name'],
                    'ayah' => $passage['start_ayah'], 'start_ayah' => $passage['start_ayah'],
                    'end_ayah' => $passage['end_ayah'], 'verses' => $passage['verses'],
                    'edition' => $passage['edition'],
                ],
            ];
        }

        $source = ReligiousSource::query()->firstOrCreate(
            ['kind' => $kind, 'provider' => $attributes['provider'], 'source_id' => $id],
            $attributes + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()]
        );

        return response()->json(['source' => $source->loadCount('renderings')], $source->wasRecentlyCreated ? 201 : 200);
    }

    private function fetch(string $url): ?array
    {
        try {
            $response = Http::acceptJson()->timeout(12)->get($url);
        } catch (ConnectionException) {
            return null;
        }

        return $response->successful() && is_array($response->json()) ? $response->json() : null;
    }

    private function admin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'هذه الأداة متاحة للأدمن فقط.');
    }
}
