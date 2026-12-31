<?php

namespace Tests\Feature;

use Tests\TestCase;

class ThemePreferenceTest extends TestCase
{
    public function test_dashboard_and_auth_pages_include_theme_toggle_and_early_preference(): void
    {
        foreach (['/dashboard', '/login', '/register'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('wha_story_theme')
                ->assertSee('تفعيل الوضع الداكن')
                ->assertSee('تفعيل الوضع الفاتح');
        }
    }
}
