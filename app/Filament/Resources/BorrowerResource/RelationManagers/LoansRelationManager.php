<?php

namespace App\Filament\Resources\BorrowerResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LoansRelationManager extends RelationManager
{
    protected static string $relationship = 'loans';
    protected static ?string $title = 'Empréstimos';
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $icon = 'heroicon-o-banknotes';

    protected const STATUSES = [
        'analise'     => 'Em análise',
        'aprovado'    => 'Aprovado',
        'ativo'       => 'Ativo',
        'quitado'     => 'Quitado',
        'inadimplente'=> 'Inadimplente',
    ];

    protected const STATUS_COLORS = [
        'analise'     => 'info',
        'aprovado'    => 'primary',
        'ativo'       => 'success',
        'quitado'     => 'gray',
        'inadimplente'=> 'danger',
    ];

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('number')
                ->label('Número')
                ->required()
                ->maxLength(20),
            Forms\Components\TextInput::make('principal')
                ->label('Valor principal')
                ->numeric()
                ->prefix('R$')
                ->required(),
            Forms\Components\TextInput::make('interest_rate')
                ->label('Taxa mensal (%)')
                ->numeric()
                ->suffix('%')
                ->required(),
            Forms\Components\TextInput::make('installments')
                ->label('Parcelas')
                ->numeric()
                ->required(),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options(self::STATUSES)
                ->native(false)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Número')->weight('medium')->copyable(),
                Tables\Columns\TextColumn::make('principal')->label('Principal')->money('BRL'),
                Tables\Columns\TextColumn::make('installments')->label('Parcelas')->suffix('x'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('disbursed_at')->label('Desembolso')->date('d/m/Y')->placeholder('—'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
