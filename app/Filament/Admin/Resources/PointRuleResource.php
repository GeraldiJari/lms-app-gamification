<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PointRuleResource\Pages;
use App\Models\PointRule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PointRuleResource extends Resource
{
    protected static ?string $model = PointRule::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Gamification';

    protected static ?string $navigationLabel = 'Pengaturan Poin';

    protected static ?string $modelLabel = 'Aturan Poin';

    protected static ?string $pluralModelLabel = 'Aturan Poin';

    public static function canViewAny(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'teacher'], true);
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit($record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete($record): bool
    {
        return static::canViewAny();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Informasi Aturan')
                ->schema([
                    Forms\Components\TextInput::make('key')
                        ->label('Kode Aturan')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->regex('/^[a-z0-9_]+$/')
                        ->helperText('Gunakan huruf kecil, angka, dan underscore. Contoh: material_completed.'),

                    Forms\Components\TextInput::make('name')
                        ->label('Nama Aktivitas')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\Textarea::make('description')
                        ->label('Deskripsi')
                        ->rows(3),

                    Forms\Components\TextInput::make('points')
                        ->label('Jumlah Poin')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->required(),

                    Forms\Components\Toggle::make('is_active')
                        ->label('Aturan Aktif')
                        ->default(true),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Aktivitas')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('key')
                    ->label('Kode'),

                Tables\Columns\TextColumn::make('points')
                    ->label('Poin')
                    ->suffix(' pts')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPointRules::route('/'),
            'create' => Pages\CreatePointRule::route('/create'),
            'edit' => Pages\EditPointRule::route('/{record}/edit'),
        ];
    }
}
