<?php

namespace App\Filament\Resources\TechnicianResource\Pages;

use App\Filament\Resources\TechnicianResource;
use App\Models\Technician;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListTechnicians extends ListRecords
{
    protected static string $resource = TechnicianResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        $countFor = fn (string $status): int => Technician::where('status', $status)->count();

        return [
            'all' => Tab::make('Todos')
                ->badge(Technician::count()),
            'disponivel' => Tab::make('Disponíveis')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'disponivel'))
                ->badge($countFor('disponivel'))
                ->badgeColor('success'),
            'em_campo' => Tab::make('Em campo')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'em_campo'))
                ->badge($countFor('em_campo'))
                ->badgeColor('warning'),
            'folga' => Tab::make('Folga')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'folga'))
                ->badge($countFor('folga'))
                ->badgeColor('gray'),
        ];
    }
}
