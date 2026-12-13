<?php

namespace App\Filament\Admin\Resources\AssignmentGradingResource\Pages;

use App\Filament\Admin\Resources\AssignmentGradingResource;
use Filament\Resources\Pages\ViewRecord;

class ViewAssignmentGrading extends ViewRecord
{
    protected static string $resource = AssignmentGradingResource::class;

    protected static ?string $title = 'Daftar Pengerjaan Siswa';
}
