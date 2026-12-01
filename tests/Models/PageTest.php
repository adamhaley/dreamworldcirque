<?php

namespace Tests\Models;

use App\Actions\GenerateImageVariantsAction;
use App\Enums\PageTemplate;
use App\Models\Page;
use Generator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(Page::class)]
class PageTest extends TestCase
{
    #[Test]
    public function it_gives_the_home_page_the_root_url(): void
    {
        $home = Page::factory()->home()->create();

        $this->assertSame('/', $home->url());
    }

    #[Test]
    public function it_nests_a_child_url_under_its_parent(): void
    {
        $services = Page::factory()->create(['slug' => 'services']);

        $child = Page::factory()->create(['parent_id' => $services->id, 'slug' => 'aerial-acts']);

        $this->assertSame('/services/aerial-acts/', $child->url());
    }

    #[Test]
    public function it_recomputes_descendant_paths_when_a_parent_slug_changes(): void
    {
        $services = Page::factory()->template(PageTemplate::ServicesIndex)->create(['slug' => 'services']);
        $child = Page::factory()->create(['parent_id' => $services->id, 'slug' => 'aerial-acts']);
        $grandchild = Page::factory()->create(['parent_id' => $child->id, 'slug' => 'silks']);

        $services->update(['slug' => 'what-we-do']);

        $this->assertSame('what-we-do/aerial-acts/silks', $grandchild->fresh()->path);
    }

    #[Test]
    public function it_lists_all_descendant_ids(): void
    {
        $parent = Page::factory()->create();
        $child = Page::factory()->create(['parent_id' => $parent->id]);
        $grandchild = Page::factory()->create(['parent_id' => $child->id]);

        $ids = $parent->descendantIds();

        $this->assertEqualsCanonicalizing([$child->id, $grandchild->id], $ids);
    }

    #[Test]
    public function it_generates_an_og_image_composite_when_the_hero_image_is_set_on_save(): void
    {
        Storage::fake('public');
        $gdImage = imagecreatetruecolor(400, 300);
        ob_start();
        imagejpeg($gdImage);
        Storage::disk('public')->put('pages/hero.jpg', ob_get_clean());
        imagedestroy($gdImage);

        $page = Page::factory()->create(['hero_image' => 'pages/hero.jpg']);

        Storage::disk('public')->assertExists(Page::ogImageStoragePathFor($page->id));
    }

    #[Test]
    public function it_regenerates_the_og_image_composite_when_the_og_cta_changes(): void
    {
        Storage::fake('public');
        $gdImage = imagecreatetruecolor(400, 300);
        ob_start();
        imagejpeg($gdImage);
        Storage::disk('public')->put('pages/hero.jpg', ob_get_clean());
        imagedestroy($gdImage);
        $page = Page::factory()->create(['hero_image' => 'pages/hero.jpg']);
        $path = Page::ogImageStoragePathFor($page->id);
        Storage::disk('public')->delete($path);
        Storage::disk('public')->assertMissing($path);

        $page->update(['og_cta' => 'Book Your Signature Moment']);

        Storage::disk('public')->assertExists($path);
    }

    #[Test]
    public function it_does_not_generate_an_og_image_composite_without_a_hero_image(): void
    {
        Storage::fake('public');

        $page = Page::factory()->create(['hero_image' => null]);

        Storage::disk('public')->assertMissing(Page::ogImageStoragePathFor($page->id));
    }

    #[Test]
    public function it_prefers_the_dedicated_card_image_over_the_hero_image(): void
    {
        $page = Page::factory()->create(['hero_image' => 'pages/hero.jpg', 'card_image' => 'pages/card.jpg']);

        $this->assertSame('pages/card.jpg', $page->resolvedCardImage());
    }

    #[Test]
    public function it_falls_back_to_the_hero_image_when_no_card_image_is_set(): void
    {
        $page = Page::factory()->create(['hero_image' => 'pages/hero.jpg', 'card_image' => null]);

        $this->assertSame('pages/hero.jpg', $page->resolvedCardImage());
    }

    #[Test]
    public function it_has_no_card_image_when_neither_is_set(): void
    {
        $page = Page::factory()->create(['hero_image' => null, 'card_image' => null]);

        $this->assertNull($page->resolvedCardImage());
    }

    public static function imageColumnProvider(): Generator
    {
        yield 'hero image' => ['hero_image'];
        yield 'circle image' => ['circle_image'];
        yield 'card image' => ['card_image'];
    }

    #[Test]
    #[DataProvider('imageColumnProvider')]
    public function it_generates_webp_variants_when_an_image_column_is_set_on_save(string $column): void
    {
        Storage::fake('public');
        Storage::disk('public')->putFileAs('pages', UploadedFile::fake()->image('photo.jpg', 1200, 800), 'photo.jpg');

        Page::factory()->create(['hero_image' => null, 'circle_image' => null, 'card_image' => null, $column => 'pages/photo.jpg']);

        Storage::disk('public')->assertExists(GenerateImageVariantsAction::variantPathFor('pages/photo.jpg', 1000));
    }

    #[Test]
    public function it_does_not_generate_webp_variants_for_the_og_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->putFileAs('pages', UploadedFile::fake()->image('og.jpg', 1200, 630), 'og.jpg');

        Page::factory()->create(['og_image' => 'pages/og.jpg']);

        Storage::disk('public')->assertMissing(GenerateImageVariantsAction::variantPathFor('pages/og.jpg', 1000));
    }
}
