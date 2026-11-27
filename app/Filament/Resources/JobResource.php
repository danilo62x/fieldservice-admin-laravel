<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JobResource\Pages;
use App\Filament\Resources\JobResource\RelationManagers;
use App\Models\Job;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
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

class JobResource extends Resource
{
    protected static ?string $model = Job::class;
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationGroup = 'Operação';
    protected static ?string $navigationLabel = 'Ordens de Serviço';
    protected static ?string $modelLabel = 'OS';
    protected static ?string $pluralModelLabel = 'Ordens de Serviço';
    protected static ?int $navigationSort = 1;

    protected const TIPOS = [
        'instalacao' => 'Instalação',
        'manutencao' => 'Manutenção',
        'reparo'     => 'Reparo',
        'inspecao'   => 'Inspeção',
        'emergencia' => 'Emergência',
    ];

    protected const TIPO_COLORS = [
        'instalacao' => 'info',
        'manutencao' => 'primary',
        'reparo'     => 'warning',
        'inspecao'   => 'gray',
        'emergencia' => 'danger',
    ];

    protected const PRIORIDADES = [
        'baixa' => 'Baixa',
        'media' => 'Média',
        'alta'  => 'Alta',
    ];

    protected const PRIORIDADE_COLORS = [
        'baixa' => 'gray',
        'media' => 'warning',
        'alta'  => 'danger',
    ];

    protected const STATUSES = [
        'aberta'      => 'Aberta',
        'agendada'    => 'Agendada',
        'em_execucao' => 'Em execução',
        'concluida'   => 'Concluída',
        'cancelada'   => 'Cancelada',
    ];

