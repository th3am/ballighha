<?php

namespace App\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FcmService
{
    public function accessToken(): string
    {
        $path = (string) config('mobile_push.credentials');
        if (!is_file($path)) throw new RuntimeException('firebase_not_configured');
        $key = 'mobile-push-oauth:'.hash('sha256', $path.':'.filemtime($path));
        return Cache::remember($key, 3000, function () use ($path) {
            $credentials = new ServiceAccountCredentials('https://www.googleapis.com/auth/firebase.messaging', $path);
            $handler = \Google\Auth\HttpHandler\HttpHandlerFactory::build(new \GuzzleHttp\Client([
                'connect_timeout' => 10, 'timeout' => 20, 'allow_redirects' => false,
            ]));
            $result = $credentials->fetchAuthToken($handler);
            if (empty($result['access_token'])) throw new RuntimeException('firebase_auth_failed');
            return $result['access_token'];
        });
    }

    public function send(string $token, array $data): array
    {
        $credentials = json_decode(file_get_contents((string) config('mobile_push.credentials')), true, 512, JSON_THROW_ON_ERROR);
        $project = $credentials['project_id'] ?? '';
        if (!preg_match('/^[a-z0-9-]+$/', $project)) throw new RuntimeException('firebase_project_invalid');
        $response = Http::withToken($this->accessToken())->acceptJson()->connectTimeout(10)->timeout(25)
            ->post("https://fcm.googleapis.com/v1/projects/{$project}/messages:send", ['message' => [
                'token' => $token, 'data' => array_map('strval', $data),
                'android' => ['priority' => 'high', 'ttl' => '86400s'],
            ]]);
        if ($response->successful()) return ['sent' => true];
        $code = 'HTTP_'.$response->status();
        foreach ($response->json('error.details', []) as $detail) {
            if (($detail['@type'] ?? '') === 'type.googleapis.com/google.firebase.fcm.v1.FcmError') $code = $detail['errorCode'] ?? $code;
        }
        return ['sent' => false, 'code' => substr($code, 0, 80), 'retry' => $response->status() === 429 || $response->serverError()];
    }
}
