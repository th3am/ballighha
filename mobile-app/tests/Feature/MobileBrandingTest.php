<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileBrandingTest extends TestCase
{
    public function test_native_shell_respects_device_safe_area(): void
    {
        $view = file_get_contents(resource_path('views/native/web-view-screen.blade.php'));
        $this->assertStringContainsString('<native:column fill safe-area>', $view);
        $this->assertStringNotContainsString('fullscreen', $view);
    }

    public function test_launcher_icon_has_the_required_square_dimensions(): void
    {
        $image = getimagesize(public_path('icon.png'));
        $this->assertSame(1024, $image[0]);
        $this->assertSame(1024, $image[1]);
        $this->assertSame(IMAGETYPE_PNG, $image[2]);
    }
}
