<?php

namespace App\Filament\Resources\LoanProductResource\Pages;

use App\Filament\Resources\LoanProductResource;
use App\Models\LoanProduct;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListLoanProducts extends ListRecords
{
    protected static string $resource = LoanProductResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Todos')
                ->badge(LoanProduct::count()),
            'active' => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active'))
                ->badge(LoanProduct::where('status', 'active')->count())
                ->badgeColor('success'),
            'inactive' => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inactive'))
                ->badge(LoanProduct::where('status', 'inactive')->count())
                ->badgeColor('danger'),
            'pessoal' => Tab::make('Pessoal')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'pessoal'))
                ->badge(LoanProduct::where('type', 'pessoal')->count()),
            'empresarial' => Tab::make('Empresarial')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'empresarial'))
                ->badge(LoanProduct::where('type', 'empresarial')->count()),
        ];
    }
}
