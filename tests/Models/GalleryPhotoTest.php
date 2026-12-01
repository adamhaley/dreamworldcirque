<?php

namespace Tests\Models;

use App\Actions\GenerateImageVariantsAction;
use App\Models\GalleryPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(GalleryPhoto::class)]
class GalleryPhotoTest extends TestCase
{
    #[Test]
    public function it_generates_webp_variants_when_the_image_is_set_on_save(): void
    {
        Storage::fake('public');
        Storage::disk('public')->putFileAs('gallery', UploadedFile::fake()->image('photo.jpg', 1200, 800), 'photo.jpg');

        GalleryPhoto::factory()->create(['image' => 'gallery/photo.jpg']);

        Storage::disk('public')->assertExists(GenerateImageVariantsAction::variantPathFor('gallery/photo.jpg', 1000));
        Storage::disk('public')->assertExists(GenerateImageVariantsAction::variantPathFor('gallery/photo.jpg', 2000));
    }
}
