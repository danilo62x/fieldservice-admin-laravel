<?php

namespace App\Filament\Resources\JobResource\Pages;

use App\Filament\Resources\JobResource;
use App\Filament\Widgets\JobStatsWidget;
use App\Models\Job;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListJobs extends ListRecords
{
    protected static string $resource = JobResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            JobStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        $countFor = fn (?string $status): int => $status
            ? Job::where('status', $status)->count()
            : Job::count();

        return [
            'all'         => Tab::make('Todos')->badge($countFor(null)),
            'aberta'      => Tab::make('Abertas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'aberta'))
                ->badge($countFor('aberta'))->badgeColor('warning'),
            'agendada'    => Tab::make('Agendadas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'agendada'))
                ->badge($countFor('agendada'))->badgeColor('info'),
            'em_execucao' => Tab::make('Em execução')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'em_execucao'))
                ->badge($countFor('em_execucao'))->badgeColor('primary'),
            'concluida'   => Tab::make('Concluídas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'concluida'))
                ->badge($countFor('concluida'))->badgeColor('success'),
            'cancelada'   => Tab::make('Canceladas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelada'))
                ->badge($countFor('cancelada'))->badgeColor('danger'),
        ];
    }
}
