<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MarketingPagesTest extends TestCase
{
    public static function pages(): array
    {
        return array_map(fn ($path) => [$path], [
            '/', '/ai-agents', '/services', '/app-development', '/app-support', '/testing',
            '/devops', '/staffing', '/about', '/industries', '/contact', '/team',
            '/terms-of-service', '/privacy-policy',
        ]);
    }

    #[DataProvider('pages')]
    public function test_page_renders_with_the_new_shell(string $path): void
    {
        $this->get($path)
            ->assertOk()
            ->assertSee('data-site-header', false)
            ->assertSee('id="site-footer"', false)
            ->assertDontSee('bootstrapmade', false)
            ->assertDontSee('vendor/bootstrap', false);
    }

    public function test_home_page_leads_with_ai_agents(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('AI agents')
            ->assertSee('href="/ai-agents"', false)
            ->assertSee('data-island="Pipeline"', false);
    }

    public function test_ai_agents_page_explains_workflows_and_agents(): void
    {
        $this->get('/ai-agents')
            ->assertOk()
            ->assertSee('AI workflow')
            ->assertSee('AI agent')
            ->assertSee('Guardrails come standard');
    }

    public function test_no_fabricated_testimonials_remain(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertDontSee('Saul Goodman')
            ->assertDontSee('Happy Clients');
    }
}
