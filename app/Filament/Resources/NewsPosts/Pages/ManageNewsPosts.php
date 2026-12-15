<?php

namespace App\Filament\Resources\NewsPosts\Pages;

use App\Filament\Resources\NewsPosts\NewsPostResource;
use Filament\Resources\Pages\ManageRecords;

class ManageNewsPosts extends ManageRecords
{
    protected static string $resource = NewsPostResource::class;
}
