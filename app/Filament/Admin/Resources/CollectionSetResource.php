<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\CollectionSetResource\Pages;
use App\Filament\Admin\Resources\CollectionSetResource\RelationManagers;
use App\Models\CollectionSet;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CollectionSetResource extends Resource
{
    protected static ?string $model = CollectionSet::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Gamification';

    protected static ?string $navigationLabel = 'Collection Sets';

    protected static ?string $modelLabel = 'Collection Set';

    protected static ?string $pluralModelLabel = 'Collection Sets';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return auth()->user()?->role === 'admin'
            || auth()->user()?->role === 'teacher';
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
        return static::canViewAny()
            && ! $record->userCompletions()->exists();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([

            Forms\Components\Section::make('Informasi Collection Set')
                ->schema([

                    Forms\Components\TextInput::make('name')
                        ->label('Nama Collection Set')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\Select::make('rarity')
                        ->label('Rarity')
                        ->options([
                            'common' => 'Common',
                            'rare' => 'Rare',
                            'epic' => 'Epic',
                            'legendary' => 'Legendary',
                        ])
                        ->default('common')
                        ->required(),

                    Forms\Components\Textarea::make('description')
                        ->label('Deskripsi')
                        ->rows(3)
                        ->columnSpanFull(),

                    Forms\Components\FileUpload::make('image_path')
                        ->label('Gambar Collection Set')
                        ->image()
                        ->disk('public')
                        ->directory('collection-sets')
                        ->imageEditor()
                        ->maxSize(2048),

                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true)
                        ->helperText(
                            'Collection Set yang tidak aktif tidak ditawarkan sebagai koleksi aktif.'
                        ),

                ])
                ->columns(2),

            Forms\Components\Section::make('Periode Collection Set')
                ->description(
                    'Kosongkan tanggal jika Collection Set tidak memiliki batas waktu.'
                )
                ->schema([

                    Forms\Components\DateTimePicker::make('starts_at')
                        ->label('Tanggal Mulai')
                        ->seconds(false),

                    Forms\Components\DateTimePicker::make('ends_at')
                        ->label('Tanggal Berakhir')
                        ->seconds(false)
                        ->after('starts_at'),

                ])
                ->columns(2),

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                Tables\Columns\ImageColumn::make('image_path')
                    ->label('Gambar')
                    ->disk('public')
                    ->circular(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Collection Set')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('rarity')
                    ->label('Rarity')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'common' => 'gray',
                        'rare' => 'info',
                        'epic' => 'warning',
                        'legendary' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('items_count')
                    ->label('Jumlah Item')
                    ->counts('items'),

                Tables\Columns\TextColumn::make('user_completions_count')
                    ->label('Diselesaikan')
                    ->counts('userCompletions'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('starts_at')
                    ->label('Mulai')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('ends_at')
                    ->label('Berakhir')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

            ])
            ->filters([

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Collection Set'),

            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function ($records): void {
                            foreach ($records as $record) {
                                if (! $record->userCompletions()->exists()) {
                                    $record->delete();
                                }
                            }
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ItemsRelationManager::class,
            RelationManagers\CompletionRewardsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount(['items', 'userCompletions']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCollectionSets::route('/'),
            'create' => Pages\CreateCollectionSet::route('/create'),
            'edit' => Pages\EditCollectionSet::route('/{record}/edit'),
        ];
    }
}
