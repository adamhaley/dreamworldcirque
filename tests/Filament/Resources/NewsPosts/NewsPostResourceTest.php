<?php

namespace Tests\Filament\Resources\NewsPosts;

use App\Filament\Resources\NewsPosts\NewsPostResource;
use App\Filament\Resources\NewsPosts\Pages\ManageNewsPosts;
use App\Models\NewsPost;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(NewsPostResource::class)]
class NewsPostResourceTest extends TestCase
{
    #[Test]
    public function it_appears_in_the_site_navigation_group(): void
    {
        $this->assertSame('Site', NewsPostResource::getNavigationGroup());
    }

    #[Test]
    public function it_lists_records_for_editors(): void
    {
        $this->actingAs(User::factory()->create());
        $posts = NewsPost::factory()->count(2)->create();

        Livewire::test(ManageNewsPosts::class)->assertCanSeeTableRecords($posts);
    }

    #[Test]
    public function it_creates_a_post(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageNewsPosts::class)
            ->callAction(TestAction::make('create')->table(), data: [
                'title' => 'Big top news',
                'body' => 'We are **back**',
                'published_at' => now()->subHour()->toDateTimeString(),
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas(NewsPost::class, ['title' => 'Big top news', 'body' => 'We are **back**']);
    }

    #[Test]
    public function it_creates_a_post_that_opens_links_in_a_new_tab(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageNewsPosts::class)
            ->callAction(TestAction::make('create')->table(), data: [
                'title' => 'Links in new tab',
                'open_links_in_new_tab' => true,
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas(NewsPost::class, ['title' => 'Links in new tab', 'open_links_in_new_tab' => true]);
    }

    #[Test]
    public function it_rejects_more_than_five_images(): void
    {
        $this->actingAs(User::factory()->create());
        $images = array_map(fn (int $i): string => "news-posts/{$i}.jpg", range(1, 6));

        Livewire::test(ManageNewsPosts::class)
            ->callAction(TestAction::make('create')->table(), data: ['title' => 'Too many', 'images' => $images])
            ->assertHasActionErrors(['images']);
    }
}
