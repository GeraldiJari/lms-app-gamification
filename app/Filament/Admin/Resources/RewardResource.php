<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\RewardResource\Pages;
use App\Models\Reward;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RewardResource extends Resource
{
    protected static ?string $model = Reward::class;

    protected static ?string $navigationIcon = 'heroicon-o-gift';

    protected static ?string $navigationGroup = 'Gamification';

    protected static ?string $navigationLabel = 'Rewards';

    protected static ?string $modelLabel = 'Reward';

    protected static ?string $pluralModelLabel = 'Rewards';

    protected static ?int $navigationSort = 4;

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
        if (! static::canViewAny()) {
            return false;
        }

        return ! $record->userRewards()->exists()
            && ! $record->collectionSetItems()->exists()
            && ! $record->collectionSetRewards()->exists()
            && ! $record->achievementRewards()->exists();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                Forms\Components\Section::make('Informasi Reward')
                    ->schema([

                        Forms\Components\TextInput::make('name')
                            ->label('Nama Item')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Select::make('type')
                            ->label('Kategori Item')
                            ->options([
                                'avatar' => 'Avatar',
                                'frame' => 'Frame',
                                'title' => 'Title',
                                'decoration' => 'Decoration',
                            ])
                            ->required()
                            ->native(false),

                        Forms\Components\Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),

                        Forms\Components\FileUpload::make('image_path')
                            ->label('Gambar Item')
                            ->image()
                            ->disk('public')
                            ->directory('rewards')
                            ->imageEditor()
                            ->maxSize(2048)
                            ->columnSpanFull(),

                        Forms\Components\Select::make('rarity')
                            ->label('Rarity')
                            ->options([
                                'common' => 'Common',
                                'rare' => 'Rare',
                                'epic' => 'Epic',
                                'legendary' => 'Legendary',
                            ])
                            ->default('common')
                            ->required()
                            ->native(false),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->helperText(
                                'Reward nonaktif tidak dapat dipilih sebagai hadiah baru.'
                            ),

                        Forms\Components\KeyValue::make('metadata')
                            ->label('Metadata')
                            ->keyLabel('Properti')
                            ->valueLabel('Nilai')
                            ->helperText(
                                'Informasi tambahan item. Opsional.'
                            )
                            ->columnSpanFull(),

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
                    ->square(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Item')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Kategori')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'avatar' => 'info',
                        'frame' => 'success',
                        'title' => 'warning',
                        'decoration' => 'primary',
                        default => 'gray',
                    })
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

                Tables\Columns\TextColumn::make('user_rewards_count')
                    ->label('Dimiliki Mahasiswa')
                    ->counts('userRewards')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable(),

            ])
            ->filters([

                Tables\Filters\SelectFilter::make('type')
                    ->label('Kategori')
                    ->options([
                        'avatar' => 'Avatar',
                        'frame' => 'Frame',
                        'title' => 'Title',
                        'decoration' => 'Decoration',
                    ]),

                Tables\Filters\SelectFilter::make('rarity')
                    ->label('Rarity')
                    ->options([
                        'common' => 'Common',
                        'rare' => 'Rare',
                        'epic' => 'Epic',
                        'legendary' => 'Legendary',
                    ]),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status'),

            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Reward $record): bool =>
                        static::canDelete($record)
                    ),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function ($records): void {
                            foreach ($records as $record) {
                                if (static::canDelete($record)) {
                                    $record->delete();
                                }
                            }
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('userRewards');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRewards::route('/'),
            'create' => Pages\CreateReward::route('/create'),
            'edit' => Pages\EditReward::route('/{record}/edit'),
        ];
    }
}
