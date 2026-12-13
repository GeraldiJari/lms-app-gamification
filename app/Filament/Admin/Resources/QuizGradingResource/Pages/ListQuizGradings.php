<?php

namespace App\Filament\Admin\Resources\QuizGradingResource\Pages;

use App\Filament\Admin\Resources\QuizGradingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListQuizGradings extends ListRecords
{
    protected static string $resource = QuizGradingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
