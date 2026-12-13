<?php

namespace App\Filament\Admin\Resources\QuizGradingResource\RelationManagers;

use App\Models\Question;
use App\Models\QuizAttempt;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AttemptsRelationManager extends RelationManager
{
    protected static string $relationship = 'attempts';

    protected static ?string $title = 'Hasil Pengerjaan Siswa';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Informasi Pengerjaan')
                ->schema([
                    Forms\Components\Placeholder::make('student_name')
                        ->label('Nama Siswa')
                        ->content(fn (?QuizAttempt $record) =>
                            $record?->user?->name ?? '-'
                        ),

                    Forms\Components\Placeholder::make('quiz_title')
                        ->label('Quiz')
                        ->content(fn (?QuizAttempt $record) =>
                            $record?->quiz?->title ?? '-'
                        ),

                    Forms\Components\Placeholder::make('finished_at')
                        ->label('Waktu Selesai')
                        ->content(fn (?QuizAttempt $record) =>
                            $record?->finished_at
                                ? $record->finished_at
                                    ->timezone('Asia/Jakarta')
                                    ->format('d M Y, H:i') . ' WIB'
                                : 'Belum selesai'
                        ),
                ])
                ->columns(2),

            Forms\Components\Section::make('Penilaian Jawaban Essay')
                ->description('Periksa jawaban siswa dan berikan nilai untuk setiap soal.')
                ->schema([
                    Forms\Components\Repeater::make('answers')
                        ->label('Daftar Jawaban Essay')
                        ->relationship(
                            modifyQueryUsing: fn (Builder $query) =>
                                $query->whereHas('question', fn (Builder $questionQuery) =>
                                    $questionQuery->where('type', 'essay')
                                )->orderBy('id')
                        )
                        ->schema([
                            Forms\Components\Hidden::make('question_id'),

                            Forms\Components\Placeholder::make('question_text')
                                ->label('Pertanyaan')
                                ->content(fn (Get $get) =>
                                    Question::find($get('question_id'))?->question_text ?? '-'
                                )
                                ->columnSpanFull(),

                            Forms\Components\Textarea::make('answer_text')
                                ->label('Jawaban Siswa')
                                ->rows(5)
                                ->disabled()
                                ->dehydrated(false)
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('essay_score')
                                ->label('Nilai Essay')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->maxValue(fn (Get $get) =>
                                    (int) (Question::find($get('question_id'))?->points ?? 100)
                                )
                                ->required()
                                ->helperText(fn (Get $get) =>
                                    'Nilai maksimal: ' .
                                    (Question::find($get('question_id'))?->points ?? 100)
                                ),

                            Forms\Components\Textarea::make('essay_feedback')
                                ->label('Feedback Guru')
                                ->rows(3)
                                ->maxLength(10000)
                                ->nullable(),
                        ])
                        ->columns(2)
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false)
                        ->columnSpanFull(),
                ]),

        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('score')
                    ->label('Nilai Akhir')
                    ->placeholder('Belum dinilai')
                    ->sortable(),

                Tables\Columns\TextColumn::make('finished_at')
                    ->label('Status')
                    ->state(fn (QuizAttempt $record) =>
                        $record->finished_at ? 'Selesai' : 'Belum selesai'
                    )
                    ->badge()
                    ->color(fn (QuizAttempt $record) =>
                        $record->finished_at ? 'success' : 'warning'
                    ),

                Tables\Columns\TextColumn::make('started_at')
                    ->label('Waktu Mulai')
                    ->dateTime('d M Y H:i', timezone: 'Asia/Jakarta')
                    ->sortable(),

                Tables\Columns\TextColumn::make('finished_at')
                    ->label('Waktu Selesai')
                    ->dateTime('d M Y H:i', timezone: 'Asia/Jakarta')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Lihat Jawaban')
                    ->icon('heroicon-o-eye'),

                Tables\Actions\EditAction::make()
                    ->label('Periksa Essay')
                    ->visible(fn (QuizAttempt $record): bool =>
                        $record->finished_at !== null
                        && $record->quiz->questions()
                            ->where('type', 'essay')
                            ->exists()
                    )
                    ->after(function (QuizAttempt $record) {
                        $record->refresh()->recalculateScore();
                    }),
            ])
            ->bulkActions([]);
    }
}
