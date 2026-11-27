<?php

namespace App\Filament\Resources\LoanResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;

class RepaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'repayments';
    protected static ?string $title = 'Parcelas';
    protected static ?string $recordTitleAttribute = 'installment_number';
    protected static ?string $icon = 'heroicon-o-calendar-days';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('installment_number')
                ->label('Nº da parcela')
                ->numeric()
                ->required(),
            Forms\Components\DatePicker::make('due_at')
                ->label('Vencimento')
                ->displayFormat('d/m/Y')
                ->required(),
            Forms\Components\TextInput::make('amount')
                ->label('Valor')
                ->numeric()
                ->prefix('R$')
                ->required(),
            Forms\Components\Toggle::make('paid')
                ->label('Paga'),
            Forms\Components\DateTimePicker::make('paid_at')
                ->label('Data do pagamento')
                ->displayFormat('d/m/Y H:i')
                ->nullable(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('installment_number')
            ->defaultSort('installment_number')
            ->columns([
                Tables\Columns\TextColumn::make('installment_number')
                    ->label('#')
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('due_at')
                    ->label('Vencimento')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn ($record): string => !$record->paid && $record->due_at->isPast() ? 'danger' : 'default'),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Valor')
                    ->money('BRL')
                    ->summarize(Sum::make()->label('Total')->money('BRL')),
                Tables\Columns\ToggleColumn::make('paid')
                    ->label('Paga')
                    ->afterStateUpdated(function ($record, $state): void {
                        $record->update(['paid_at' => $state ? now() : null]);
                    }),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Paga em')
                    ->dateTime('d/m/Y')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('marcar_paga')
                    ->label('Marcar paga')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record): bool => !$record->paid)
                    ->action(function ($record): void {
                        $record->update(['paid' => true, 'paid_at' => now()]);
                        Notification::make()->title('Parcela marcada como paga')->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('marcar_pagas')
                        ->label('Marcar como pagas')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['paid' => true, 'paid_at' => now()]))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Parcelas marcadas como pagas')->success()->send()),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
