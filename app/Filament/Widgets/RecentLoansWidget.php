<?php

namespace App\Filament\Widgets;

use App\Models\Loan;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentLoansWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Empréstimos recentes';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Loan::query()->with(['borrower', 'loanProduct'])->latest()->limit(6)
            )
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Número')
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('borrower.name')
                    ->label('Tomador')
                    ->default('—'),
                Tables\Columns\TextColumn::make('loanProduct.name')
                    ->label('Produto')
                    ->default('—'),
                Tables\Columns\TextColumn::make('principal')
                    ->label('Principal')
                    ->money('BRL'),
                Tables\Columns\TextColumn::make('installments')
                    ->label('Parcelas')
                    ->formatStateUsing(fn (int $state): string => $state . 'x'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'analise'     => 'info',
                        'aprovado'    => 'primary',
                        'ativo'       => 'success',
                        'quitado'     => 'gray',
                        'inadimplente'=> 'danger',
                        default       => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'analise'     => 'Em análise',
                        'aprovado'    => 'Aprovado',
                        'ativo'       => 'Ativo',
                        'quitado'     => 'Quitado',
                        'inadimplente'=> 'Inadimplente',
                        default       => $state,
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->paginated(false);
    }
}
