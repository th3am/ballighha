<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AdhkarSourceController extends Controller
{
    private const SOURCE_URL = 'https://raw.githubusercontent.com/ModatherAli/open-azkar/main/json/1_athkar.json';

    public function categories(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);
        $dataset = $this->dataset();
        $categories = collect($dataset)->map(fn ($items, $name) => [
            'name' => $name,
            'count' => count($items),
        ])->values();

        return response()->json(['categories' => $categories]);
    }

    public function items(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['category' => ['required', 'string', 'max:120']]);
        $dataset = $this->dataset();
        $category = $data['category'];
        if (!array_key_exists($category, $dataset)) {
            return response()->json(['message' => 'باب الأذكار غير موجود.'], 404);
        }

        $items = collect($dataset[$category])->filter(fn ($item) => is_array($item) && !empty($item['text']))
            ->map(fn ($item) => [
                'id' => (string) ($item['id'] ?? ''),
                'text' => (string) $item['text'],
                'counter' => (int) ($item['counter'] ?? 1),
            ])->values();

        return response()->json([
            'category' => $category,
            'source_url' => self::SOURCE_URL,
            'items' => $items,
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'هذه الأداة متاحة للأدمن فقط.');
    }

    private function dataset(): array
    {
        return Cache::remember('adhkar-source:daily', now()->addMinutes(30), function (): array {
            try {
                $response = Http::acceptJson()->timeout(12)->get(self::SOURCE_URL);
            } catch (ConnectionException $exception) {
                abort(502, 'تعذر الاتصال بمصدر الأذكار.');
            }

            $data = $response->json();
            if (!$response->successful() || !is_array($data) || array_is_list($data)) {
                abort(502, 'تعذر قراءة بيانات مصدر الأذكار.');
            }

            return array_filter($data, 'is_array');
        });
    }
}
