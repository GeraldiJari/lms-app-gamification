<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SessionResource\Pages;
use App\Filament\Admin\Resources\SessionResource\RelationManagers;
use App\Models\Session;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Admin\Resources\SessionResource\RelationManagers\MaterialsRelationManager;
use App\Filament\Admin\Resources\SessionResource\RelationManagers\AssignmentsRelationManager;
use App\Filament\Admin\Resources\SessionResource\RelationManagers\QuizzesRelationManager;


class SessionResource extends Resource
{
    protected static ?string $model = Session::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    // protected static bool $shouldRegisterNavigation = false;
    protected static ?string $modelLabel = 'Pertemuan Pembelajaran';

    protected static ?string $pluralModelLabel = 'Pertemuan Pembelajaran';

    protected static ?string $navigationLabel = 'Pertemuan Pembelajaran';
    protected static ?string $navigationGroup = 'Manajemen Pembelajaran';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user?->role === 'teacher') {
            $query->whereHas('course', function (Builder $courseQuery) use ($user) {
                $courseQuery->where('teacher_id', $user->id);
            });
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
        return in_array(auth()->user()?->role, ['admin', 'teacher'], true);
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();

        return $user?->role === 'admin'
            || (
                $user?->role === 'teacher'
                && (int) $record->course?->teacher_id === (int) $user->id
            );
    }

    public static function canDelete($record): bool
    {
        return static::canEdit($record);
    }

    public static function canDeleteAny(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'teacher'], true);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')
                ->label('Nama Pertemuan')
                ->required(),

            Forms\Components\TextInput::make('week_number')
                ->label('Minggu Ke')
                ->numeric()
                ->required(),

            Forms\Components\Textarea::make('description')
                ->label('Deskripsi')
                ->rows(4),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('week_number')
                    ->label('Minggu'),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MaterialsRelationManager::class,
            AssignmentsRelationManager::class,
            QuizzesRelationManager::class,

        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSessions::route('/'),
            'create' => Pages\CreateSession::route('/create'),
            'edit' => Pages\EditSession::route('/{record}/edit'),
        ];
    }
}
