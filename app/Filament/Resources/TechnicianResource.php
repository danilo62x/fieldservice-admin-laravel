<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TechnicianResource\Pages;
use App\Filament\Resources\TechnicianResource\RelationManagers;
use App\Models\Technician;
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

class TechnicianResource extends Resource
{
    protected static ?string $model = Technician::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?string $navigationGroup = 'Cadastros';
    protected static ?string $navigationLabel = 'Técnicos';
    protected static ?string $modelLabel = 'Técnico';
    protected static ?string $pluralModelLabel = 'Técnicos';
    protected static ?int $navigationSort = 2;

    protected const STATUSES = [
        'disponivel' => 'Disponível',
        'em_campo'   => 'Em campo',
        'folga'      => 'Folga',
    ];

    protected const STATUS_COLORS = [
        'disponivel' => 'success',
        'em_campo'   => 'warning',
        'folga'      => 'gray',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'specialty'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Especialidade' => $record->specialty ?: '—',
            'Status'        => self::STATUSES[$record->status] ?? $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Technician::where('status', 'disponivel')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Dados do técnico')
                            ->description('Informações de contato e especialidade.')
                            ->icon('heroicon-o-wrench-screwdriver')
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
                                Forms\Components\TextInput::make('email')
                                    ->label('Email')
                                    ->email()
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->prefixIcon('heroicon-o-envelope'),
                                Forms\Components\TextInput::make('phone')
                                    ->label('Telefone')
                                    ->tel()
                                    ->maxLength(30)
                                    ->prefixIcon('heroicon-o-phone'),
                                Forms\Components\TextInput::make('specialty')
                                    ->label('Especialidade')
                                    ->maxLength(100)
                                    ->prefixIcon('heroicon-o-academic-cap'),
                            ])
                            ->columns(2),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Disponibilidade')
                            ->icon('heroicon-o-clock')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->label('Status')
                                    ->options(self::STATUSES)
                                    ->default('disponivel')
                                    ->native(false)
                                    ->required(),
                            ]),
                        Forms\Components\Section::make('Observações')
                            ->icon('heroicon-o-pencil-square')
                            ->schema([
                                Forms\Components\Textarea::make('notes')
                                    ->label('Notas')
                                    ->rows(4),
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
                    ->defaultImageUrl(fn (Technician $record): string => 'https://ui-avatars.com/api/?background=0f766e&color=fff&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Técnico')
                    ->description(fn (Technician $record): string => $record->specialty ?: '—')
                    ->searchable(['name', 'email'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telefone')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('jobs_count')
                    ->label('OSs Ativas')
                    ->counts('jobs')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastrado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
                Tables\Filters\Filter::make('specialty')
                    ->form([
                        Forms\Components\TextInput::make('specialty')->label('Especialidade'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['specialty'],
                            fn (Builder $q, $v): Builder => $q->where('specialty', 'like', "%{$v}%")
                        );
                    }),
                Tables\Filters\Filter::make('has_open_jobs')
                    ->label('Com OS em andamento')
                    ->query(fn (Builder $query): Builder => $query->whereHas('jobs', fn (Builder $q): Builder => $q->whereIn('status', ['agendada', 'em_execucao'])))
                    ->toggle(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('setDisponivel')
                    ->label('Marcar disponível')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Technician $record): bool => $record->status !== 'disponivel')
                    ->action(function (Technician $record): void {
                        $record->update(['status' => 'disponivel']);
                        Notification::make()->title('Técnico marcado como disponível')->success()->send();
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
                    Tables\Actions\BulkAction::make('setDisponivel')
                        ->label('Marcar disponível')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'disponivel']))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Técnicos marcados como disponíveis')->success()->send()),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name', 'asc')
            ->striped();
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
                                ->defaultImageUrl(fn (Technician $record): string => 'https://ui-avatars.com/api/?background=0f766e&color=fff&size=128&name=' . urlencode($record->name))
                                ->grow(false),
                            Infolists\Components\Grid::make(2)->schema([
                                Infolists\Components\TextEntry::make('name')->label('Nome')->size('lg')->weight('bold'),
                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                                Infolists\Components\TextEntry::make('email')->label('Email')->icon('heroicon-o-envelope')->copyable(),
                                Infolists\Components\TextEntry::make('phone')->label('Telefone')->icon('heroicon-o-phone')->placeholder('—'),
                                Infolists\Components\TextEntry::make('specialty')->label('Especialidade')->icon('heroicon-o-academic-cap')->placeholder('—'),
                            ]),
                        ])->from('md'),
                    ]),
                Infolists\Components\Section::make('Resumo')
                    ->schema([
                        Infolists\Components\TextEntry::make('jobs_total')
                            ->label('Total de OSs')
                            ->state(fn (Technician $record): int => $record->jobs()->count())
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('jobs_concluidas')
                            ->label('OSs concluídas')
                            ->state(fn (Technician $record): int => $record->jobs()->where('status', 'concluida')->count())
                            ->badge()
                            ->color('success'),
                        Infolists\Components\TextEntry::make('total_faturado')
                            ->label('Total faturado')
                            ->state(fn (Technician $record): string => 'R$ ' . number_format((float) $record->jobs()->where('status', 'concluida')->sum('valor'), 2, ',', '.')),
                        Infolists\Components\TextEntry::make('created_at')->label('Cadastrado em')->date('d/m/Y'),
                    ])
                    ->columns(4),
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
            RelationManagers\TechnicianJobsRelationManager::class,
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
            'index'  => Pages\ListTechnicians::route('/'),
            'create' => Pages\CreateTechnician::route('/create'),
            'view'   => Pages\ViewTechnician::route('/{record}'),
            'edit'   => Pages\EditTechnician::route('/{record}/edit'),
        ];
    }
}
