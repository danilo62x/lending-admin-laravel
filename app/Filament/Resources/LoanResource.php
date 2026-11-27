<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LoanResource\Pages;
use App\Filament\Resources\LoanResource\RelationManagers;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanProduct;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class LoanResource extends Resource
{
    protected static ?string $model = Loan::class;
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationGroup = 'Financeiro';
    protected static ?string $navigationLabel = 'Empréstimos';
    protected static ?string $modelLabel = 'Empréstimo';
    protected static ?string $pluralModelLabel = 'Empréstimos';
    protected static ?int $navigationSort = 1;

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

    public static function getGloballySearchableAttributes(): array
    {
        return ['number'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Tomador'  => $record->borrower?->name ?? '—',
            'Produto'  => $record->loanProduct?->name ?? '—',
            'Principal'=> 'R$ ' . number_format((float) $record->principal, 2, ',', '.'),
            'Status'   => self::STATUSES[$record->status] ?? $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'analise')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados do empréstimo')
                    ->icon('heroicon-o-banknotes')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('number')
                            ->label('Número')
                            ->required()
                            ->default(fn (): string => 'EMP-' . strtoupper(Str::random(8)))
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::STATUSES)
                            ->default('analise')
                            ->native(false)
                            ->required(),
                        Forms\Components\Select::make('borrower_id')
                            ->label('Tomador')
                            ->relationship('borrower', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Nome')->required(),
                                Forms\Components\TextInput::make('cpf')->label('CPF')->required()->unique('borrowers', 'cpf'),
                                Forms\Components\TextInput::make('email')->label('E-mail')->email()->required()->unique('borrowers', 'email'),
                            ])
                            ->required(),
                        Forms\Components\Select::make('loan_product_id')
                            ->label('Produto de crédito')
                            ->relationship('loanProduct', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set): void {
                                $product = LoanProduct::find($state);
                                if ($product) {
                                    $set('interest_rate', $product->interest_rate);
                                    $set('installments', $product->term_months);
                                }
                            }),
                        Forms\Components\DateTimePicker::make('disbursed_at')
                            ->label('Data de desembolso')
                            ->displayFormat('d/m/Y H:i')
                            ->nullable(),
                    ]),

                Forms\Components\Section::make('Condições financeiras')
                    ->icon('heroicon-o-calculator')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('principal')
                            ->label('Valor principal (R$)')
                            ->numeric()
                            ->prefix('R$')
                            ->required()
                            ->minValue(1)
                            ->live(onBlur: true),
                        Forms\Components\TextInput::make('interest_rate')
                            ->label('Taxa mensal (%)')
                            ->numeric()
                            ->suffix('% a.m.')
                            ->required()
                            ->minValue(0.01)
                            ->live(onBlur: true),
                        Forms\Components\TextInput::make('installments')
                            ->label('Número de parcelas')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->suffix('x')
                            ->live(onBlur: true),
                        Forms\Components\Placeholder::make('resumo')
                            ->label('Parcela estimada')
                            ->content(function (Get $get): string {
                                $principal = (float) ($get('principal') ?? 0);
                                $rate      = (float) ($get('interest_rate') ?? 0) / 100;
                                $n         = (int) ($get('installments') ?? 0);

                                if ($principal <= 0 || $n <= 0) {
                                    return '—';
                                }

                                $pmt = $rate > 0
                                    ? $principal * ($rate * pow(1 + $rate, $n)) / (pow(1 + $rate, $n) - 1)
                                    : $principal / $n;

                                $total = $pmt * $n;
                                $fmt   = fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');

                                return "{$n}x de {$fmt($pmt)}  •  Total: {$fmt($total)}";
                            }),
                    ]),

                Forms\Components\Section::make('Observações')
                    ->icon('heroicon-o-pencil-square')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('notes')->label('Notas')->rows(3)->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Número')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->copyable(),
                Tables\Columns\TextColumn::make('borrower.name')
                    ->label('Tomador')
                    ->searchable()
                    ->sortable()
                    ->default('—'),
                Tables\Columns\TextColumn::make('loanProduct.name')
                    ->label('Produto')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('principal')
                    ->label('Principal')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')->money('BRL')),
                Tables\Columns\TextColumn::make('interest_rate')
                    ->label('Taxa a.m.')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.') . '%')
                    ->sortable(),
                Tables\Columns\TextColumn::make('installments')
                    ->label('Parcelas')
                    ->formatStateUsing(fn (int $state): string => $state . 'x')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('disbursed_at')
                    ->label('Desembolso')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('borrower')
                    ->label('Tomador')
                    ->relationship('borrower', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('loan_product')
                    ->label('Produto')
                    ->relationship('loanProduct', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('principal')
                    ->form([
                        Forms\Components\TextInput::make('min')->label('Valor de')->numeric()->prefix('R$'),
                        Forms\Components\TextInput::make('max')->label('Valor até')->numeric()->prefix('R$'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['min'], fn (Builder $q, $v): Builder => $q->where('principal', '>=', $v))
                            ->when($data['max'], fn (Builder $q, $v): Builder => $q->where('principal', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['min'] ?? null) {
                            $indicators[] = 'A partir de R$ ' . $data['min'];
                        }
                        if ($data['max'] ?? null) {
                            $indicators[] = 'Até R$ ' . $data['max'];
                        }
                        return $indicators;
                    }),
                Tables\Filters\Filter::make('disbursed_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Desembolso de'),
                        Forms\Components\DatePicker::make('until')->label('Desembolso até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('disbursed_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('disbursed_at', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('aprovar')
                    ->label('Aprovar')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aprovar empréstimo')
                    ->modalDescription('Ao aprovar, o status será alterado para "Aprovado". Confirma?')
                    ->visible(fn (Loan $record): bool => $record->status === 'analise')
                    ->action(function (Loan $record): void {
                        $record->update(['status' => 'aprovado']);
                        Notification::make()->title('Empréstimo aprovado')->success()->send();
                    }),
                Tables\Actions\Action::make('desembolsar')
                    ->label('Desembolsar')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Confirmar desembolso')
                    ->modalDescription('Ao desembolsar, as parcelas serão geradas automaticamente.')
                    ->visible(fn (Loan $record): bool => $record->status === 'aprovado')
                    ->action(function (Loan $record): void {
                        $record->update([
                            'status'      => 'ativo',
                            'disbursed_at'=> now(),
                        ]);
                        $record->generateRepayments();
                        Notification::make()->title('Desembolso realizado e parcelas geradas')->success()->send();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('aprovar')
                        ->label('Aprovar selecionados')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records
                            ->where('status', 'analise')
                            ->each->update(['status' => 'aprovado']))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Empréstimos aprovados')->success()->send()),
                    Tables\Actions\BulkAction::make('marcar_inadimplente')
                        ->label('Marcar inadimplente')
                        ->icon('heroicon-o-exclamation-triangle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'inadimplente']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('Empréstimo')
                        ->schema([
                            Infolists\Components\TextEntry::make('number')
                                ->label('Número')->weight('bold')->copyable(),
                            Infolists\Components\TextEntry::make('borrower.name')
                                ->label('Tomador')->placeholder('—'),
                            Infolists\Components\TextEntry::make('loanProduct.name')
                                ->label('Produto de crédito')->placeholder('—'),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                            Infolists\Components\TextEntry::make('disbursed_at')
                                ->label('Desembolsado em')
                                ->dateTime('d/m/Y H:i')
                                ->placeholder('—'),
                        ])
                        ->columns(2),
                    Infolists\Components\Section::make('Financeiro')
                        ->schema([
                            Infolists\Components\TextEntry::make('principal')
                                ->label('Principal')
                                ->money('BRL')
                                ->size('lg')
                                ->weight('bold')
                                ->color('success'),
                            Infolists\Components\TextEntry::make('interest_rate')
                                ->label('Taxa a.m.')
                                ->state(fn (Loan $record): string => number_format((float) $record->interest_rate, 2, ',', '.') . '%')
                                ->color('warning'),
                            Infolists\Components\TextEntry::make('installments')
                                ->label('Parcelas')
                                ->state(fn (Loan $record): string => $record->installments . 'x'),
                            Infolists\Components\TextEntry::make('installment_amount')
                                ->label('Valor da parcela')
                                ->state(fn (Loan $record): string => 'R$ ' . number_format($record->installment_amount, 2, ',', '.'))
                                ->weight('bold'),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Observações')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\RepaymentsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListLoans::route('/'),
            'create' => Pages\CreateLoan::route('/create'),
            'view'   => Pages\ViewLoan::route('/{record}'),
            'edit'   => Pages\EditLoan::route('/{record}/edit'),
        ];
    }
}
