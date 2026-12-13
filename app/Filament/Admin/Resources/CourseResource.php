<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\CourseResource\Pages;
use App\Filament\Admin\Resources\CourseResource\RelationManagers;
use App\Models\Course;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Grid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
// use App\Filament\Admin\Resources\CourseResource\RelationManagers\MaterialsRelationManager;
// use App\Filament\Admin\Resources\CourseResource\RelationManagers\AssignmentsRelationManager;
// use App\Filament\Admin\Resources\CourseResource\RelationManagers\QuizzesRelationManager;
use App\Filament\Admin\Resources\CourseResource\RelationManagers\SessionsRelationManager;
use Filament\Forms\Components\Hidden;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $modelLabel = 'Kursus';
    protected static ?string $pluralModelLabel = 'Kursus';
    protected static ?string $navigationLabel = 'Kursus';
    protected static ?string $navigationGroup = 'Manajemen Pembelajaran';

    // public static function form(Form $form): Form
    // {
    //     return $form->schema([
    //         Section::make('Informasi Course')
    //             ->schema([
    //                 TextInput::make('name')
    //                     ->label('Nama Course')
    //                     ->required()
    //                     ->maxLength(255),

    //                 Textarea::make('description')
    //                     ->label('Deskripsi')
    //                     ->rows(3),

    //                 Select::make('teacher_id')
    //                     ->label('Pengajar')
    //                     ->relationship('users', 'name')
    //                     ->searchable()
    //                     ->preload()
    //                     ->required(),
    //             ])
    //             ->columns(2),
    //     ]);
    // }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user?->role === 'teacher') {
            $query->where('teacher_id', $user->id);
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
                && (int) $record->teacher_id === (int) $user->id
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
            Grid::make(3)
                ->schema([
                    
                    // FORM INPUT
                    Section::make('Informasi Course')
                        ->schema([
                            TextInput::make('name')
                                ->label('Nama Course')
                                ->required()
                                ->live()
                                ->maxLength(255),

                            TextInput::make('join_code')
                                ->label('Enrollment Key')
                                ->readOnly()
                                ->dehydrated(false)
                                ->visibleOn('edit')
                                ->helperText('Bagikan kode ini kepada siswa agar mereka dapat bergabung.'),

                            Textarea::make('description')
                                ->label('Deskripsi')
                                ->rows(4)
                                ->live(),

                            Select::make('teacher_id')
                                ->label('Pengajar')
                                ->relationship(
                                    name: 'teacher',
                                    titleAttribute: 'name',
                                    modifyQueryUsing: fn ($query) =>
                                        $query->where('role', 'teacher', 'admin')
                                )
                                ->searchable()
                                ->preload()
                                ->required(),
                        ])
                        // ->columnSpan(2),
                ])
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Course')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('description')
                    ->limit(30),

                TextColumn::make('teacher.name')
                    ->label('Pengajar'),

                TextColumn::make('join_code')
                    ->label('Enrollment Key')
                    ->copyable()
            ])
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
            // MaterialsRelationManager::class,
            // AssignmentsRelationManager::class,
            // QuizzesRelationManager::class,
            SessionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourses::route('/'),
            'create' => Pages\CreateCourse::route('/create'),
            'edit' => Pages\EditCourse::route('/{record}/edit'),
        ];
    }
}
