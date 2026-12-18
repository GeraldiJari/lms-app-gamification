<?php

namespace App\Filament\Admin\Resources\CollectionSetResource\RelationManagers;

use App\Models\Reward;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class CompletionRewardsRelationManager extends RelationManager
{
    protected static string $relationship = 'completionRewards';

    protected static ?string $title = 'Completion Rewards';

    public function form(Form $form): Form
    {
        return $form->schema([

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
                )
                ->afterStateHydrated(function (
                    Forms\Components\TextInput $component,
                    $record
                ): void {
                    $component->state(
                        data_get($record, 'reward_data.amount')
                    );
                }),

            Forms\Components\Select::make('reward_id')
                ->label('Pilih Item Reward')
                ->options(fn () => Reward::query()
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
                ),

        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([

                Tables\Columns\TextColumn::make('type')
                    ->label('Jenis Reward')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'points' => 'warning',
                        'item' => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('reward_data.amount')
                    ->label('Jumlah Points')
                    ->formatStateUsing(fn ($state) =>
                        $state ? number_format($state) . ' Points' : '-'
                    ),

                Tables\Columns\TextColumn::make('reward.name')
                    ->label('Item Reward')
                    ->placeholder('-'),

            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(
                        fn (array $data): array => $this->prepareRewardData($data)
                    ),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateFormDataUsing(
                        fn (array $data): array => $this->prepareRewardData($data)
                    ),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    protected function prepareRewardData(array $data): array
    {
        if (($data['type'] ?? null) === 'points') {
            $data['reward_data'] = [
                'amount' => (int) ($data['amount'] ?? 0),
            ];

            $data['reward_id'] = null;
        } else {
            $data['reward_data'] = null;
            unset($data['amount']);
        }

        return $data;
    }
}
