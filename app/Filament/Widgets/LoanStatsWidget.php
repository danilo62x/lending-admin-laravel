<?php

namespace App\Filament\Widgets;

use App\Models\Loan;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LoanStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $totalPrincipal = (float) Loan::where('status', '!=', 'analise')->sum('principal');
        $analise        = Loan::where('status', 'analise')->count();
        $inadimplentes  = Loan::where('status', 'inadimplente')->count();

        $avgPrincipal   = (float) Loan::where('status', 'ativo')->avg('principal');

        return [
            Stat::make('Carteira total', 'R$ ' . number_format($totalPrincipal, 2, ',', '.'))
                ->description('Contratos aprovados/ativos/quitados')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('Em análise', (string) $analise)
                ->description('Aguardando aprovação')
                ->descriptionIcon('heroicon-m-clock')
                ->color($analise > 0 ? 'warning' : 'gray'),
            Stat::make('Inadimplentes', (string) $inadimplentes)
                ->description('Contratos em atraso')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($inadimplentes > 0 ? 'danger' : 'gray'),
            Stat::make('Ticket médio (ativos)', 'R$ ' . number_format($avgPrincipal, 2, ',', '.'))
                ->description('Valor médio dos empréstimos ativos')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('primary'),
        ];
    }
}
