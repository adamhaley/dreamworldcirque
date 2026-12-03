<?php

namespace Tests\Console\Commands;

use App\Console\Commands\ExportContent;
use App\Models\GalleryPhoto;
use App\Models\Page;
use App\Models\Prospect;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(ExportContent::class)]
class ExportContentTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->base = sys_get_temp_dir().'/content-export-'.uniqid();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->base);

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function export(): array
    {
        $this->artisan('content:export', ['--path' => $this->base])->assertSuccessful();

        return json_decode(File::get("{$this->base}/snapshot.json"), true, flags: JSON_THROW_ON_ERROR);
    }

    #[Test]
    public function it_writes_content_tables_ordered_by_id_with_raw_json_columns(): void
    {
        Page::factory()->create(['title' => 'First', 'bullets' => ['One', 'Two']]);
        Page::factory()->create(['title' => 'Second']);

        $snapshot = $this->export();

        $this->assertSame(['First', 'Second'], array_column($snapshot['pages'], 'title'));
        $this->assertIsString($snapshot['pages'][0]['bullets']);
        $this->assertSame(['One', 'Two'], json_decode($snapshot['pages'][0]['bullets'], true));
        $this->assertArrayHasKey('exported_at', $snapshot);
    }

    #[Test]
    public function it_exports_only_the_public_content_tables(): void
    {
        Queue::fake();
        User::factory()->create();
        Prospect::factory()->create();

        $snapshot = $this->export();

        $this->assertSame([...ExportContent::Tables, 'exported_at'], array_keys($snapshot));
    }

    #[Test]
    public function it_leaves_out_unpublished_pages_and_inactive_quotes(): void
    {
        Page::factory()->create(['title' => 'Live']);
        Page::factory()->unpublished()->create(['title' => 'Draft']);
        Quote::factory()->create(['name' => 'Shown']);
        Quote::factory()->inactive()->create(['name' => 'Hidden']);

        $snapshot = $this->export();

        $this->assertSame(['Live'], array_column($snapshot['pages'], 'title'));
        $this->assertSame(['Shown'], array_column($snapshot['quotes'], 'name'));
    }

    #[Test]
    public function it_copies_the_files_the_rows_reference(): void
    {
        Storage::disk('public')->put('gallery/aerial.jpg', 'aerial');
        GalleryPhoto::factory()->create(['image' => 'gallery/aerial.jpg']);

        $this->export();

        $this->assertSame('aerial', File::get("{$this->base}/gallery/aerial.jpg"));
    }

    #[Test]
    public function it_removes_files_that_are_no_longer_referenced(): void
    {
        File::ensureDirectoryExists("{$this->base}/gallery");
        File::put("{$this->base}/gallery/stale.jpg", 'stale');

        $this->export();

        $this->assertFileDoesNotExist("{$this->base}/gallery/stale.jpg");
    }
}
