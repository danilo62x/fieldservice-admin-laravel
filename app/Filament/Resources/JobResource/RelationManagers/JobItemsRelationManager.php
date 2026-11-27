<?php

namespace App\Filament\Resources\JobResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;

class JobItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';
    protected static ?string $title = 'Peças & Serviços';
    protected static ?string $recordTitleAttribute = 'description';
    protected static ?string $icon = 'heroicon-o-list-bullet';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('description')
                ->label('Peça / Serviço')
                ->required()
                ->maxLength(200),
            Forms\Components\TextInput::make('quantity')
                ->label('Quantidade')
                ->numeric()
                ->default(1)
                ->minValue(0.01)
                ->required(),
            Forms\Components\TextInput::make('unit_price')
                ->label('Preço unitário')
                ->numeric()
                ->prefix('R$')
                ->default(0)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->columns([
                Tables\Columns\TextColumn::make('description')->label('Peça / Serviço'),
                Tables\Columns\TextColumn::make('quantity')->label('Qtd'),
                Tables\Columns\TextColumn::make('unit_price')->label('Preço un.')->money('BRL'),
                Tables\Columns\TextColumn::make('total')
                    ->label('Total')
                    ->money('BRL')
                    ->state(fn ($record): float => (float) $record->quantity * (float) $record->unit_price)
                    // O total é calculado a partir de quantity × unit_price e não existe
                    // como coluna. Sem o using(), o resumo vira "sum(total)" no SQL e o
                    // banco responde "no such column" — a tela do registro cai em 500.
                    ->summarize(
                        Sum::make()
                            ->label('Total da OS')
                            ->money('BRL')
                            // query() com closure é o que tira este resumo do SELECT em bloco;
                            // sem isso o Filament ainda emite "sum(total)" e o banco recusa.
                            ->query(fn ($query) => $query)
                            ->using(fn ($query): float => (float) $query->sum(
                                \Illuminate\Support\Facades\DB::raw('quantity * unit_price')
                            ))
                    ),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->after(fn ($livewire) => $livewire->getOwnerRecord()->recalculateValor()),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->after(fn ($livewire) => $livewire->getOwnerRecord()->recalculateValor()),
                Tables\Actions\DeleteAction::make()
                    ->after(fn ($livewire) => $livewire->getOwnerRecord()->recalculateValor()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->after(fn ($livewire) => $livewire->getOwnerRecord()->recalculateValor()),
                ]),
            ]);
    }
}
