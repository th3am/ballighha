<?php

namespace Tests\Feature;

use Tests\TestCase;

class NativePushTest extends TestCase
{
    public function test_bridge_only_exposes_an_explicit_allowlist(): void
    {
        $this->postJson('/api/native-push/anything')->assertNotFound();
        $this->postJson('/api/native-push/status')->assertOk();
    }

    public function test_settings_offer_a_user_control_without_showing_tokens(): void
    {
        $this->get('/settings')->assertOk()->assertSee('إشعارات بلّغها')->assertSee('role="switch"', false)->assertDontSee('FCM token');
    }

    public function test_local_plugin_does_not_contain_server_credentials(): void
    {
        $manifest = json_decode(file_get_contents(base_path('packages/ballighha-push/nativephp.json')), true);
        $this->assertSame(['android'], $manifest['platforms']);
        $this->assertSame('com.google.firebase.MESSAGING_EVENT', $manifest['android']['services'][0]['intent_filters'][0]['action']);
        $plugins = app(\Native\Mobile\Plugins\PluginRegistry::class)->all();
        $plugin = $plugins->first(fn ($plugin) => $plugin->name === 'ballighha/mobile-push');
        $this->assertNotEmpty($plugin->getAndroidManifest()['services']);
        $this->assertStringNotContainsString('private_key', file_get_contents(base_path('packages/ballighha-push/src/ConfigureAndroid.php')));
    }
}
