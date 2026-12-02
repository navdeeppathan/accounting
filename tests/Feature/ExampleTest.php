<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_renders_public_landing_page_and_login(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('LedgerFlow')
            ->assertSee('All 22 Modules Included');

        $this->get('/login')->assertStatus(200);
    }
}