    protected const STATUS_COLORS = [
        'aberta'      => 'warning',
        'agendada'    => 'info',
        'em_execucao' => 'primary',
        'concluida'   => 'success',
        'cancelada'   => 'danger',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'description'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Cliente'   => $record->customer?->name ?? '—',
            'Técnico'   => $record->technician?->name ?? '—',
            'Status'    => self::STATUSES[$record->status] ?? $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Job::whereIn('status', ['aberta', 'agendada', 'em_execucao'])->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados da OS')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('number')
                            ->label('Número')
                            ->required()
                            ->default(fn (): string => 'OS-' . strtoupper(Str::random(6)))
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Forms\Components\Select::make('customer_id')
                            ->label('Cliente')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Nome')->required(),
                                Forms\Components\TextInput::make('email')->label('Email')->email()->required()->unique('customers', 'email'),
                            ]),
                        Forms\Components\Select::make('technician_id')
                            ->label('Técnico')
                            ->relationship('technician', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('asset_id')
                            ->label('Equipamento')
                            ->relationship('asset', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('tipo')
                            ->label('Tipo')
                            ->options(self::TIPOS)
                            ->default('manutencao')
                            ->native(false)
                            ->required(),
                        Forms\Components\Select::make('prioridade')
                            ->label('Prioridade')
                            ->options(self::PRIORIDADES)
                            ->default('media')
                            ->native(false)
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::STATUSES)
                            ->default('aberta')
                            ->native(false)
                            ->required(),
                        Forms\Components\DateTimePicker::make('scheduled_at')
                            ->label('Agendamento')
                            ->displayFormat('d/m/Y H:i'),
                        Forms\Components\Textarea::make('description')
                            ->label('Descrição do problema')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Peças & serviços')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->label('')
                            ->schema([
                                Forms\Components\TextInput::make('description')
                                    ->label('Peça / serviço')
                                    ->required()
                                    ->columnSpan(5),
                                Forms\Components\TextInput::make('quantity')
                                    ->label('Qtd')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(0.01)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->columnSpan(2),
                                Forms\Components\TextInput::make('unit_price')
                                    ->label('Preço un.')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->default(0)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->columnSpan(2),
                            ])
                            ->columns(9)
                            ->live()
                            ->defaultItems(1)
                            ->reorderableWithButtons()
                            ->collapsible()
                            ->cloneable()
                            ->itemLabel(fn (array $state): ?string => $state['description'] ?? 'Novo item')
                            ->addActionLabel('Adicionar peça / serviço'),

                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\Placeholder::make('resumo_valor')
                                ->label('Valor estimado')
                                ->content(function (Get $get): string {
                                    $total = collect($get('items') ?? [])
                                        ->sum(fn ($i): float => (float) ($i['quantity'] ?? 0) * (float) ($i['unit_price'] ?? 0));
                                    return 'R$ ' . number_format($total, 2, ',', '.');
                                }),
                        ]),
                    ]),

                Forms\Components\Section::make('Conclusão & observações')
                    ->icon('heroicon-o-check-badge')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        Forms\Components\DateTimePicker::make('completed_at')
                            ->label('Concluído em')
                            ->displayFormat('d/m/Y H:i'),
                        Forms\Components\TextInput::make('valor')
                            ->label('Valor final (R$)')
                            ->numeric()
                            ->prefix('R$')
                            ->default(0),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações técnicas')
                            ->rows(3)
                            ->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable()
                    ->default('—'),
                Tables\Columns\TextColumn::make('technician.name')
                    ->label('Técnico')
                    ->searchable()
                    ->sortable()
                    ->default('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => self::TIPO_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::TIPOS[$state] ?? $state),
                Tables\Columns\TextColumn::make('prioridade')
                    ->label('Prioridade')
                    ->badge()
                    ->color(fn (string $state): string => self::PRIORIDADE_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::PRIORIDADES[$state] ?? $state),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('valor')
                    ->label('Valor')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')->money('BRL')),
                Tables\Columns\TextColumn::make('scheduled_at')
                    ->label('Agendado')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(self::TIPOS)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('prioridade')
                    ->label('Prioridade')
                    ->options(self::PRIORIDADES),
                Tables\Filters\SelectFilter::make('technician')
                    ->label('Técnico')
                    ->relationship('technician', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('scheduled_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Agendado de'),
                        Forms\Components\DatePicker::make('until')->label('Agendado até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('scheduled_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('scheduled_at', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('concluir')
                    ->label('Concluir OS')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Concluir Ordem de Serviço')
                    ->modalDescription('Confirmar a conclusão desta OS?')
                    ->visible(fn (Job $record): bool => $record->status === 'em_execucao')
                    ->action(function (Job $record): void {
                        $record->update([
                            'status'       => 'concluida',
                            'completed_at' => now(),
                        ]);
                        Notification::make()->title('OS concluída com sucesso!')->success()->send();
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
                    Tables\Actions\BulkAction::make('markAgendada')
                        ->label('Marcar como agendada')
                        ->icon('heroicon-o-calendar')
                        ->color('info')
                        ->action(fn ($records) => $records->each->update(['status' => 'agendada']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('markCancelada')
                        ->label('Cancelar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'cancelada']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('scheduled_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('OS')
                        ->schema([
                            Infolists\Components\TextEntry::make('number')->label('Número')->weight('bold')->copyable(),
                            Infolists\Components\TextEntry::make('customer.name')->label('Cliente')->placeholder('—'),
                            Infolists\Components\TextEntry::make('technician.name')->label('Técnico')->placeholder('Não atribuído'),
                            Infolists\Components\TextEntry::make('asset.name')->label('Equipamento')->placeholder('—'),
                            Infolists\Components\TextEntry::make('tipo')
                                ->label('Tipo')
                                ->badge()
                                ->color(fn (string $state): string => self::TIPO_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::TIPOS[$state] ?? $state),
                            Infolists\Components\TextEntry::make('prioridade')
                                ->label('Prioridade')
                                ->badge()
                                ->color(fn (string $state): string => self::PRIORIDADE_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::PRIORIDADES[$state] ?? $state),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                            Infolists\Components\TextEntry::make('scheduled_at')->label('Agendado para')->dateTime('d/m/Y H:i')->placeholder('—'),
                        ])
                        ->columns(2),
                    Infolists\Components\Section::make('Financeiro')
                        ->schema([
                            Infolists\Components\TextEntry::make('valor')->label('Valor')->money('BRL')->size('lg')->weight('bold')->color('success'),
                            Infolists\Components\TextEntry::make('completed_at')->label('Concluído em')->dateTime('d/m/Y H:i')->placeholder('—'),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Descrição')
                    ->schema([
                        Infolists\Components\TextEntry::make('description')->label('')->placeholder('Sem descrição.'),
                    ]),
                Infolists\Components\Section::make('Peças & serviços')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('description')->label('Peça / Serviço')->columnSpan(2),
                                Infolists\Components\TextEntry::make('quantity')->label('Qtd'),
                                Infolists\Components\TextEntry::make('unit_price')->label('Preço un.')->money('BRL'),
                            ])
                            ->columns(4),
                    ]),
                Infolists\Components\Section::make('Observações técnicas')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\JobItemsRelationManager::class,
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
            'index'  => Pages\ListJobs::route('/'),
            'create' => Pages\CreateJob::route('/create'),
            'view'   => Pages\ViewJob::route('/{record}'),
            'edit'   => Pages\EditJob::route('/{record}/edit'),
        ];
    }
}
