<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileUiTest extends TestCase
{
    public function test_settings_does_not_expose_developer_tools_or_session_token(): void
    {
        $this->get('/settings')
            ->assertOk()
            ->assertSee('تغيير كلمة المرور')
            ->assertDontSee('توكن الجلسة')
            ->assertDontSee('تجربة API')
            ->assertDontSee('Swagger UI');
    }

    public function test_developer_pages_are_not_available(): void
    {
        $this->get('/test-case')->assertNotFound();
        $this->get('/api/documentation')->assertNotFound();
    }

    public function test_manual_publish_remains_available(): void
    {
        $this->get('/send-status')
            ->assertOk()
            ->assertSee('نشر حالة')
            ->assertDontSee('آخر رد من الـ API');
    }
}
