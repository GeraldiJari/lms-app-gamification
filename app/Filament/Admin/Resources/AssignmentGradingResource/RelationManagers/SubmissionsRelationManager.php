<?php

namespace App\Filament\Admin\Resources\AssignmentGradingResource\RelationManagers;

use App\Models\Submission;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    protected static ?string $title = 'Daftar Pengerjaan Siswa';

    public function form(Form $form): Form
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
                    $record?->submitted_at
                        ? $record->submitted_at
                            ->timezone('Asia/Jakarta')
                            ->format('d M Y, H:i') . ' WIB'
                        : 'Belum tersedia'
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

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),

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
                        $this->canGrade($record)
                    ),

                Tables\Actions\Action::make('download')
                    ->label('Unduh File')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Submission $record): string =>
                        route('admin.submissions.download', $record)
                    ),
            ]);
    }

    protected function canGrade(Submission $record): bool
    {
        $user = auth()->user();

        return $user?->role === 'admin'
            || (
                $user?->role === 'teacher'
                && (int) $record->assignment?->session?->course?->teacher_id
                    === (int) $user->id
            );
    }
}
