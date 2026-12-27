<?php

namespace App\Models;

use App\Services\Markdown\OpenLinksInNewTabExtension;
use Database\Factories\NewsPostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property list<string>|null $images
 */
#[Fillable(['title', 'body', 'open_links_in_new_tab', 'images', 'published_at'])]
class NewsPost extends Model
{
    /** @use HasFactory<NewsPostFactory> */
    use HasFactory;

    public const MAX_IMAGES = 5;

    private const PHOTO_TAG = '/\[\[photo_(\d+)\]\]/';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'images' => 'array',
            'open_links_in_new_tab' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<NewsPost>  $query
     * @return Builder<NewsPost>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at');
    }

    public function bodyHtml(): string
    {
        $extensions = $this->open_links_in_new_tab ? [new OpenLinksInNewTabExtension] : [];
        $html = (string) Str::markdown($this->body ?? '', ['html_input' => 'escape', 'allow_unsafe_links' => false], $extensions);
        $images = $this->displayableImages();

        // A paragraph of nothing but tags becomes one row of photos per line.
        $html = preg_replace_callback('/<p>((?:\s*\[\[photo_\d+\]\])+)\s*<\/p>/', function (array $match) use ($images): string {
            return collect(explode("\n", $match[1]))
                ->map(function (string $line) use ($images): string {
                    preg_match_all(self::PHOTO_TAG, $line, $numbers);
                    $row = array_filter(array_map(fn (string $number): ?string => $images[(int) $number - 1] ?? null, $numbers[1]));

                    return $row === [] ? '' : '<figure class="news-post-figure" data-count="'.count($row).'">'
                        .implode('', array_map($this->imageTag(...), $row)).'</figure>';
                })
                ->implode('');
        }, $html);

        return preg_replace_callback(self::PHOTO_TAG, function (array $match) use ($images): string {
            $image = $images[(int) $match[1] - 1] ?? null;

            return $image === null ? '' : $this->imageTag($image);
        }, $html);
    }

    /**
     * The photo shown above the body: the first one, unless the body places it.
     */
    public function leadImage(): ?string
    {
        $images = $this->displayableImages();

        return in_array(1, $this->placedPhotoNumbers(), true) ? null : ($images[0] ?? null);
    }

    /**
     * The photos shown in a strip below the body: all but the lead and any the body places.
     *
     * @return list<string>
     */
    public function stripImages(): array
    {
        $placed = $this->placedPhotoNumbers();

        return array_values(array_filter(
            array_slice($this->displayableImages(), 1),
            fn (int $index): bool => ! in_array($index + 2, $placed, true),
            ARRAY_FILTER_USE_KEY,
        ));
    }

    /**
     * @return list<string>
     */
    private function displayableImages(): array
    {
        return array_slice($this->images ?? [], 0, self::MAX_IMAGES);
    }

    /**
     * @return list<int>
     */
    private function placedPhotoNumbers(): array
    {
        preg_match_all(self::PHOTO_TAG, $this->body ?? '', $matches);

        return array_map('intval', $matches[1]);
    }

    private function imageTag(string $image): string
    {
        return '<img src="'.e(Storage::disk('public')->url($image)).'" alt="'.e($this->title).'" loading="lazy">';
    }
}
