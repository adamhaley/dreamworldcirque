<?php

namespace Tests\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Models\User;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(ListPages::class)]
class ListPagesTest extends TestCase
{
    #[Test]
    public function it_shows_only_top_level_pages_by_default(): void
    {
        $this->actingAs(User::factory()->create());
        $parent = Page::factory()->create(['slug' => 'services']);
        $child = Page::factory()->create(['parent_id' => $parent->id, 'slug' => 'consulting']);

        Livewire::test(ListPages::class)
            ->assertCanSeeTableRecords([$parent])
            ->assertCanNotSeeTableRecords([$child]);
    }

    #[Test]
    public function it_shows_all_pages_in_path_order_on_the_all_pages_tab(): void
    {
        $this->actingAs(User::factory()->create());
        $parent = Page::factory()->create(['slug' => 'services']);
        $child = Page::factory()->create(['parent_id' => $parent->id, 'slug' => 'consulting']);
        $other = Page::factory()->create(['slug' => 'about']);

        Livewire::test(ListPages::class)
            ->set('activeTab', 'all')
            ->assertCanSeeTableRecords([$other, $parent, $child], inOrder: true);
    }
}
