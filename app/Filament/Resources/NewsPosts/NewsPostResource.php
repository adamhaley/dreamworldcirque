<?php

namespace App\Filament\Resources\NewsPosts;

use App\Filament\Resources\NewsPosts\Pages\ManageNewsPosts;
use App\Models\NewsPost;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class NewsPostResource extends Resource
{
    protected static ?string $model = NewsPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?string $navigationLabel = 'Latest news';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('title')->required(),
            DateTimePicker::make('published_at')
                ->label('Publish date')
                ->helperText('Leave empty to keep this post as a draft.'),
            MarkdownEditor::make('body')
                ->helperText('To place a photo in the text, put [[photo_2]] on its own line (numbers follow the order of the images below). Tags on the same line, like [[photo_2]] [[photo_3]], sit side by side. Photo 1 shows above the text and the rest in a strip below, unless you place them.'),
            Toggle::make('open_links_in_new_tab')
                ->label('Open links in a new tab')
                ->helperText('When on, every link in the body opens in a new browser tab.')
                ->default(false),
            FileUpload::make('images')
                ->image()
                ->multiple()
                ->reorderable()
                ->maxFiles(NewsPost::MAX_IMAGES)
                ->disk('public')
                ->directory('news-posts')
                ->visibility('public'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                ImageColumn::make('images')->disk('public')->limit(1)->imageHeight(48),
                TextColumn::make('title')->wrap(),
                TextColumn::make('published_at')->dateTime()->sortable()->placeholder('Draft'),
            ])
            ->headerActions([
                CreateAction::make()->slideOver(),
            ])
            ->recordActions([
                EditAction::make()->slideOver(),
                DeleteAction::make(),
            ])
            ->recordAction('edit');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageNewsPosts::route('/'),
        ];
    }
}
