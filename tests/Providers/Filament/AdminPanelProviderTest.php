<?php

namespace Tests\Providers\Filament;

use App\Providers\Filament\AdminPanelProvider;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(AdminPanelProvider::class)]
class AdminPanelProviderTest extends TestCase
{
    #[Test]
    public function it_opens_global_search_with_command_k_or_ctrl_k(): void
    {
        $this->assertSame(
            ['command+k', 'ctrl+k'],
            Filament::getPanel('admin')->getGlobalSearchKeyBindings(),
        );
    }
}
