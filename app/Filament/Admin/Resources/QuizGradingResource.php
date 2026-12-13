<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\QuizGradingResource\Pages;
use App\Filament\Admin\Resources\QuizGradingResource\RelationManagers\AttemptsRelationManager;
use App\Models\Quiz;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
// use App\Filament\Admin\Resources\QuizGradingResource\RelationManagers\AttemptsRelationManager;

class QuizGradingResource extends Resource
{
    protected static ?string $model = Quiz::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Penilaian Quiz';

    protected static ?string $modelLabel = 'Quiz';

    protected static ?string $pluralModelLabel = 'Penilaian Quiz';

    protected static ?string $navigationGroup = 'Manajemen Pembelajaran';

    protected static ?int $navigationSort = 11;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with('course')
            ->withCount('attempts');

        $user = auth()->user();

        if ($user?->role === 'teacher') {
            $query->whereHas(
                'course',
                fn (Builder $courseQuery) =>
                    $courseQuery->where('teacher_id', $user->id)
            );
        } elseif ($user?->role !== 'admin') {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function canViewAny(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'teacher'], true);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Placeholder::make('title')
                ->label('Quiz')
                ->content(fn (?Quiz $record) => $record?->title ?? '-'),

            Forms\Components\Placeholder::make('course')
                ->label('Kelas')
                ->content(fn (?Quiz $record) =>
                    $record?->course?->name
                    ?? $record?->session?->course?->name
                    ?? '-'
                ),

            Forms\Components\Placeholder::make('auto_scoring')
                ->label('Penilaian Otomatis')
                ->content(fn (?Quiz $record) =>
                    $record?->auto_scoring ? 'Aktif' : 'Tidak aktif'
                ),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Nama Quiz')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('session.course.name')
                    ->label('Kelas')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('attempts_count')
                    ->label('Jumlah Pengerjaan')
                    ->sortable(),

                Tables\Columns\IconColumn::make('auto_scoring')
                    ->label('Penilaian Otomatis')
                    ->boolean(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Lihat Pengerjaan')
                    ->icon('heroicon-o-eye'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            AttemptsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuizGradings::route('/'),
            'view' => Pages\ViewQuizGrading::route('/{record}'),
        ];
    }
}
