<?php

namespace App\Filament\Widgets;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanProduct;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PortfolioStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $carteira = (float) Loan::where('status', 'ativo')->sum('principal');

        $inadimplentes = Loan::where('status', 'inadimplente')->count();
        $ativos        = Loan::where('status', 'ativo')->count();
        $total         = Loan::whereIn('status', ['ativo', 'inadimplente'])->count();
        $pctInad       = $total > 0 ? round($inadimplentes / $total * 100, 1) : 0;

        $desembolsosMes = (float) Loan::where('status', 'ativo')
            ->whereMonth('disbursed_at', now()->month)
            ->whereYear('disbursed_at', now()->year)
            ->sum('principal');

        $emAnalise = Loan::where('status', 'analise')->count();

        return [
            Stat::make('Carteira ativa', 'R$ ' . number_format($carteira, 2, ',', '.'))
                ->description($ativos . ' empréstimos em dia')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('Inadimplência', $pctInad . '%')
                ->description($inadimplentes . ' contratos inadimplentes')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($pctInad > 5 ? 'danger' : 'warning'),
            Stat::make('Desembolsos (mês)', 'R$ ' . number_format($desembolsosMes, 2, ',', '.'))
                ->description('Liberado no mês atual')
                ->descriptionIcon('heroicon-m-arrow-up-tray')
                ->color('primary'),
            Stat::make('Em análise', (string) $emAnalise)
                ->description('Propostas aguardando aprovação')
                ->descriptionIcon('heroicon-m-clock')
                ->color($emAnalise > 0 ? 'info' : 'gray'),
        ];
    }
}
