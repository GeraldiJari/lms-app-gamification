<?php

namespace App\Filament\Admin\Resources\AssignmentGradingResource\Pages;

use App\Filament\Admin\Resources\AssignmentGradingResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAssignmentGrading extends EditRecord
{
    protected static string $resource = AssignmentGradingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
