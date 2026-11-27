<?php

namespace App\Filament\Widgets;

use App\Models\Job;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class JobStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $total       = Job::count();
        $abertas     = Job::whereIn('status', ['aberta', 'agendada'])->count();
        $emExecucao  = Job::where('status', 'em_execucao')->count();
        $faturamento = (float) Job::where('status', 'concluida')->sum('valor');

        return [
            Stat::make('Total de OSs', (string) $total)
                ->description('Todas as ordens')
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('gray'),
            Stat::make('Abertas / Agendadas', (string) $abertas)
                ->description('Aguardando execução')
                ->descriptionIcon('heroicon-m-clock')
                ->color($abertas > 0 ? 'warning' : 'gray'),
            Stat::make('Em execução', (string) $emExecucao)
                ->description('Em atendimento agora')
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->color($emExecucao > 0 ? 'primary' : 'gray'),
            Stat::make('Total faturado', 'R$ ' . number_format($faturamento, 2, ',', '.'))
                ->description('OSs concluídas')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
        ];
    }
}
