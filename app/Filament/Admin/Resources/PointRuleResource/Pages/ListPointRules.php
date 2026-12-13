<?php

namespace App\Filament\Admin\Resources\PointRuleResource\Pages;

use App\Filament\Admin\Resources\PointRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPointRules extends ListRecords
{
    protected static string $resource = PointRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
