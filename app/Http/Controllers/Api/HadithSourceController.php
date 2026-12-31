<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class HadithSourceController extends Controller
{
    private const BASE_URL = 'https://hadeethenc.com/api/v1/hadeeths';

    public function search(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['phrase' => ['required', 'string', 'min:3', 'max:120']]);
        $response = $this->fetch('/search/', ['phrase' => $data['phrase']]);

        if ($response->status() === 204) {
            return response()->json(['hadiths' => []]);
        }

        if (!$response->successful() || !is_array($response->json()) || !array_is_list($response->json())) {
            return response()->json(['message' => 'تعذر جلب نتائج البحث من مصدر الأحاديث.'], 502);
        }

        $hadiths = collect($response->json())->filter(fn ($item) => is_array($item))->take(30)->map(fn ($item) => [
            'id' => (string) ($item['id'] ?? ''),
            'title' => (string) ($item['title'] ?? ''),
            'text' => (string) ($item['hadith_text'] ?? ''),
        ])->filter(fn ($item) => $item['id'] !== '' && $item['title'] !== '')->values();

        return response()->json(['hadiths' => $hadiths]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->authorizeAdmin($request);

        if (!ctype_digit($id) || strlen($id) > 12) {
            throw ValidationException::withMessages(['id' => ['معرّف الحديث غير صالح.']]);
        }

        $response = $this->fetch('/one/', ['id' => $id]);
        if ($response->status() === 404 || $response->status() === 204) {
            return response()->json(['message' => 'الحديث غير موجود.'], 404);
        }

        $item = $response->json();
        if (!$response->successful() || !is_array($item) || empty($item['hadeeth'])) {
            return response()->json(['message' => 'تعذر جلب الحديث من المصدر.'], 502);
        }

        return response()->json(['hadith' => [
            'id' => (string) ($item['id'] ?? $id),
            'title' => (string) ($item['title'] ?? ''),
            'text' => (string) $item['hadeeth'],
            'grade' => (string) ($item['grade'] ?? ''),
            'attribution' => (string) ($item['attribution'] ?? ''),
            'reference' => (string) ($item['reference'] ?? ''),
            'source_url' => 'https://hadeethenc.com/ar/browse/hadith/'.$id,
        ]]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'هذه الأداة متاحة للأدمن فقط.');
    }

    private function fetch(string $path, array $query)
    {
        try {
            return Http::acceptJson()->timeout(12)->get(self::BASE_URL.$path, $query + ['language' => 'ar']);
        } catch (ConnectionException $exception) {
            abort(502, 'تعذر الاتصال بمصدر الأحاديث.');
        }
    }
}
