<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AchievementResource\Pages;
use App\Models\Achievement;
use App\Models\Badge;
use App\Models\Reward;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Models\User;
use App\Models\UserAchievement;
use App\Services\AchievementRewardService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class AchievementResource extends Resource
{
    protected static ?string $model = Achievement::class;

    protected static ?string $navigationIcon = 'heroicon-o-trophy';

    protected static ?string $navigationGroup = 'Gamification';

    protected static ?string $navigationLabel = 'Achievement (Beta)';

    protected static ?string $modelLabel = 'Achievement';

    protected static ?string $pluralModelLabel = 'Achievements';

    protected static ?int $navigationSort = 2;

    protected static function prepareRewardData(array $data): array
    {
        if (($data['type'] ?? null) === 'points') {
            $data['reward_id'] = null;

            $data['reward_data'] = [
                'amount' => (int) ($data['amount'] ?? 0),
            ];
        } elseif (($data['type'] ?? null) === 'item') {
            $data['reward_data'] = [];
            unset($data['amount']);
        }

        return $data;
    }

    // protected static bool $shouldRegisterNavigation = false;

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
            && ! $record->userAchievements()->exists();
    }


    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                // 1. INFORMASI ACHIEVEMENT
                Forms\Components\Section::make('Informasi Achievement')
                    ->schema([

                        Forms\Components\TextInput::make('name')
                            ->label('Nama Achievement')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),

                        Forms\Components\Select::make('type')
                            ->label('Kategori Achievement')
                            ->options([
                                'activity' => 'Activity',
                                'point' => 'Point',
                                'special' => 'Special',
                                'challenge' => 'Challenge',
                                'leaderboard' => 'Leaderboard',
                                'milestone' => 'Milestone',
                            ])
                            ->default('activity')
                            ->live()
                            ->required(),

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

                        Forms\Components\TextInput::make('icon')
                            ->label('Icon')
                            ->helperText('Contoh: heroicon-o-academic-cap')
                            ->maxLength(30),

                        Forms\Components\FileUpload::make('image_path')
                            ->label('Gambar Achievement')
                            ->image()
                            ->disk('public')
                            ->directory('achievements')
                            ->imageEditor()
                            ->maxSize(2048),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->helperText(
                                'Achievement tidak aktif tidak akan dievaluasi.'
                            ),

                    ])
                    ->columns(2),

                // 2. KRITERIA ACHIEVEMENT
                Forms\Components\Section::make('Kriteria Achievement')
                    ->description(
                        'Atur persyaratan yang harus dipenuhi untuk memperoleh Achievement.'
                    )
                    ->schema([

                        Forms\Components\Repeater::make('criteria')
                            ->label('Daftar Kriteria')
                            ->schema([

                                Forms\Components\Select::make('key')
                                    ->label('Jenis Kriteria')
                                    ->options(fn (Get $get): array => match (
                                        $get('../../type')
                                    ) {
                                        'activity' => [
                                            'materials_completed' => 'Materi Diselesaikan',
                                            'assignments_submitted' => 'Tugas Dikumpulkan',
                                            'quizzes_completed' => 'Kuis Diselesaikan',
                                        ],

                                        'point' => [
                                            'points_total' => 'Total Points',
                                        ],

                                        'challenge' => [
                                            'challenge_completed' => 'Challenge Diselesaikan',
                                        ],

                                        'leaderboard' => [
                                            'leaderboard_rank' => 'Peringkat Leaderboard',
                                        ],

                                        'milestone' => [
                                            'materials_completed' => 'Materi Diselesaikan',
                                            'assignments_submitted' => 'Tugas Dikumpulkan',
                                            'quizzes_completed' => 'Kuis Diselesaikan',
                                            'points_total' => 'Total Points',
                                        ],

                                        default => [],
                                    })
                                    ->required(),

                                Forms\Components\TextInput::make('value')
                                    ->label('Target')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->required(),

                            ])
                            ->columns(2)
                            ->defaultItems(1)
                            ->minItems(1)
                            ->addActionLabel('Tambah Kriteria')
                            ->reorderable()
                            ->visible(fn (Get $get): bool =>
                                in_array($get('type'), [
                                    'activity',
                                    'point',
                                    'challenge',
                                    'leaderboard',
                                    'milestone',
                                ], true)
                            )
                            ->required(fn (Get $get): bool =>
                                in_array($get('type'), [
                                    'activity',
                                    'point',
                                    'challenge',
                                    'leaderboard',
                                    'milestone',
                                ], true)
                            ),

                        Forms\Components\Placeholder::make('special_info')
                            ->label('Special Achievement')
                            ->content(
                                'Achievement ini diberikan secara manual oleh Admin atau Guru. Tidak memerlukan kriteria otomatis.'
                            )
                            ->visible(fn (Get $get): bool =>
                                $get('type') === 'special'
                            ),

                    ]),


                    // 3. REWARDS
                    Forms\Components\Section::make('Achievement Rewards')
                        ->description(
                            'Atur hadiah tambahan yang diberikan setelah Achievement diperoleh. Reward dapat berupa Points atau Item.'
                        )
                        ->schema([

                            Forms\Components\Repeater::make('rewards')
                                ->label('Daftar Reward')
                                ->relationship()
                                ->schema([

                                    Forms\Components\Select::make('type')
                                        ->label('Jenis Reward')
                                        ->options([
                                            'points' => 'Points',
                                            'item' => 'Item',
                                        ])
                                        ->live()
                                        ->required(),

                                    Forms\Components\TextInput::make('amount')
                                        ->label('Jumlah Points')
                                        ->numeric()
                                        ->integer()
                                        ->minValue(1)
                                        ->visible(fn (Get $get): bool =>
                                            $get('type') === 'points'
                                        )
                                        ->required(fn (Get $get): bool =>
                                            $get('type') === 'points'
                                        ),

                                    Forms\Components\Select::make('reward_id')
                                        ->label('Pilih Item')
                                        ->options(fn (): array => Reward::query()
                                            ->whereIn('type', [
                                                'avatar',
                                                'frame',
                                                'title',
                                                'decoration',
                                            ])
                                            ->where('is_active', true)
                                            ->orderBy('name')
                                            ->pluck('name', 'id')
                                            ->all()
                                        )
                                        ->searchable()
                                        ->preload()
                                        ->visible(fn (Get $get): bool =>
                                            $get('type') === 'item'
                                        )
                                        ->required(fn (Get $get): bool =>
                                            $get('type') === 'item'
                                        )
                                        ->rules([
                                            'exists:rewards,id',
                                        ])
                                        ->helperText(
                                            'Item diambil dari katalog Rewards yang aktif.'
                                        ),

                                ])
                                ->columns(2)
                                ->defaultItems(0)
                                ->addActionLabel('Tambah Reward')
                                ->reorderable()

                                // Mengambil kembali jumlah Points ketika data diedit.
                                ->mutateRelationshipDataBeforeFillUsing(
                                    function (array $data): array {
                                        if (($data['type'] ?? null) === 'points') {
                                            $data['amount'] = (int) data_get(
                                                $data['reward_data'] ?? [],
                                                'amount',
                                                0
                                            );
                                        }

                                        return $data;
                                    }
                                )

                                // Menyimpan konfigurasi reward baru.
                                ->mutateRelationshipDataBeforeCreateUsing(
                                    function (array $data): array {
                                        return static::prepareRewardData($data);
                                    }
                                )

                                // Memperbarui konfigurasi reward.
                                ->mutateRelationshipDataBeforeSaveUsing(
                                    function (array $data): array {
                                        return static::prepareRewardData($data);
                                    }
                                ),

                        ]),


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
                    ->label('Achievement')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('type')
                    ->label('Kategori')
                    ->badge()
                    ->sortable()
                    ->color(fn (string $state): string => match ($state) {
                        'activity' => 'info',
                        'point' => 'warning',
                        'special' => 'success',
                        'challenge' => 'primary',
                        'leaderboard' => 'danger',
                        'milestone' => 'gray',
                        default => 'gray',
                    }),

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

                Tables\Columns\TextColumn::make('rewards_count')
                    ->label('Jumlah Reward')
                    ->counts('rewards'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable(),

            ])
            ->filters([

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Achievement'),

            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('awardSpecialAchievement')
                    ->label('Berikan Achievement')
                    ->icon('heroicon-o-gift')
                    ->color('success')
                    ->visible(fn (Achievement $record): bool =>
                        $record->type === 'special' && $record->is_active
                    )
                    ->form([
                        Forms\Components\Select::make('users')
                            ->label('Pilih Mahasiswa')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->options(fn () => User::query()
                                ->where('role', 'student')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all()
                            )
                            ->required(),
                    ])
                    ->modalHeading('Berikan Achievement Khusus')
                    ->modalDescription(
                        'Achievement akan diberikan kepada mahasiswa yang dipilih.'
                    )
                    ->modalSubmitActionLabel('Berikan Achievement')
                    ->action(function (Achievement $record, array $data): void {
                        $result = DB::transaction(function () use ($record, $data) {
                            $awarded = 0;
                            $alreadyOwned = 0;

                            foreach ($data['users'] as $userId) {
                                // Kunci data mahasiswa untuk menghindari pemberian ganda.
                                $user = User::query()
                                    ->whereKey($userId)
                                    ->lockForUpdate()
                                    ->firstOrFail();

                                $userAchievement = UserAchievement::query()
                                    ->where('user_id', $user->id)
                                    ->where('achievement_id', $record->id)
                                    ->lockForUpdate()
                                    ->first();

                                // Mahasiswa sudah memiliki Achievement ini.
                                if ($userAchievement?->status === 'completed') {
                                    $alreadyOwned++;
                                    continue;
                                }

                                // Buat atau selesaikan progres Achievement.
                                if (! $userAchievement) {
                                    $userAchievement = UserAchievement::create([
                                        'user_id' => $user->id,
                                        'achievement_id' => $record->id,
                                        'progress' => [],
                                        'status' => 'completed',
                                        'started_at' => now(),
                                        'completed_at' => now(),
                                    ]);
                                } else {
                                    $userAchievement->update([
                                        'progress' => [],
                                        'status' => 'completed',
                                        'started_at' => $userAchievement->started_at ?? now(),
                                        'completed_at' => now(),
                                    ]);
                                }

                                // Distribusikan reward yang dikonfigurasi pada Achievement.
                                app(AchievementRewardService::class)
                                    ->distribute($user, $userAchievement);

                                $awarded++;
                            }

                            return [
                                'awarded' => $awarded,
                                'already_owned' => $alreadyOwned,
                            ];
                        });

                        if ($result['awarded'] > 0) {
                            Notification::make()
                                ->title('Achievement berhasil diberikan')
                                ->body(
                                    "{$result['awarded']} mahasiswa menerima Achievement."
                                    . ($result['already_owned'] > 0
                                        ? " {$result['already_owned']} mahasiswa sudah memilikinya."
                                        : '')
                                )
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Tidak ada Achievement baru')
                                ->body('Semua mahasiswa yang dipilih sudah memiliki Achievement ini.')
                                ->warning()
                                ->send();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('rewards');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAchievements::route('/'),
            'create' => Pages\CreateAchievement::route('/create'),
            'edit' => Pages\EditAchievement::route('/{record}/edit'),
        ];
    }
}
