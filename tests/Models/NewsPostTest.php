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
}
