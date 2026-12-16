<?php

namespace Tests\Models;

use App\Models\NewsPost;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(NewsPost::class)]
class NewsPostTest extends TestCase
{
    #[Test]
    public function it_scopes_to_published_posts_newest_first(): void
    {
        $older = NewsPost::factory()->create(['published_at' => now()->subDays(3)]);
        $newer = NewsPost::factory()->create(['published_at' => now()->subDay()]);
        NewsPost::factory()->draft()->create();
        NewsPost::factory()->create(['published_at' => now()->addDay()]);

        $ids = NewsPost::published()->pluck('id')->all();

        $this->assertSame([$newer->id, $older->id], $ids);
    }

    #[Test]
    public function it_renders_markdown_body(): void
    {
        $post = NewsPost::factory()->make(['body' => '**bold**']);

        $this->assertStringContainsString('<strong>bold</strong>', $post->bodyHtml());
    }

    #[Test]
    public function it_escapes_raw_html_in_body(): void
    {
        $post = NewsPost::factory()->make(['body' => '<script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>', $post->bodyHtml());
    }

    #[Test]
    public function it_opens_all_links_in_new_tab_when_enabled(): void
    {
        $post = NewsPost::factory()->opensLinksInNewTab()->make([
            'body' => '[Contact](/contact) and [Site](https://example.com)',
        ]);

        $html = $post->bodyHtml();

        $this->assertSame(2, substr_count($html, 'target="_blank"'));
        $this->assertSame(2, substr_count($html, 'rel="noopener noreferrer"'));
        $this->assertStringContainsString('href="/contact"', $html);
        $this->assertStringContainsString('href="https://example.com"', $html);
    }

    #[Test]
    public function it_leaves_links_alone_when_disabled(): void
    {
        $post = NewsPost::factory()->make([
            'body' => '[Contact](/contact) and [Site](https://example.com)',
        ]);

        $this->assertStringNotContainsString('target=', $post->bodyHtml());
    }

    #[Test]
    public function it_still_escapes_raw_html_when_links_open_in_new_tab(): void
    {
        $post = NewsPost::factory()->opensLinksInNewTab()->make(['body' => '<script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>', $post->bodyHtml());
    }
}
