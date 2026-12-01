<?php

namespace Tests\Http\Controllers;

use App\Enums\PageTemplate;
use App\Http\Controllers\PageController;
use App\Models\GalleryPhoto;
use App\Models\Page;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(PageController::class)]
class LazyImageLoadingTest extends TestCase
{
    #[Test]
    public function it_lazy_loads_every_carousel_slide_image_except_the_first(): void
    {
        Page::factory()->home()->create();
        GalleryPhoto::factory()->count(3)->inHomepageCarousel()->create();

        $html = $this->get('/')->assertOk()->getContent();

        preg_match_all('/<img\b[^>]*\/storage\/[^>]*>/', $html, $matches);
        $images = $matches[0];

        $this->assertCount(3, $images);
        $this->assertStringNotContainsString('loading="lazy"', $images[0]);
        $this->assertStringContainsString('loading="lazy"', $images[1]);
        $this->assertStringContainsString('loading="lazy"', $images[2]);
    }

    #[Test]
    public function it_lazy_loads_every_gallery_lightbox_image(): void
    {
        Page::factory()->template(PageTemplate::Gallery)->create(['slug' => 'gallery']);
        GalleryPhoto::factory()->count(3)->create();

        $html = $this->get('/gallery/')->assertOk()->getContent();

        preg_match_all('/<figure class="gallery-modal-figure">\s*(<img\b[^>]*>)/', $html, $matches);

        $this->assertCount(3, $matches[1]);
        foreach ($matches[1] as $image) {
            $this->assertStringContainsString('loading="lazy"', $image);
        }
    }
}
