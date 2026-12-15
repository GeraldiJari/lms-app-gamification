<?php

namespace App\Filament\Admin\Resources\AchievementResource\Pages;

use App\Filament\Admin\Resources\AchievementResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAchievement extends CreateRecord
{
    protected static string $resource = AchievementResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['criteria'] = $data['criteria'] ?? [];

        return $data;
    }
}
