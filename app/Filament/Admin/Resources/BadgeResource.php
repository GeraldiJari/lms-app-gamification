<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\BadgeResource\Pages;
use App\Models\Badge;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Models\User;
use App\Models\UserBadge;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class BadgeResource extends Resource
{
    protected static ?string $model = Badge::class;

    protected static ?string $navigationIcon = 'heroicon-o-trophy';

    protected static ?string $navigationGroup = 'Gamification';

    protected static ?string $navigationLabel = 'Badge';

    protected static ?string $modelLabel = 'Badge';

    protected static ?string $pluralModelLabel = 'Badge';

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
        return static::canViewAny()
            && ! $record->users()->exists();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([    
            Forms\Components\Section::make('Informasi Badge')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Nama Badge')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\Textarea::make('description')
                        ->label('Deskripsi')
                        ->rows(3),

                    Forms\Components\Select::make('type')
                        ->label('Kategori Badge')
                        ->options([
                            'point' => 'Point',
                            'activity' => 'Activity',
                            'achievement' => 'Achievement',
                            'challenge' => 'Challenge',
                            'leaderboard' => 'Leaderboard',
                            'special' => 'Special',
                        ])
                        ->default('point')
                        ->required()
                        ->live(),

                    Forms\Components\Repeater::make('criteria')
                        ->label('Kriteria Badge')
                        ->schema([
                            Forms\Components\Select::make('key')
                                ->label('Jenis Kriteria')
                                ->options(fn (Forms\Get $get): array => match ($get('../../type')) {
                                    'activity' => [
                                        'materials_completed' => 'Penyelesaian Materi',
                                        'assignments_submitted' => 'Pengumpulan Tugas',
                                        'quizzes_completed' => 'Penyelesaian Kuis',
                                    ],
                                    'achievement' => [
                                        'achievement_completed' => 'Achievement Diselesaikan',
                                    ],
                                    'challenge' => [
                                        'challenge_completed' => 'Challenge Diselesaikan',
                                    ],
                                    default => [],
                                })
                                ->required()
                                ->live(),

                            Forms\Components\TextInput::make('value')
                                ->label('Target')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->required()
                                ->suffix(fn (Forms\Get $get): ?string => match ($get('key')) {
                                    'materials_completed' => 'Materi',
                                    'assignments_submitted' => 'Tugas',
                                    'quizzes_completed' => 'Kuis',
                                    'achievement_completed' => 'Achievement',
                                    'challenge_completed' => 'Challenge',
                                    default => null,
                                }),
                        ])
                        ->columns(2)
                        ->addActionLabel('Tambah Kriteria')
                        ->reorderable()
                        ->defaultItems(1)
                        ->minItems(1)
                        ->visible(fn (Forms\Get $get): bool =>
                            in_array($get('type'), [
                                'activity',
                                'achievement',
                                'challenge',
                            ], true)
                        )
                        ->dehydrated(fn (Forms\Get $get): bool =>
                            in_array($get('type'), [
                                'activity',
                                'achievement',
                                'challenge',
                            ], true)
                        )
                        ->helperText('Semua kriteria harus terpenuhi untuk memperoleh Badge.'),
          
                    Forms\Components\Group::make()
                        ->schema([
                            Forms\Components\Select::make('rank')
                                ->label('Target Peringkat')
                                ->options([
                                    1 => 'Top 1',
                                    3 => 'Top 3',
                                    5 => 'Top 5',
                                    10 => 'Top 10',
                                ])
                                ->default(1)
                                ->required(),

                            Forms\Components\Select::make('period')
                                ->label('Periode Leaderboard')
                                ->options([
                                    'daily' => 'Harian',
                                    'weekly' => 'Mingguan',
                                    'monthly' => 'Bulanan',
                                    'all_time' => 'Keseluruhan (All Time)',
                                ])
                                ->default('weekly')
                                ->required(),
                        ])
                        ->columns(2)
                        ->statePath('criteria')
                        ->visible(fn (Forms\Get $get): bool =>
                            $get('type') === 'leaderboard'
                        )
                        ->dehydrated(fn (Forms\Get $get): bool =>
                            $get('type') === 'leaderboard'
                        ),

                    Forms\Components\Placeholder::make('special_info')
                        ->label('Penghargaan Khusus')
                        ->content('Badge ini diberikan secara manual oleh Admin atau Teacher.')
                        ->visible(fn (Forms\Get $get): bool =>
                            $get('type') === 'special'
                        ),

                    Forms\Components\TextInput::make('icon')
                        ->label('Emoji Badge')
                        ->maxLength(30)
                        ->placeholder('🏆')
                        ->helperText('Contoh: 🏆 🎯 📚 ⭐'),

                    Forms\Components\FileUpload::make('image_path')
                        ->label('Gambar Badge')
                        ->disk('public')
                        ->directory('badges')
                        ->visibility('public')
                        ->acceptedFileTypes([
                            'image/png',
                            'image/jpeg',
                            'image/svg+xml',
                            'image/webp',
                        ])
                        ->maxSize(2048)
                        ->imagePreviewHeight('150')
                        ->helperText('PNG, JPG, SVG, atau WebP. Maksimal 2 MB.'),

                    Forms\Components\Select::make('rarity')
                        ->label('Tingkat Kelangkaan')
                        ->options([
                            'common' => 'Common',
                            'rare' => 'Rare',
                            'epic' => 'Epic',
                            'legendary' => 'Legendary',
                        ])
                        ->default('common')
                        ->required(),

                    Forms\Components\TextInput::make('required_points')
                        ->label('Syarat Total Poin')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required()
                        ->visible(fn (Forms\Get $get): bool =>
                            $get('type') === 'point'
                        ),

                    Forms\Components\Toggle::make('is_active')
                        ->label('Badge Aktif')
                        ->default(true),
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

                Tables\Columns\TextColumn::make('icon')
                    ->label('Emoji'),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Badge')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Kategori')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'point' => 'info',
                        'activity' => 'success',
                        'achievement' => 'warning',
                        'challenge' => 'primary',
                        'leaderboard' => 'danger',
                        'special' => 'gray',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('rarity')
                    ->label('Rarity')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'common' => 'gray',
                        'rare' => 'info',
                        'epic' => 'warning',
                        'legendary' => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('required_points')
                    ->label('Syarat Poin')
                    ->suffix(' pts')
                    ->visible(fn (?Badge $record): bool => $record?->type === 'point'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->actions([
                Tables\Actions\Action::make('awardSpecialBadge')
                    ->label('Berikan Badge')
                    ->icon('heroicon-o-gift')
                    ->color('success')
                    ->visible(fn (Badge $record): bool =>
                        $record->type === 'special'
                        && $record->is_active
                    )
                    ->form([
                        Forms\Components\Select::make('user_ids')
                            ->label('Pilih Mahasiswa')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->options(fn (): array =>
                                User::query()
                                    ->where('role', 'student')
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all()
                            )
                            ->required()
                            ->helperText('Pilih satu atau beberapa mahasiswa penerima Badge.'),
                    ])
                    ->modalHeading('Berikan Badge Special')
                    ->modalDescription('Badge akan ditambahkan ke koleksi mahasiswa yang dipilih.')
                    ->modalSubmitActionLabel('Berikan Badge')
                    ->requiresConfirmation()
                    ->action(function (Badge $record, array $data): void {
                        $awarded = 0;
                        $alreadyOwned = 0;

                        DB::transaction(function () use (
                            $record,
                            $data,
                            &$awarded,
                            &$alreadyOwned
                        ): void {
                            // Pastikan Badge masih termasuk kategori Special dan aktif.
                            if ($record->type !== 'special' || ! $record->is_active) {
                                throw new \Illuminate\Auth\Access\AuthorizationException(
                                    'Badge ini tidak dapat diberikan.'
                                );
                            }

                            // Ambil hanya akun dengan role student.
                            $students = User::query()
                                ->where('role', 'student')
                                ->whereIn('id', $data['user_ids'])
                                ->get();

                            foreach ($students as $student) {
                                $userBadge = UserBadge::firstOrCreate(
                                    [
                                        'user_id' => $student->id,
                                        'badge_id' => $record->id,
                                    ],
                                    [
                                        'earned_at' => now(),
                                    ]
                                );

                                if ($userBadge->wasRecentlyCreated) {
                                    $awarded++;
                                } else {
                                    $alreadyOwned++;
                                }
                            }
                        });

                        if ($awarded > 0) {
                            Notification::make()
                                ->success()
                                ->title('Badge berhasil diberikan')
                                ->body("{$awarded} mahasiswa menerima Badge baru.")
                                ->send();
                        }

                        if ($alreadyOwned > 0) {
                            Notification::make()
                                ->warning()
                                ->title('Sebagian mahasiswa sudah memiliki Badge')
                                ->body("{$alreadyOwned} mahasiswa tidak menerima duplikat Badge.")
                                ->send();
                        }

                        if ($awarded === 0 && $alreadyOwned === 0) {
                            Notification::make()
                                ->danger()
                                ->title('Tidak ada Badge yang diberikan')
                                ->body('Tidak ditemukan mahasiswa yang valid.')
                                ->send();
                        }
                    }),

                Tables\Actions\EditAction::make(),

                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Badge $record): bool =>
                        static::canDelete($record)
                    ),
            ])
            ->defaultSort('required_points');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBadges::route('/'),
            'create' => Pages\CreateBadge::route('/create'),
            'edit' => Pages\EditBadge::route('/{record}/edit'),
        ];
    }
}
