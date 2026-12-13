<?php

namespace App\Filament\Admin\Resources\AssignmentGradingResource\Pages;

use App\Filament\Admin\Resources\AssignmentGradingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAssignmentGradings extends ListRecords
{
    protected static string $resource = AssignmentGradingResource::class;

    protected static ?string $title = 'Penilaian Tugas';
}
