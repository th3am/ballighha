<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class QuranSourceClient
{
    public const MAX_VERSES = 20;

    public function passage(int $surah, int $start, int $end): array
    {
        if ($surah < 1 || $surah > 114 || $start < 1 || $end < $start || $end - $start + 1 > self::MAX_VERSES) {
            throw ValidationException::withMessages([
                'range' => ['اختر سورة صحيحة ونطاقًا متتابعًا لا يزيد عن '.self::MAX_VERSES.' آية.'],
            ]);
        }

        $single = $start === $end;
        $url = $single
            ? "https://api.alquran.cloud/v1/ayah/{$surah}:{$start}/quran-uthmani"
            : "https://api.alquran.cloud/v1/surah/{$surah}/quran-uthmani";

        try {
            $response = Http::acceptJson()->timeout(15)->get($url);
        } catch (ConnectionException) {
            abort(502, 'تعذر الاتصال بمصدر الآيات.');
        }

        if ($response->status() === 404) {
            abort(404, 'الآيات المطلوبة غير موجودة.');
        }
        $item = $response->json('data');
        if (!$response->successful() || !is_array($item)) {
            abort(502, 'تعذر جلب الآيات من المصدر.');
        }

        $surahData = $single ? ($item['surah'] ?? null) : $item;
        $edition = $item['edition']['identifier'] ?? null;
        if (!is_array($surahData) || (int) ($surahData['number'] ?? 0) !== $surah
            || $edition !== 'quran-uthmani'
            || (int) ($surahData['numberOfAyahs'] ?? 0) < 1) {
            abort(502, 'تعذر التحقق من بيانات السورة في المصدر.');
        }
        if ($end > (int) $surahData['numberOfAyahs']) {
            throw ValidationException::withMessages(['range' => ['رقم نهاية النطاق أكبر من عدد آيات السورة.']]);
        }

        $sourceVerses = $single ? [$item] : ($item['ayahs'] ?? null);
        if (!is_array($sourceVerses)) {
            abort(502, 'تعذر التحقق من الآيات في المصدر.');
        }

        $verses = [];
        foreach ($sourceVerses as $verse) {
            $number = (int) ($verse['numberInSurah'] ?? 0);
            if ($number < $start || $number > $end) continue;
            $text = ltrim((string) ($verse['text'] ?? ''), "\xEF\xBB\xBF");
            if ($text === '' || isset($verses[$number])) {
                abort(502, 'نص الآيات أو ترتيبها غير صالح في المصدر.');
            }
            $verses[$number] = ['number' => $number, 'text' => $text];
        }

        if (array_keys($verses) !== range($start, $end)) {
            abort(502, 'نطاق الآيات غير مكتمل في المصدر.');
        }

        $name = (string) ($surahData['name'] ?? '');
        if ($name === '') abort(502, 'اسم السورة غير متاح في المصدر.');
        $id = "{$surah}:{$start}".($single ? '' : "-{$end}");
        $numbers = $single
            ? 'الآية '.$this->arabicDigits($start)
            : 'من الآية '.$this->arabicDigits($start).' إلى الآية '.$this->arabicDigits($end);

        return [
            'id' => $id,
            'title' => $name.' - '.$numbers,
            'text' => implode("\n", array_column($verses, 'text')),
            'surah' => $surah,
            'surah_name' => $name,
            'ayah' => $start,
            'start_ayah' => $start,
            'end_ayah' => $end,
            'verses' => array_values($verses),
            'edition' => 'quran-uthmani',
            'reference' => $name.' · '.$numbers,
            'source_url' => $url,
        ];
    }

    private function arabicDigits(int $number): string
    {
        return strtr((string) $number, [
            '0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤',
            '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩',
        ]);
    }
}
