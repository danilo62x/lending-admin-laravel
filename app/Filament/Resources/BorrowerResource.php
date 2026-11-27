<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BorrowerResource\Pages;
use App\Filament\Resources\BorrowerResource\RelationManagers;
use App\Models\Borrower;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BorrowerResource extends Resource
{
    protected static ?string $model = Borrower::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'Cadastros';
    protected static ?string $navigationLabel = 'Tomadores';
    protected static ?string $modelLabel = 'Tomador';
    protected static ?string $pluralModelLabel = 'Tomadores';
    protected static ?int $navigationSort = 1;

    protected const STATUSES = [
        'active'   => 'Ativo',
        'inactive' => 'Inativo',
    ];

    protected const SCORE_RANGES = [
        'A' => [900, 1000],
        'B' => [750, 899],
        'C' => [600, 749],
        'D' => [450, 599],
        'E' => [300, 449],
    ];

    protected const STATES = [
        'AC' => 'Acre',        'AL' => 'Alagoas',      'AP' => 'Amapá',
        'AM' => 'Amazonas',    'BA' => 'Bahia',         'CE' => 'Ceará',
        'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo', 'GO' => 'Goiás',
        'MA' => 'Maranhão',    'MT' => 'Mato Grosso',  'MS' => 'Mato Grosso do Sul',
        'MG' => 'Minas Gerais','PA' => 'Pará',          'PB' => 'Paraíba',
        'PR' => 'Paraná',      'PE' => 'Pernambuco',   'PI' => 'Piauí',
        'RJ' => 'Rio de Janeiro','RN' => 'Rio Grande do Norte','RS' => 'Rio Grande do Sul',
        'RO' => 'Rondônia',    'RR' => 'Roraima',      'SC' => 'Santa Catarina',
        'SP' => 'São Paulo',   'SE' => 'Sergipe',       'TO' => 'Tocantins',
    ];

    public static function scoreGrade(int $score): string
    {
        foreach (self::SCORE_RANGES as $grade => [$min, $max]) {
            if ($score >= $min && $score <= $max) {
                return $grade;
            }
        }
        return 'E';
    }

    public static function scoreColor(int $score): string
    {
        return match (static::scoreGrade($score)) {
            'A'     => 'success',
            'B'     => 'info',
            'C'     => 'warning',
            default => 'danger',
        };
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'cpf', 'email'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'CPF'   => $record->cpf,
            'Email' => $record->email,
            'Score' => (string) $record->credit_score,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Dados do tomador')
                            ->description('Identificação e contato do cliente.')
                            ->icon('heroicon-o-identification')
                            ->schema([
                                Forms\Components\FileUpload::make('avatar')
                                    ->label('Foto')
                                    ->avatar()
                                    ->image()
                                    ->imageEditor()
                                    ->directory('avatars')
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome completo')
                                    ->required()
                                    ->maxLength(120),
                                Forms\Components\TextInput::make('cpf')
                                    ->label('CPF')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->mask('999.999.999-99')
                                    ->maxLength(14),
                                Forms\Components\TextInput::make('email')
                                    ->label('E-mail')
                                    ->email()
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->prefixIcon('heroicon-o-envelope'),
                                Forms\Components\TextInput::make('phone')
                                    ->label('Telefone')
                                    ->tel()
                                    ->maxLength(20)
                                    ->prefixIcon('heroicon-o-phone'),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('city')
                                        ->label('Cidade')
                                        ->maxLength(80),
                                    Forms\Components\Select::make('state')
                                        ->label('UF')
                                        ->options(self::STATES)
                                        ->searchable()
                                        ->native(false),
                                ]),
                            ])
                            ->columns(2),
                        Forms\Components\Section::make('Observações')
                            ->icon('heroicon-o-pencil-square')
                            ->collapsed()
                            ->schema([
                                Forms\Components\Textarea::make('notes')
                                    ->label('Notas internas')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Perfil de crédito')
                            ->icon('heroicon-o-chart-bar')
                            ->schema([
                                Forms\Components\TextInput::make('credit_score')
                                    ->label('Score de crédito')
                                    ->numeric()
                                    ->default(500)
                                    ->minValue(0)
                                    ->maxValue(1000)
                                    ->required()
                                    ->helperText('0 = muito ruim · 1000 = excelente'),
                            ]),
                        Forms\Components\Section::make('Status')
                            ->icon('heroicon-o-check-badge')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->label('Status')
                                    ->options(self::STATUSES)
                                    ->default('active')
                                    ->native(false)
                                    ->required(),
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
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (Borrower $record): string => 'https://ui-avatars.com/api/?background=0ea5e9&color=fff&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Tomador')
                    ->description(fn (Borrower $record): string => $record->cpf)
                    ->searchable(['name', 'cpf', 'email'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('city')
                    ->label('Cidade / UF')
                    ->formatStateUsing(fn (Borrower $record): string => trim(($record->city ?? '') . ($record->state ? ' / ' . $record->state : '')))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('credit_score')
                    ->label('Score')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => $state . ' (' . static::scoreGrade($state) . ')')
                    ->color(fn (int $state): string => static::scoreColor($state))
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
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastro')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
                Tables\Filters\SelectFilter::make('state')
                    ->label('Estado')
                    ->options(self::STATES)
                    ->searchable(),
                Tables\Filters\Filter::make('score_alto')
                    ->label('Score alto (≥ 750)')
                    ->query(fn (Builder $query): Builder => $query->where('credit_score', '>=', 750))
                    ->toggle(),
                Tables\Filters\Filter::make('score_baixo')
                    ->label('Score baixo (< 450)')
                    ->query(fn (Builder $query): Builder => $query->where('credit_score', '<', 450))
                    ->toggle(),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Cadastrado de'),
                        Forms\Components\DatePicker::make('until')->label('Cadastrado até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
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
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'active']))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Tomadores ativados')->success()->send()),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'inactive']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make()
                    ->schema([
                        Infolists\Components\Split::make([
                            Infolists\Components\ImageEntry::make('avatar')
                                ->label('')
                                ->circular()
                                ->defaultImageUrl(fn (Borrower $record): string => 'https://ui-avatars.com/api/?background=0ea5e9&color=fff&size=128&name=' . urlencode($record->name))
                                ->grow(false),
                            Infolists\Components\Grid::make(2)->schema([
                                Infolists\Components\TextEntry::make('name')->label('Nome')->size('lg')->weight('bold'),
                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger')
                                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                                Infolists\Components\TextEntry::make('cpf')->label('CPF')->copyable(),
                                Infolists\Components\TextEntry::make('email')->label('E-mail')->icon('heroicon-o-envelope')->copyable(),
                                Infolists\Components\TextEntry::make('phone')->label('Telefone')->icon('heroicon-o-phone')->placeholder('—'),
                                Infolists\Components\TextEntry::make('city')
                                    ->label('Cidade / UF')
                                    ->state(fn (Borrower $record): string => trim(($record->city ?? '') . ($record->state ? ' / ' . $record->state : '')))
                                    ->placeholder('—'),
                            ]),
                        ])->from('md'),
                    ]),
                Infolists\Components\Section::make('Perfil financeiro')
                    ->schema([
                        Infolists\Components\TextEntry::make('credit_score')
                            ->label('Score de crédito')
                            ->state(fn (Borrower $record): string => $record->credit_score . ' (' . static::scoreGrade((int) $record->credit_score) . ')')
                            ->badge()
                            ->color(fn (Borrower $record): string => static::scoreColor((int) $record->credit_score)),
                        Infolists\Components\TextEntry::make('loans_count')
                            ->label('Total de empréstimos')
                            ->state(fn (Borrower $record): int => $record->loans()->count())
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('total_borrowed')
                            ->label('Total contratado')
                            ->state(fn (Borrower $record): string => 'R$ ' . number_format((float) $record->loans()->sum('principal'), 2, ',', '.')),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Cliente desde')
                            ->date('d/m/Y'),
                    ])
                    ->columns(4),
                Infolists\Components\Section::make('Observações')
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\LoansRelationManager::class,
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
            'index'  => Pages\ListBorrowers::route('/'),
            'create' => Pages\CreateBorrower::route('/create'),
            'view'   => Pages\ViewBorrower::route('/{record}'),
            'edit'   => Pages\EditBorrower::route('/{record}/edit'),
        ];
    }
}
