<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class JobsRelationManager extends RelationManager
{
    protected static string $relationship = 'jobs';
    protected static ?string $title = 'Ordens de Serviço';
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $icon = 'heroicon-o-wrench-screwdriver';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('number')
                ->label('Número')
                ->required()
                ->default(fn (): string => 'OS-' . strtoupper(Str::random(6)))
                ->unique(ignoreRecord: true),
            Forms\Components\Select::make('tipo')
                ->label('Tipo')
                ->options([
                    'instalacao' => 'Instalação',
                    'manutencao' => 'Manutenção',
                    'reparo'     => 'Reparo',
                    'inspecao'   => 'Inspeção',
                    'emergencia' => 'Emergência',
                ])
                ->native(false)
                ->required(),
            Forms\Components\Select::make('prioridade')
                ->label('Prioridade')
                ->options([
                    'baixa' => 'Baixa',
                    'media' => 'Média',
                    'alta'  => 'Alta',
                ])
                ->default('media')
                ->native(false)
                ->required(),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options([
                    'aberta'       => 'Aberta',
                    'agendada'     => 'Agendada',
                    'em_execucao'  => 'Em execução',
                    'concluida'    => 'Concluída',
                    'cancelada'    => 'Cancelada',
                ])
                ->default('aberta')
                ->native(false)
                ->required(),
            Forms\Components\DateTimePicker::make('scheduled_at')
                ->label('Agendamento')
                ->displayFormat('d/m/Y H:i'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Número')->searchable()->sortable()->weight('medium'),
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
                Tables\Columns\TextColumn::make('prioridade')
                    ->label('Prioridade')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'alta'  => 'danger',
                        'media' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'baixa' => 'Baixa',
                        'media' => 'Média',
                        'alta'  => 'Alta',
                        default => $state,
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
                Tables\Columns\TextColumn::make('valor')->label('Valor')->money('BRL')->sortable(),
                Tables\Columns\TextColumn::make('scheduled_at')->label('Agendado')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->defaultSort('scheduled_at', 'desc')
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
            ->emptyStateHeading('Nenhuma OS')
            ->emptyStateDescription('Este cliente ainda não possui ordens de serviço.');
    }
}
