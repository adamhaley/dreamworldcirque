<?php

namespace App\Actions;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class GenerateImageVariantsAction
{
    /** @var list<int> */
    public const array WIDTHS = [1000, 2000];

    private const int QUALITY = 80;

    /**
     * Write resized WebP copies of an image on the public disk beside the
     * original (e.g. pages/foo.jpg -> pages/foo-1000w.webp), one per entry
     * in WIDTHS. Never upscales: an original narrower than a variant's width
     * keeps its own width. The original file is left untouched. Does nothing
     * when the path is empty or the file doesn't exist.
     */
    public function __invoke(?string $path): void
    {
        $disk = Storage::disk('public');

        if (! $path || ! $disk->exists($path)) {
            return;
        }

        $manager = new ImageManager(new Driver);

        foreach (self::WIDTHS as $width) {
            $manager
                ->decodePath($disk->path($path))
                ->scaleDown(width: $width)
                ->save($disk->path(self::variantPathFor($path, $width)), quality: self::QUALITY);
        }
    }

    /** The public-disk path of an original image's WebP variant at the given width. */
    public static function variantPathFor(string $path, int $width): string
    {
        $info = pathinfo($path);
        $directory = ($info['dirname'] ?? '.') === '.' ? '' : $info['dirname'].'/';

        return "{$directory}{$info['filename']}-{$width}w.webp";
    }
}
