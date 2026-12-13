<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SubmissionResource\Pages;
use App\Models\Submission;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SubmissionResource extends Resource
{
    protected static ?string $model = Submission::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'Penilaian Tugas';

    protected static ?string $modelLabel = 'Submission Tugas';

    protected static ?string $pluralModelLabel = 'Penilaian Tugas';

    protected static ?string $navigationGroup = 'Manajemen Pembelajaran';

    protected static bool $shouldRegisterNavigation = false;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user?->role === 'teacher') {
            $query->whereHas(
                'assignment.session.course',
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
        $user = auth()->user();

        return $user?->role === 'admin'
            || (
                $user?->role === 'teacher'
                && (int) $record->assignment?->session?->course?->teacher_id
                    === (int) $user->id
            );
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Placeholder::make('student_name')
                ->label('Nama Siswa')
                ->content(fn (?Submission $record) =>
                    $record?->user?->name ?? '-'
                ),

            Forms\Components\Placeholder::make('assignment_title')
                ->label('Tugas')
                ->content(fn (?Submission $record) =>
                    $record?->assignment?->title ?? '-'
                ),

            Forms\Components\Placeholder::make('submitted_at')
                ->label('Waktu Pengumpulan')
                ->content(fn (?Submission $record) =>
                    $record?->submitted_at?->timezone('Asia/Jakarta')
                        ->format('d M Y, H:i') . ' WIB'
                    ?? 'Belum tersedia'
                ),

            Forms\Components\TextInput::make('score')
                ->label('Nilai')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->maxValue(100)
                ->nullable()
                ->helperText('Masukkan nilai antara 0 dan 100.'),

            Forms\Components\Textarea::make('feedback')
                ->label('Feedback Guru')
                ->rows(5)
                ->maxLength(10000)
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('assignment.title')
                    ->label('Tugas')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('assignment.session.course.name')
                    ->label('Kelas')
                    ->searchable(),

                Tables\Columns\TextColumn::make('submitted_at')
                    ->label('Waktu Pengumpulan')
                    ->dateTime('d M Y, H:i', timezone: 'Asia/Jakarta')
                    ->sortable(),

                Tables\Columns\TextColumn::make('score')
                    ->label('Nilai')
                    ->placeholder('Belum dinilai')
                    ->sortable(),

                Tables\Columns\TextColumn::make('feedback')
                    ->label('Feedback')
                    ->limit(40)
                    ->placeholder('Belum ada feedback'),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Beri Nilai')
                    ->visible(fn (Submission $record): bool =>
                        static::canEdit($record)
                    ),

                Tables\Actions\Action::make('download')
                    ->label('Unduh File')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Submission $record): string =>
                        route('admin.submissions.download', $record)
                    )
                    ->openUrlInNewTab(false),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubmissions::route('/'),
            'edit' => Pages\EditSubmission::route('/{record}/edit'),
        ];
    }
}