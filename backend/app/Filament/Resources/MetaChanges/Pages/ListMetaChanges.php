<?php

namespace App\Filament\Resources\MetaChanges\Pages;

use App\Filament\Resources\MetaChanges\MetaChangeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMetaChanges extends ListRecords
{
    protected static string $resource = MetaChangeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
