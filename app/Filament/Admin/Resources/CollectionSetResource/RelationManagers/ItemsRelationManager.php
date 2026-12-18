<?php

namespace App\Filament\Admin\Resources\CollectionSetResource\RelationManagers;

use App\Models\Reward;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Collection Items';

    public function form(Form $form): Form
    {
        return $form->schema([

            Forms\Components\Select::make('reward_id')
                ->label('Pilih Reward')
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
                ->required()
                ->unique(
                    table: 'collection_set_items',
                    column: 'reward_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn ($rule) => $rule->where(
                        'collection_set_id',
                        $this->getOwnerRecord()->id
                    )
                ),

            Forms\Components\TextInput::make('sort_order')
                ->label('Urutan Item')
                ->numeric()
                ->integer()
                ->default(0)
                ->minValue(0)
                ->required(),

        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([

                Tables\Columns\ImageColumn::make('reward.image_path')
                    ->label('Gambar')
                    ->disk('public')
                    ->circular(),

                Tables\Columns\TextColumn::make('reward.name')
                    ->label('Nama Reward')
                    ->searchable(),

                Tables\Columns\TextColumn::make('reward.type')
                    ->label('Tipe')
                    ->badge(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),

            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
