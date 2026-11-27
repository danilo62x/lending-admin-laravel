<?php

namespace App\Filament\Resources\LoanResource\Pages;

use App\Filament\Resources\LoanResource;
use App\Filament\Widgets\LoanStatsWidget;
use App\Models\Loan;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListLoans extends ListRecords
{
    protected static string $resource = LoanResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            LoanStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        $countFor = fn (?string $status): int => $status
            ? Loan::where('status', $status)->count()
            : Loan::count();

        return [
            'all'          => Tab::make('Todos')->badge($countFor(null)),
            'analise'      => Tab::make('Em análise')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'analise'))
                ->badge($countFor('analise'))->badgeColor('info'),
            'aprovado'     => Tab::make('Aprovados')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'aprovado'))
                ->badge($countFor('aprovado'))->badgeColor('primary'),
            'ativo'        => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'ativo'))
                ->badge($countFor('ativo'))->badgeColor('success'),
            'quitado'      => Tab::make('Quitados')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'quitado'))
                ->badge($countFor('quitado'))->badgeColor('gray'),
            'inadimplente' => Tab::make('Inadimplentes')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inadimplente'))
                ->badge($countFor('inadimplente'))->badgeColor('danger'),
        ];
    }
}
