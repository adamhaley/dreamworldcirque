<?php

namespace Tests\Database\Seeders;

use App\Models\GalleryPhoto;
use App\Models\Page;
use Database\Seeders\ContentSnapshotSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(ContentSnapshotSeeder::class)]
class ContentSnapshotSeederTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->base = sys_get_temp_dir().'/content-seed-'.uniqid();

        $parent = Page::factory()->create(['title' => 'Services', 'slug' => 'services']);
        Page::factory()->create(['title' => 'Weddings', 'slug' => 'weddings', 'parent_id' => $parent->id]);
        Storage::disk('public')->put('gallery/aerial.jpg', 'aerial');
        GalleryPhoto::factory()->create(['image' => 'gallery/aerial.jpg']);

        $this->artisan('content:export', ['--path' => $this->base])->assertSuccessful();

        GalleryPhoto::query()->delete();
        Schema::withoutForeignKeyConstraints(fn () => Page::query()->delete());
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->base);

        parent::tearDown();
    }

    #[Test]
    public function it_imports_rows_with_their_original_ids_and_foreign_keys(): void
    {
        (new ContentSnapshotSeeder)->run($this->base);

        $weddings = Page::query()->where('slug', 'weddings')->firstOrFail();
        $this->assertSame('Services', Page::query()->findOrFail($weddings->parent_id)->title);
    }

    #[Test]
    public function it_copies_the_snapshot_files_to_the_public_disk(): void
    {
        (new ContentSnapshotSeeder)->run($this->base);

        Storage::disk('public')->assertExists('gallery/aerial.jpg');
    }

    #[Test]
    public function it_never_overwrites_a_table_that_already_has_rows(): void
    {
        Page::factory()->create(['title' => 'Edited in the CMS']);

        (new ContentSnapshotSeeder)->run($this->base);

        $this->assertSame(['Edited in the CMS'], Page::query()->pluck('title')->all());
    }

    #[Test]
    public function it_renders_every_page_of_the_committed_snapshot(): void
    {
        (new ContentSnapshotSeeder)->run();

        Page::query()->where('is_published', true)->get()->each(fn (Page $page) => $this->get($page->url())->assertOk());
    }
}
