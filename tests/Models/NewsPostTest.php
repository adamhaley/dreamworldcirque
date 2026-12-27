<?php

namespace Tests\Models;

use App\Models\NewsPost;
use Illuminate\Support\Facades\Storage;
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
    public function it_leads_with_the_first_image_and_strips_the_rest_when_no_photos_are_placed(): void
    {
        $post = NewsPost::factory()->make(['body' => 'No tags here.', 'images' => ['one.jpg', 'two.jpg', 'three.jpg']]);

        $this->assertSame(['one.jpg', ['two.jpg', 'three.jpg']], [$post->leadImage(), $post->stripImages()]);
    }

    #[Test]
    public function it_places_a_tagged_photo_in_the_body(): void
    {
        $post = NewsPost::factory()->make(['body' => "Intro.\n\n[[photo_2]]\n\nOutro.", 'images' => ['one.jpg', 'two.jpg']]);

        $this->assertStringContainsString(
            '<figure class="news-post-figure" data-count="1"><img src="'.Storage::disk('public')->url('two.jpg').'"',
            $post->bodyHtml(),
        );
    }

    #[Test]
    public function it_puts_photos_tagged_on_the_same_line_in_one_row(): void
    {
        $post = NewsPost::factory()->make(['body' => '[[photo_2]] [[photo_3]]', 'images' => ['one.jpg', 'two.jpg', 'three.jpg']]);

        $this->assertSame(1, substr_count($post->bodyHtml(), '<figure class="news-post-figure" data-count="2">'));
    }

    #[Test]
    public function it_gives_each_line_of_tags_its_own_row(): void
    {
        $post = NewsPost::factory()->make(['body' => "[[photo_1]]\n[[photo_2]] [[photo_3]]", 'images' => ['one.jpg', 'two.jpg', 'three.jpg']]);

        $html = $post->bodyHtml();

        $this->assertSame(
            [1, 1],
            [substr_count($html, 'data-count="1"'), substr_count($html, 'data-count="2"')],
        );
    }

    #[Test]
    public function it_sizes_a_row_by_the_photos_that_exist(): void
    {
        $post = NewsPost::factory()->make(['body' => '[[photo_2]] [[photo_9]]', 'images' => ['one.jpg', 'two.jpg']]);

        $this->assertStringContainsString('<figure class="news-post-figure" data-count="1">', $post->bodyHtml());
    }

    #[Test]
    public function it_leaves_placed_photos_out_of_the_strip(): void
    {
        $post = NewsPost::factory()->make(['body' => '[[photo_2]]', 'images' => ['one.jpg', 'two.jpg', 'three.jpg']]);

        $this->assertSame(['three.jpg'], $post->stripImages());
    }

    #[Test]
    public function it_has_no_lead_image_when_the_first_photo_is_placed(): void
    {
        $post = NewsPost::factory()->make(['body' => '[[photo_1]]', 'images' => ['one.jpg', 'two.jpg']]);

        $this->assertNull($post->leadImage());
    }

    #[Test]
    public function it_drops_tags_for_photos_that_do_not_exist(): void
    {
        $post = NewsPost::factory()->make(['body' => "Hello.\n\n[[photo_7]]", 'images' => ['one.jpg']]);

        $this->assertStringNotContainsString('photo_7', $post->bodyHtml());
    }

    #[Test]
    public function it_still_escapes_raw_html_when_links_open_in_new_tab(): void
    {
        $post = NewsPost::factory()->opensLinksInNewTab()->make(['body' => '<script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>', $post->bodyHtml());
    }
}
