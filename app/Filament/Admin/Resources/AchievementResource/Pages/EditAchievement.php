<?php

namespace App\Filament\Admin\Resources\AchievementResource\Pages;

use App\Filament\Admin\Resources\AchievementResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAchievement extends EditRecord
{
    protected static string $resource = AchievementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['criteria'] = $data['criteria'] ?? [];

        return $data;
    }
}
