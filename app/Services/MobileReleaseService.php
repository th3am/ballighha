<?php

namespace App\Services;

use App\Models\MobilePushCampaign;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MobileReleaseService
{
    public function current(): ?array
    {
        $path = storage_path('app/private/mobile-releases/current.json');
        if (!is_file($path)) return null;
        $data = json_decode(file_get_contents($path), true);
        return is_array($data) && isset($data['asset_id'], $data['version']) ? $data : null;
    }

    public function apkPath(array $release): string
    {
        return storage_path('app/private/mobile-releases/'.(int) $release['asset_id'].'.apk');
    }

    public function sync(): ?array
    {
        return Cache::lock('mobile-release-sync', 300)->get(function () {
            $repository = (string) config('mobile_push.github_repository');
            if (!preg_match('~^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$~', $repository)) throw new RuntimeException('github_repository_invalid');
            $request = Http::acceptJson()->withHeaders(['User-Agent' => 'Ballighha'])->connectTimeout(10)->timeout(30);
            if ($token = config('mobile_push.github_token')) $request->withToken($token);
            $response = $request->get("https://api.github.com/repos/{$repository}/releases", ['per_page' => 10]);
            if (!$response->successful()) throw new RuntimeException('github_releases_unavailable');
            $releases = collect($response->json())->filter(fn ($r) => !($r['draft'] ?? true)
                && (config('mobile_push.include_prereleases') || !($r['prerelease'] ?? false)))
                ->sortByDesc('published_at');
            foreach ($releases as $release) {
                if (!preg_match('/^v?(\d+\.\d+\.\d+)(?:[-+].*)?$/', $release['tag_name'] ?? '', $match)) continue;
                $asset = collect($release['assets'] ?? [])->first(fn ($a) => ($a['state'] ?? '') === 'uploaded'
                    && preg_match('/^[A-Za-z0-9_.-]+\.apk$/', $a['name'] ?? '') && ($a['size'] ?? 0) > 0 && $a['size'] <= 209715200);
                if (!$asset) continue;
                $current = ['release_id' => (int) $release['id'], 'asset_id' => (int) $asset['id'], 'version' => $match[1]];
                $path = $this->apkPath($current);
                if (!is_file($path)) $this->download($repository, $asset, $path);
                File::put(dirname($path).'/current.json', json_encode($current, JSON_THROW_ON_ERROR));
                $external = 'github:'.$current['release_id'];
                if (!MobilePushCampaign::where('external_id', $external)->exists()) {
                    MobilePushCampaign::enqueue([
                        'external_id' => $external, 'kind' => 'update',
                        'title' => 'تحديث جديد لتطبيق بلّغها',
                        'body' => 'الإصدار '.$current['version'].' متاح الآن. اضغط لتنزيل التحديث.',
                        'data' => ['version' => $current['version']],
                    ]);
                }
                return $current;
            }
            return null;
        });
    }

    private function download(string $repository, array $asset, string $path): void
    {
        File::ensureDirectoryExists(dirname($path));
        $request = Http::withHeaders(['Accept' => 'application/octet-stream', 'User-Agent' => 'Ballighha'])
            ->withOptions(['allow_redirects' => false, 'stream' => true])->connectTimeout(10)->timeout(30);
        if ($token = config('mobile_push.github_token')) $request->withToken($token);
        $response = $request->get('https://api.github.com/repos/'.$repository.'/releases/assets/'.(int) $asset['id']);
        $temporary = $path.'.part';
        try {
            if ($response->redirect()) {
                $url = $response->header('Location');
                $host = parse_url($url, PHP_URL_HOST);
                if (parse_url($url, PHP_URL_SCHEME) !== 'https' || !in_array($host, ['release-assets.githubusercontent.com', 'objects.githubusercontent.com'], true)) throw new RuntimeException('untrusted_download_redirect');
                // Do not forward the GitHub token to the download host.
                $download = Http::withOptions(['sink' => $temporary, 'allow_redirects' => false])->connectTimeout(15)->timeout(240)->get($url);
                if (!$download->successful()) throw new RuntimeException('apk_download_failed');
            } elseif ($response->successful()) {
                $stream = fopen($temporary, 'wb');
                try { stream_copy_to_stream($response->toPsrResponse()->getBody()->detach(), $stream, $asset['size'] + 1); }
                finally { fclose($stream); }
            } else throw new RuntimeException('apk_download_failed');
            if (filesize($temporary) !== (int) $asset['size']) throw new RuntimeException('apk_size_mismatch');
            if (!empty($asset['digest']) && $asset['digest'] !== 'sha256:'.hash_file('sha256', $temporary)) throw new RuntimeException('apk_digest_mismatch');
            File::move($temporary, $path);
        } finally {
            if (is_file($temporary)) File::delete($temporary);
        }
    }
}
