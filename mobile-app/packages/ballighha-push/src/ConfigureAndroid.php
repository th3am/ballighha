<?php

namespace Ballighha\Push;

use Native\Mobile\Plugins\Commands\NativePluginHookCommand;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ConfigureAndroid extends NativePluginHookCommand
{
    protected $signature = 'ballighha-push:configure';
    protected $description = 'Generate Android Firebase client resources (never server credentials)';

    public function handle(): int
    {
        if ($this->isIos()) return self::SUCCESS;
        $path = base_path('google-services.json');
        if (!is_file($path)) throw new RuntimeException('google-services.json is required in the mobile project root.');
        $config = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $appId = config('nativephp.app_id');
        $client = collect($config['client'] ?? [])->first(fn ($entry) => ($entry['client_info']['android_client_info']['package_name'] ?? null) === $appId);
        if (!$client) throw new RuntimeException('Firebase Android package does not match the app ID.');
        $origin = rtrim((string) config('services.story_api.url'), '/');
        if (parse_url($origin, PHP_URL_SCHEME) !== 'https') throw new RuntimeException('STORY_API_URL must use HTTPS.');
        $values = [
            'google_app_id' => $client['client_info']['mobilesdk_app_id'] ?? '',
            'gcm_defaultSenderId' => $config['project_info']['project_number'] ?? '',
            'project_id' => $config['project_info']['project_id'] ?? '',
            'google_api_key' => $client['api_key'][0]['current_key'] ?? '',
            'ballighha_server_origin' => $origin,
        ];
        $xml = new \DOMDocument('1.0', 'UTF-8');
        $root = $xml->appendChild($xml->createElement('resources'));
        foreach ($values as $name => $value) {
            if ($value === '') throw new RuntimeException('Firebase client configuration is incomplete.');
            $node = $root->appendChild($xml->createElement('string'));
            $node->setAttribute('name', $name);
            $node->setAttribute('translatable', 'false');
            $node->appendChild($xml->createTextNode((string) $value));
        }
        $xml->formatOutput = true;
        $directory = base_path('nativephp/android/app/src/main/res/values');
        File::ensureDirectoryExists($directory);
        File::put($directory.'/ballighha_firebase.xml', $xml->saveXML());
        $this->info('Firebase client resources configured. No service-account key included.');
        return self::SUCCESS;
    }
}
