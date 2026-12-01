<?php

namespace App\Models;

use App\Actions\GenerateImageVariantsAction;
use Database\Factories\GalleryPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['image', 'title', 'alt', 'caption', 'sort_order', 'in_homepage_carousel'])]
class GalleryPhoto extends Model
{
    /** @use HasFactory<GalleryPhotoFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'in_homepage_carousel' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (GalleryPhoto $galleryPhoto): void {
            if ($galleryPhoto->isDirty('image')) {
                (new GenerateImageVariantsAction)($galleryPhoto->image);
            }
        });
    }
}
