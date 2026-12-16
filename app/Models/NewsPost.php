<?php

namespace App\Models;

use App\Services\Markdown\OpenLinksInNewTabExtension;
use Database\Factories\NewsPostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property list<string>|null $images
 */
#[Fillable(['title', 'body', 'open_links_in_new_tab', 'images', 'published_at'])]
class NewsPost extends Model
{
    /** @use HasFactory<NewsPostFactory> */
    use HasFactory;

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

        return (string) Str::markdown($this->body ?? '', ['html_input' => 'escape', 'allow_unsafe_links' => false], $extensions);
    }
}
