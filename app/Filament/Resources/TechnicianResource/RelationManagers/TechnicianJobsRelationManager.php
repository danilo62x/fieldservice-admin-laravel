<?php

namespace App\Filament\Resources\TechnicianResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;

class TechnicianJobsRelationManager extends RelationManager
{
    protected static string $relationship = 'jobs';
    protected static ?string $title = 'Ordens de Serviço';
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $icon = 'heroicon-o-clipboard-document-list';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('number')->label('Número')->required()->maxLength(50),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options([
                    'aberta'      => 'Aberta',
                    'agendada'    => 'Agendada',
                    'em_execucao' => 'Em execução',
                    'concluida'   => 'Concluída',
                    'cancelada'   => 'Cancelada',
                ])
                ->default('aberta')
                ->native(false)
                ->required(),
            Forms\Components\TextInput::make('valor')->label('Valor')->numeric()->prefix('R$')->default(0),
            Forms\Components\DateTimePicker::make('scheduled_at')->label('Agendamento')->displayFormat('d/m/Y H:i'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Número')->searchable()->sortable()->weight('medium')->copyable(),
                Tables\Columns\TextColumn::make('customer.name')->label('Cliente')->sortable(),
                Tables\Columns\TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'instalacao' => 'Instalação',
                        'manutencao' => 'Manutenção',
                        'reparo'     => 'Reparo',
                        'inspecao'   => 'Inspeção',
                        'emergencia' => 'Emergência',
                        default      => $state,
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'aberta'      => 'warning',
                        'agendada'    => 'info',
                        'em_execucao' => 'primary',
                        'concluida'   => 'success',
                        'cancelada'   => 'danger',
                        default       => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'aberta'      => 'Aberta',
                        'agendada'    => 'Agendada',
                        'em_execucao' => 'Em execução',
                        'concluida'   => 'Concluída',
                        'cancelada'   => 'Cancelada',
                        default       => $state,
                    }),
                Tables\Columns\TextColumn::make('valor')->label('Valor')->money('BRL')->sortable()
                    ->summarize(Sum::make()->label('Total')->money('BRL')),
                Tables\Columns\TextColumn::make('scheduled_at')->label('Agendado')->dateTime('d/m/Y')->sortable(),
            ])
            ->defaultSort('scheduled_at', 'desc')
            ->headerActions([])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([])
            ->emptyStateHeading('Nenhuma OS atribuída')
            ->emptyStateDescription('Este técnico não possui ordens de serviço.');
    }
}
