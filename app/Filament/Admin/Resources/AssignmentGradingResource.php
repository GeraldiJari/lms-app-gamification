<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AssignmentGradingResource\Pages;
use App\Filament\Admin\Resources\AssignmentGradingResource\RelationManagers\SubmissionsRelationManager;
use App\Models\Assignment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AssignmentGradingResource extends Resource
{
    protected static ?string $model = Assignment::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'Penilaian Tugas';

    protected static ?string $modelLabel = 'Assignment';

    protected static ?string $pluralModelLabel = 'Penilaian Tugas';

    protected static ?string $navigationGroup = 'Manajemen Pembelajaran';

    protected static ?int $navigationSort = 10;
    

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with('session.course')
            ->withCount('submissions');

        $user = auth()->user();

        if ($user?->role === 'teacher') {
            $query->whereHas(
                'session.course',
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
                ->label('Assignment')
                ->content(fn (?Assignment $record) => $record?->title ?? '-'),

            Forms\Components\Placeholder::make('course')
                ->label('Kelas')
                ->content(fn (?Assignment $record) =>
                    $record?->session?->course?->name ?? '-'
                ),

            Forms\Components\Placeholder::make('deadline')
                ->label('Deadline')
                ->content(fn (?Assignment $record) =>
                    $record?->deadline?->timezone('Asia/Jakarta')
                        ->format('d M Y, H:i') . ' WIB' ?? '-'
                ),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Nama Tugas')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('session.course.name')
                    ->label('Kelas')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('submissions_count')
                    ->label('Jumlah Pengumpulan')
                    ->sortable(),

                Tables\Columns\TextColumn::make('deadline')
                    ->label('Deadline')
                    ->dateTime('d M Y, H:i', timezone: 'Asia/Jakarta')
                    ->placeholder('-')
                    ->sortable(),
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
            SubmissionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssignmentGradings::route('/'),
            'view' => Pages\ViewAssignmentGrading::route('/{record}'),
        ];
    }
}
