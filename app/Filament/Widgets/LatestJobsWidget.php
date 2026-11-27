<?php

namespace App\Filament\Widgets;

use App\Models\Job;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestJobsWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'OSs recentes';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Job::query()->latest('scheduled_at')->limit(8)
            )
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Número')->weight('medium')->copyable(),
                Tables\Columns\TextColumn::make('customer.name')->label('Cliente')->default('—'),
                Tables\Columns\TextColumn::make('technician.name')->label('Técnico')->default('—'),
                Tables\Columns\TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'instalacao' => 'info',
                        'manutencao' => 'primary',
                        'reparo'     => 'warning',
                        'inspecao'   => 'gray',
                        'emergencia' => 'danger',
                        default      => 'gray',
                    })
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
                Tables\Columns\TextColumn::make('valor')->label('Valor')->money('BRL'),
                Tables\Columns\TextColumn::make('scheduled_at')->label('Agendado')->dateTime('d/m/Y H:i'),
            ])
            ->paginated(false);
    }
}
