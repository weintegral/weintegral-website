<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Sign-in is found from the footer only; the marketing header stays as it was.
 */
class SiteLoginLinkTest extends TestCase
{
    public function test_the_footer_links_to_login(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $footer = substr($html, strpos($html, 'id="site-footer"'));
        $header = substr($html, 0, strpos($html, 'id="site-footer"'));

        $this->assertStringContainsString('href="/login"', $footer);
        $this->assertStringNotContainsString('href="/login"', $header);
    }
}
