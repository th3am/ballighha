<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class WhatsappGatewayClient
{
    public function get(string $path, array $query = [], ?float $timeout = null): Response
    {
        return $this->request('GET', $path, ['query' => $query], $timeout);
    }

    public function post(string $path, array $payload = [], ?float $timeout = null): Response
    {
        return $this->request('POST', $path, ['json' => $payload], $timeout);
    }

    public function delete(string $path, array $payload = [], ?float $timeout = null): Response
    {
        return $this->request('DELETE', $path, ['json' => $payload], $timeout);
    }

    public function postStatus(string $path, array $payload = []): Response
    {
        return $this->post($path, $payload, (float) config('services.whatsapp_gateway.status_timeout', 120));
    }

    private function request(string $method, string $path, array $options = [], ?float $timeout = null): Response
    {
        return $this->http($timeout)->send($method, ltrim($path, '/'), $options);
    }

    private function http(?float $timeout = null): PendingRequest
    {
        $timeout ??= (float) config('services.whatsapp_gateway.timeout', 30);

        $request = Http::baseUrl(rtrim((string) config('services.whatsapp_gateway.base_url'), '/'))
            ->acceptJson()
            ->timeout($timeout);

        $apiKey = config('services.whatsapp_gateway.api_key');

        if ($apiKey) {
            $request = $request->withHeaders([
                'X-API-Key' => $apiKey,
            ]);
        }

        return $request;
    }
}
