<?php

namespace Tests\Feature;

use Tests\TestCase;

class CurrentStatusesPageTest extends TestCase
{
    public function test_current_statuses_page_renders_with_number_and_scope_controls(): void
    {
        $this->withoutVite();

        $this->get('/current-statuses?session=1')
            ->assertOk()
            ->assertSee('الحالات الحالية')
            ->assertSee('currentStatusesPage()')
            ->assertSee('رقم الواتساب')
            ->assertSee('كل الحالات');
    }
}
