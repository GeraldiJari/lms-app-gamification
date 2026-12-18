<?php

namespace App\Filament\Admin\Resources\CollectionSetResource\Pages;

use App\Filament\Admin\Resources\CollectionSetResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCollectionSet extends EditRecord
{
    protected static string $resource = CollectionSetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
