<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The Career section and the Clients showcase were removed; their old URLs
 * permanently redirect to the home page.
 */
class RemovedPagesTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function removedPaths(): array
    {
        return [
            'clients' => ['/clients'],
            'career' => ['/career'],
            'career work culture' => ['/career/work-culture'],
            'career benefits' => ['/career/benefits'],
            'career openings' => ['/career/openings'],
        ];
    }

    #[DataProvider('removedPaths')]
    public function test_removed_page_permanently_redirects_home(string $path): void
    {
        $this->get($path)
            ->assertStatus(301)
            ->assertRedirect(route('homePage'));
    }

    public function test_header_no_longer_links_to_removed_features(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('href="/clients"', false)
            ->assertDontSee('href="/career"', false)
            ->assertDontSee('href="/blog"', false)
            ->assertDontSee('clients-slider', false);
    }
}
