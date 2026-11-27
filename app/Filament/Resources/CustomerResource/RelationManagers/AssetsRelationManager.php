<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AssetsRelationManager extends RelationManager
{
    protected static string $relationship = 'assets';
    protected static ?string $title = 'Equipamentos';
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $icon = 'heroicon-o-cpu-chip';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Equipamento')->required()->maxLength(150),
            Forms\Components\TextInput::make('brand')->label('Fabricante')->maxLength(100),
            Forms\Components\TextInput::make('model')->label('Modelo')->maxLength(100),
            Forms\Components\TextInput::make('serial')->label('Número de série')->maxLength(100),
            Forms\Components\DatePicker::make('installed_at')->label('Data de instalação')->displayFormat('d/m/Y'),
            Forms\Components\Textarea::make('notes')->label('Observações')->rows(2)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Equipamento')->searchable()->sortable()->weight('medium'),
                Tables\Columns\TextColumn::make('brand')->label('Fabricante')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('model')->label('Modelo')->toggleable(),
                Tables\Columns\TextColumn::make('serial')->label('Série')->copyable()->toggleable(),
                Tables\Columns\TextColumn::make('installed_at')->label('Instalado em')->date('d/m/Y')->sortable(),
            ])
            ->defaultSort('installed_at', 'desc')
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Nenhum equipamento')
            ->emptyStateDescription('Nenhum equipamento cadastrado para este cliente.');
    }
}
