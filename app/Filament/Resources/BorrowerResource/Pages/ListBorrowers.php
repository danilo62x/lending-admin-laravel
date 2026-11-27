<?php

namespace App\Filament\Resources\BorrowerResource\Pages;

use App\Filament\Resources\BorrowerResource;
use App\Models\Borrower;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListBorrowers extends ListRecords
{
    protected static string $resource = BorrowerResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Todos')
                ->badge(Borrower::count()),
            'active' => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active'))
                ->badge(Borrower::where('status', 'active')->count())
                ->badgeColor('success'),
            'inactive' => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inactive'))
                ->badge(Borrower::where('status', 'inactive')->count())
                ->badgeColor('danger'),
            'score_alto' => Tab::make('Score A/B (≥ 750)')
                ->icon('heroicon-m-star')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('credit_score', '>=', 750))
                ->badge(Borrower::where('credit_score', '>=', 750)->count())
                ->badgeColor('success'),
            'score_baixo' => Tab::make('Score D/E (< 450)')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('credit_score', '<', 450))
                ->badge(Borrower::where('credit_score', '<', 450)->count())
                ->badgeColor('danger'),
        ];
    }
}
