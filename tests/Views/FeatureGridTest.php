<?php

namespace Tests\Views;

use App\Enums\PageTemplate;
use App\Models\Page;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversNothing]
class FeatureGridTest extends TestCase
{
    #[Test]
    public function it_gives_each_card_link_a_distinct_aria_label_containing_its_service_title(): void
    {
        $titles = ['Acts and Shows', 'Costume Rentals', 'Corporate Events'];
        $pages = collect($titles)->map(fn (string $title): Page => Page::factory()
            ->template(PageTemplate::Service)
            ->create(['title' => $title, 'slug' => str($title)->slug()->toString()]));

        $html = (string) $this->blade('<x-feature-grid :pages="$pages" />', ['pages' => $pages]);

        preg_match_all('/<a class="preview-link"[^>]*aria-label="([^"]*)"/', $html, $matches);
        $labels = $matches[1];

        $this->assertCount(3, $labels);
        $this->assertCount(3, array_unique($labels));

        foreach ($titles as $index => $title) {
            $this->assertStringContainsString($title, $labels[$index]);
        }
    }
}
