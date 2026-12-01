<?php

namespace Tests\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MastheadImageTest extends TestCase
{
    #[Test]
    public function it_renders_the_hero_with_high_fetch_priority_and_intrinsic_dimensions(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('hero.jpg', 640, 480)->store('pages', 'public');
        Page::factory()->create(['slug' => 'example', 'hero_image' => $path]);

        $this->get('/example/')
            ->assertOk()
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('width="640" height="480"', false);
    }

    #[Test]
    public function it_omits_width_and_height_when_the_hero_file_is_missing(): void
    {
        Storage::fake('public');
        Page::factory()->create(['slug' => 'example', 'hero_image' => 'pages/missing.jpg']);

        $html = $this->get('/example/')->assertOk()->getContent();

        preg_match('/<img class="masthead-image"[^>]*>/', $html, $matches);

        $this->assertNotEmpty($matches);
        $this->assertStringContainsString('fetchpriority="high"', $matches[0]);
        $this->assertStringNotContainsString('width=', $matches[0]);
        $this->assertStringNotContainsString('height=', $matches[0]);
    }
}
