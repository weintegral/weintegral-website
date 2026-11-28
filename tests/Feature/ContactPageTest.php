<?php

namespace Tests\Feature;

use Tests\TestCase;

class ContactPageTest extends TestCase
{
    public function test_contact_page_lists_offices_without_overseas_office(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertSee('Corporate Address')
            ->assertSee('Executive Office')
            ->assertDontSee('Overseas Office');
    }
}
