<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

class ApiProxyController extends Controller
{
    public function __invoke(Request $request, string $path = ''): Response
    {
        $baseUrl = rtrim((string) config('services.story_api.url'), '/');
        $base = parse_url($baseUrl);

        if (! is_array($base) || ($base['scheme'] ?? null) !== 'https' || empty($base['host'])) {
            return response()->json(['message' => 'Mobile API is not configured.'], 503);
        }

        // Keep the proxy on the configured API host and under its v1 namespace.
        if (str_contains($path, '\\') || preg_match('~(?:^|/)(?:\.|\.\.)(?:/|$)~', rawurldecode($path))) {
            return response()->json(['message' => 'Invalid API path.'], 400);
        }

        $upstream = Http::acceptJson()
            ->withOptions(['allow_redirects' => false])
            ->connectTimeout(10)
            ->timeout(140)
            ->withQueryParameters($request->query());

        if ($request->bearerToken()) {
            $upstream->withToken($request->bearerToken());
        }

        if ($request->isMethod('OPTIONS')) {
            return response('', 204);
        }

        $multipart = $request->allFiles() !== [] || str_starts_with((string) $request->header('Content-Type'), 'multipart/form-data');

        if ($multipart) {
            $this->addMultipartFields($upstream, $request->all());
        } elseif (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            $upstream->withBody($request->getContent(), $request->header('Content-Type', 'application/json'));
        }

        try {
            $response = $upstream->send(
                $request->method(),
                $baseUrl.'/api/v1/'.ltrim($path, '/'),
                $multipart ? ['multipart' => []] : []
            );
        } catch (ConnectionException $exception) {
            return response()->json(['message' => 'تعذر الاتصال بالخادم. تحقق من الشبكة ثم أعد المحاولة.'], 503);
        }

        return response($response->body(), $response->status())
            ->header('Content-Type', $response->header('Content-Type', 'application/json'));
    }

    private function addMultipartFields(PendingRequest $upstream, array $fields, string $prefix = ''): void
    {
        foreach ($fields as $name => $value) {
            $key = $prefix === '' ? (string) $name : $prefix.'['.$name.']';

            if ($value instanceof UploadedFile) {
                $stream = fopen($value->getRealPath(), 'rb');
                $upstream->attach($key, $stream, $value->getClientOriginalName());
            } elseif (is_array($value)) {
                $this->addMultipartFields($upstream, $value, $key);
            } elseif ($value !== null) {
                $upstream->attach($key, (string) $value);
            }
        }
    }
}
