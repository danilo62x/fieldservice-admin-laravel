<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\Job;
use App\Models\Technician;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $osAbertas     = Job::whereIn('status', ['aberta', 'agendada'])->count();
        $emExecucao    = Job::where('status', 'em_execucao')->count();
        $disponiveis   = Technician::where('status', 'disponivel')->count();
        $faturamento   = (float) Job::where('status', 'concluida')
            ->whereMonth('completed_at', now()->month)
            ->sum('valor');

        return [
            Stat::make('OSs em aberto', (string) $osAbertas)
                ->description('Abertas + agendadas')
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color($osAbertas > 0 ? 'warning' : 'gray'),
            Stat::make('Em execução', (string) $emExecucao)
                ->description('OSs em andamento agora')
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->color($emExecucao > 0 ? 'primary' : 'gray'),
            Stat::make('Técnicos disponíveis', (string) $disponiveis)
                ->description('Prontos para atendimento')
                ->descriptionIcon('heroicon-m-user-group')
                ->color($disponiveis > 0 ? 'success' : 'danger'),
            Stat::make('Faturamento do mês', 'R$ ' . number_format($faturamento, 2, ',', '.'))
                ->description('OSs concluídas em ' . now()->translatedFormat('F'))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
        ];
    }
}
