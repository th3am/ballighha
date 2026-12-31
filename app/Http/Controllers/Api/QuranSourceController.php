<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\QuranSourceClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class QuranSourceController extends Controller
{
    public function surahs(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        $response = $this->get('https://api.alquran.cloud/v1/surah');
        $items = $response?->json('data');
        if (!$response?->successful() || !is_array($items)) {
            return response()->json(['message' => 'تعذر جلب قائمة السور.'], 502);
        }

        return response()->json(['surahs' => collect($items)->map(fn ($item) => [
            'number' => (int) ($item['number'] ?? 0),
            'name' => (string) ($item['name'] ?? ''),
            'number_of_ayahs' => (int) ($item['numberOfAyahs'] ?? 0),
        ])->filter(fn ($item) => $item['number'] >= 1 && $item['number'] <= 114)->values()]);
    }

    public function ayah(Request $request, int $surah, int $ayah, QuranSourceClient $client): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        return response()->json(['ayah' => $client->passage($surah, $ayah, $ayah)]);
    }

    public function range(Request $request, int $surah, int $start, int $end, QuranSourceClient $client): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return response()->json(['passage' => $client->passage($surah, $start, $end)]);
    }

    private function get(string $url)
    {
        try {
            return Http::acceptJson()->timeout(12)->get($url);
        } catch (ConnectionException) {
            return null;
        }
    }
}
