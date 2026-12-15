<?php

namespace Tests\Database\Migrations;

use App\Enums\PageTemplate;
use App\Models\Page;
use Database\Seeders\ContentSnapshotSeeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversNothing]
class AddLatestNewsPageTest extends TestCase
{
    private function runMigration(): void
    {
        $migration = require database_path('migrations/2026_12_15_161353_add_latest_news_page.php');
        $migration->up();
    }

    private function topLevel(string $slug, int $sortOrder): Page
    {
        return Page::factory()->create([
            'parent_id' => null,
            'slug' => $slug,
            'path' => $slug,
            'sort_order' => $sortOrder,
        ]);
    }

    #[Test]
    public function it_adds_the_page_between_about_and_services(): void
    {
        $this->topLevel('about', 0);
        $services = $this->topLevel('services', 1);
        $contact = $this->topLevel('contact', 2);

        $this->runMigration();

        $news = Page::query()->where('path', 'latest-news')->firstOrFail();
        $this->assertSame(PageTemplate::News, $news->template);
        $this->assertFalse($news->is_published);
        $this->assertTrue($news->show_in_nav);
        $this->assertSame(1, $news->sort_order);
        $this->assertSame(2, $services->fresh()->sort_order);
        $this->assertSame(3, $contact->fresh()->sort_order);
    }

    #[Test]
    public function publishing_the_page_is_the_only_step_needed_to_show_it_and_its_nav_link(): void
    {
        $this->topLevel('about', 0);
        $this->topLevel('services', 1);

        $this->runMigration();

        $this->get('/about/')->assertOk()->assertDontSee('href="/latest-news/"', false);
        $this->get('/latest-news/')->assertNotFound();

        Page::query()->where('path', 'latest-news')->update(['is_published' => true]);

        $this->get('/about/')->assertOk()->assertSee('href="/latest-news/"', false);
        $this->get('/latest-news/')->assertOk();
    }

    #[Test]
    public function it_is_idempotent(): void
    {
        $this->topLevel('about', 0);
        $this->topLevel('services', 1);

        $this->runMigration();
        $this->runMigration();

        $this->assertSame(1, Page::query()->where('path', 'latest-news')->count());
    }

    #[Test]
    public function it_does_nothing_without_about_and_services_pages(): void
    {
        $this->runMigration();

        $this->assertSame(0, Page::query()->count());
    }

    #[Test]
    public function the_committed_snapshot_places_the_page_between_about_and_services(): void
    {
        Storage::fake('public');
        Schema::withoutForeignKeyConstraints(fn () => Page::query()->delete());

        (new ContentSnapshotSeeder)->run();

        $slugs = Page::query()->whereNull('parent_id')->where('show_in_nav', true)
            ->orderBy('sort_order')->pluck('slug')->all();
        $this->assertSame(['about', 'latest-news', 'services', 'gallery', 'faq', 'contact'], $slugs);

        $news = Page::query()->where('slug', 'latest-news')->firstOrFail();
        $this->assertSame(PageTemplate::News, $news->template);
        $this->assertFalse($news->is_published);
    }
}
