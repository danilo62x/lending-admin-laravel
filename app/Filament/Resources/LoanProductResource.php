<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LoanProductResource\Pages;
use App\Models\LoanProduct;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class LoanProductResource extends Resource
{
    protected static ?string $model = LoanProduct::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Financeiro';
    protected static ?string $navigationLabel = 'Produtos de Crédito';
    protected static ?string $modelLabel = 'Produto de Crédito';
    protected static ?string $pluralModelLabel = 'Produtos de Crédito';
    protected static ?int $navigationSort = 2;

    protected const TYPES = [
        'pessoal'    => 'Pessoal',
        'consignado' => 'Consignado',
        'empresarial'=> 'Empresarial',
        'garantia'   => 'Com garantia',
        'imobiliario'=> 'Imobiliário',
    ];

    protected const STATUSES = [
        'active'   => 'Ativo',
        'inactive' => 'Inativo',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'type'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Tipo'     => self::TYPES[$record->type] ?? $record->type,
            'Taxa'     => $record->interest_rate . '% a.m.',
            'Prazo'    => $record->term_months . ' meses',
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'active')->count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Informações do produto')
                            ->description('Nome, tipo e condições do produto de crédito.')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome do produto')
                                    ->required()
                                    ->maxLength(120)
                                    ->columnSpanFull(),
                                Forms\Components\Select::make('type')
                                    ->label('Tipo')
                                    ->options(self::TYPES)
                                    ->searchable()
                                    ->native(false)
                                    ->required(),
                                Forms\Components\Select::make('status')
                                    ->label('Status')
                                    ->options(self::STATUSES)
                                    ->default('active')
                                    ->native(false)
                                    ->required(),
                                Forms\Components\RichEditor::make('description')
                                    ->label('Descrição')
                                    ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'link', 'h2', 'h3', 'blockquote'])
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Condições financeiras')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Forms\Components\TextInput::make('interest_rate')
                                    ->label('Taxa mensal (%)')
                                    ->numeric()
                                    ->suffix('%')
                                    ->required()
                                    ->minValue(0.01)
                                    ->helperText('Ex.: 2.49 = 2,49% a.m.'),
                                Forms\Components\TextInput::make('term_months')
                                    ->label('Prazo máximo (meses)')
                                    ->numeric()
                                    ->required()
                                    ->minValue(1)
                                    ->suffix('meses'),
                                Forms\Components\TextInput::make('min_amount')
                                    ->label('Valor mínimo')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->required()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('max_amount')
                                    ->label('Valor máximo')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->required()
                                    ->minValue(0),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Produto')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => self::TYPES[$state] ?? $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('interest_rate')
                    ->label('Taxa a.m.')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.') . '%')
                    ->sortable()
                    ->summarize(Average::make()->label('Média')->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.') . '%')),
                Tables\Columns\TextColumn::make('term_months')
                    ->label('Prazo')
                    ->formatStateUsing(fn (int $state): string => $state . ' meses')
                    ->sortable(),
                Tables\Columns\TextColumn::make('min_amount')
                    ->label('Mín.')
                    ->money('BRL')
                    ->sortable(),
                Tables\Columns\TextColumn::make('max_amount')
                    ->label('Máx.')
                    ->money('BRL')
                    ->sortable(),
                Tables\Columns\TextColumn::make('loans_count')
                    ->label('Empréstimos')
                    ->counts('loans')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(self::TYPES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
                Tables\Filters\Filter::make('taxa')
                    ->form([
                        Forms\Components\TextInput::make('rate_from')->label('Taxa de (%)')->numeric(),
                        Forms\Components\TextInput::make('rate_to')->label('Taxa até (%)')->numeric(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['rate_from'], fn (Builder $q, $v): Builder => $q->where('interest_rate', '>=', $v))
                            ->when($data['rate_to'], fn (Builder $q, $v): Builder => $q->where('interest_rate', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['rate_from'] ?? null) {
                            $indicators[] = 'Taxa a partir de ' . $data['rate_from'] . '%';
                        }
                        if ($data['rate_to'] ?? null) {
                            $indicators[] = 'Taxa até ' . $data['rate_to'] . '%';
                        }
                        return $indicators;
                    }),
                Tables\Filters\Filter::make('valor')
                    ->form([
                        Forms\Components\TextInput::make('min')->label('Valor mín.')->numeric()->prefix('R$'),
                        Forms\Components\TextInput::make('max')->label('Valor máx.')->numeric()->prefix('R$'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['min'], fn (Builder $q, $v): Builder => $q->where('max_amount', '>=', $v))
                            ->when($data['max'], fn (Builder $q, $v): Builder => $q->where('min_amount', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\ReplicateAction::make()
                        ->beforeReplicaSaved(function (LoanProduct $replica): void {
                            $replica->name = $replica->name . ' (cópia)';
                            $replica->status = 'inactive';
                        }),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'active']))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Produtos ativados')->success()->send()),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'inactive']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make()
                        ->schema([
                            Infolists\Components\TextEntry::make('name')->label('Produto')->size('lg')->weight('bold'),
                            Infolists\Components\TextEntry::make('description')->label('Descrição')->html()->placeholder('—'),
                        ]),
                    Infolists\Components\Section::make('Tipo & status')
                        ->schema([
                            Infolists\Components\TextEntry::make('type')
                                ->label('Tipo')
                                ->badge()
                                ->color('gray')
                                ->formatStateUsing(fn (string $state): string => self::TYPES[$state] ?? $state),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger')
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Condições financeiras')
                    ->schema([
                        Infolists\Components\TextEntry::make('interest_rate')
                            ->label('Taxa a.m.')
                            ->state(fn (LoanProduct $record): string => number_format((float) $record->interest_rate, 2, ',', '.') . '% a.m.')
                            ->weight('bold')
                            ->color('warning'),
                        Infolists\Components\TextEntry::make('term_months')
                            ->label('Prazo máximo')
                            ->state(fn (LoanProduct $record): string => $record->term_months . ' meses'),
                        Infolists\Components\TextEntry::make('min_amount')->label('Valor mínimo')->money('BRL'),
                        Infolists\Components\TextEntry::make('max_amount')->label('Valor máximo')->money('BRL')->weight('bold')->color('success'),
                        Infolists\Components\TextEntry::make('loans_count')
                            ->label('Empréstimos ativos')
                            ->state(fn (LoanProduct $record): int => $record->loans()->where('status', 'ativo')->count())
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('total_portfolio')
                            ->label('Carteira total')
                            ->state(fn (LoanProduct $record): string => 'R$ ' . number_format((float) $record->loans()->where('status', 'ativo')->sum('principal'), 2, ',', '.')),
                    ])
                    ->columns(3),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListLoanProducts::route('/'),
            'create' => Pages\CreateLoanProduct::route('/create'),
            'view'   => Pages\ViewLoanProduct::route('/{record}'),
            'edit'   => Pages\EditLoanProduct::route('/{record}/edit'),
        ];
    }
}
