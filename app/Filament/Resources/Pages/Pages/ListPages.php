<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'top-level' => Tab::make('Top level')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull('parent_id')),
            'all' => Tab::make('All pages'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'top-level';
    }

    public function table(Table $table): Table
    {
        // Closures, because Filament caches the built table and a tab switch
        // happens after it was built.
        return parent::table($table)
            ->reorderable('sort_order', fn (): bool => $this->activeTab !== 'all')
            ->defaultSort(fn (): string => $this->activeTab === 'all' ? 'path' : 'sort_order');
    }
}
