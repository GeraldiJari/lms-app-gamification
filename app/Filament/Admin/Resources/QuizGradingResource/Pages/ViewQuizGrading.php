<?php

namespace App\Filament\Admin\Resources\QuizGradingResource\Pages;

use App\Filament\Admin\Resources\QuizGradingResource;
use Filament\Resources\Pages\ViewRecord;

class ViewQuizGrading extends ViewRecord
{
    protected static string $resource = QuizGradingResource::class;

    protected static ?string $title = 'Daftar Pengerjaan Siswa';
}
