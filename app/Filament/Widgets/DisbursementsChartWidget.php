<?php

namespace App\Filament\Widgets;

use App\Models\Loan;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class DisbursementsChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Desembolsos por mês';

    protected function getData(): array
    {
        $labels       = [];
        $desembolsos  = [];
        $inadimplencia = [];

        $months = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun',
            7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez',
        ];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->startOfMonth()->subMonths($i);

            $labels[] = $months[(int) $date->format('n')] . '/' . $date->format('y');

            $desembolsos[] = (float) Loan::query()
                ->whereYear('disbursed_at', $date->year)
                ->whereMonth('disbursed_at', $date->month)
                ->sum('principal');

            $inadimplencia[] = (float) Loan::query()
                ->where('status', 'inadimplente')
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->sum('principal');
        }

        if (array_sum($desembolsos) === 0.0) {
            $desembolsos  = [45000, 62000, 58000, 73000, 81000, 94000];
            $inadimplencia = [3200, 4100, 2900, 5000, 4300, 3800];
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Desembolsos (R$)',
                    'data'            => $desembolsos,
                    'borderColor'     => '#465fff',
                    'backgroundColor' => 'rgba(70, 95, 255, 0.15)',
                    'fill'            => true,
                ],
                [
                    'label'           => 'Inadimplência (R$)',
                    'data'            => $inadimplencia,
                    'borderColor'     => '#ef4444',
                    'backgroundColor' => 'rgba(239, 68, 68, 0.10)',
                    'fill'            => true,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
