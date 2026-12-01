<?php

namespace Tests\Actions;

use App\Actions\GenerateImageVariantsAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(GenerateImageVariantsAction::class)]
class GenerateImageVariantsActionTest extends TestCase
{
    private function fakeImage(string $path, int $width, int $height): void
    {
        Storage::disk('public')->putFileAs(dirname($path), UploadedFile::fake()->image(basename($path), $width, $height), basename($path));
    }

    #[Test]
    public function it_maps_an_original_path_and_width_to_its_variant_path(): void
    {
        $this->assertSame('pages/foo-1000w.webp', GenerateImageVariantsAction::variantPathFor('pages/foo.jpg', 1000));
    }

    #[Test]
    public function it_writes_webp_variants_at_each_width_beside_the_original(): void
    {
        Storage::fake('public');
        $this->fakeImage('pages/foo.jpg', 2400, 1200);

        (new GenerateImageVariantsAction)('pages/foo.jpg');

        foreach ([1000 => 500, 2000 => 1000] as $width => $height) {
            $size = getimagesizefromstring(Storage::disk('public')->get("pages/foo-{$width}w.webp"));
            $this->assertSame([$width, $height, 'image/webp'], [$size[0], $size[1], $size['mime']]);
        }
    }

    #[Test]
    public function it_leaves_the_original_untouched(): void
    {
        Storage::fake('public');
        $this->fakeImage('pages/foo.jpg', 2400, 1200);
        $original = Storage::disk('public')->get('pages/foo.jpg');

        (new GenerateImageVariantsAction)('pages/foo.jpg');

        $this->assertSame($original, Storage::disk('public')->get('pages/foo.jpg'));
    }

    #[Test]
    public function it_never_upscales_an_original_narrower_than_a_variant_width(): void
    {
        Storage::fake('public');
        $this->fakeImage('pages/small.jpg', 800, 600);

        (new GenerateImageVariantsAction)('pages/small.jpg');

        foreach ([1000, 2000] as $width) {
            $size = getimagesizefromstring(Storage::disk('public')->get("pages/small-{$width}w.webp"));
            $this->assertSame([800, 600], [$size[0], $size[1]]);
        }
    }

    #[Test]
    public function it_does_nothing_when_the_file_is_missing(): void
    {
        Storage::fake('public');

        (new GenerateImageVariantsAction)('pages/missing.jpg');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    #[Test]
    public function it_does_nothing_when_the_path_is_empty(): void
    {
        Storage::fake('public');

        (new GenerateImageVariantsAction)(null);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
