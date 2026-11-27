<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssetResource\Pages;
use App\Models\Asset;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AssetResource extends Resource
{
    protected static ?string $model = Asset::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';
    protected static ?string $navigationGroup = 'Cadastros';
    protected static ?string $navigationLabel = 'Equipamentos';
    protected static ?string $modelLabel = 'Equipamento';
    protected static ?string $pluralModelLabel = 'Equipamentos';
    protected static ?int $navigationSort = 3;

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'serial', 'model', 'brand'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Cliente'    => $record->customer?->name ?? '—',
            'Fabricante' => $record->brand ?: '—',
            'Série'      => $record->serial ?: '—',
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
                        Forms\Components\Section::make('Dados do equipamento')
                            ->description('Identificação e localização do ativo.')
                            ->icon('heroicon-o-cpu-chip')
                            ->schema([
                                Forms\Components\Select::make('customer_id')
                                    ->label('Cliente')
                                    ->relationship('customer', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome do equipamento')
                                    ->required()
                                    ->maxLength(150)
                                    ->columnSpanFull(),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('brand')
                                        ->label('Fabricante')
                                        ->maxLength(100),
                                    Forms\Components\TextInput::make('model')
                                        ->label('Modelo')
                                        ->maxLength(100),
                                    Forms\Components\TextInput::make('serial')
                                        ->label('Número de série')
                                        ->maxLength(100),
                                    Forms\Components\DatePicker::make('installed_at')
                                        ->label('Data de instalação')
                                        ->displayFormat('d/m/Y'),
                                ]),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Imagem')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Forms\Components\FileUpload::make('image')
                                    ->label('Foto do equipamento')
                                    ->image()
                                    ->imageEditor()
                                    ->directory('assets')
                                    ->maxSize(2048)
                                    ->helperText('PNG ou JPG até 2 MB.')
                                    ->nullable(),
                            ]),
                        Forms\Components\Section::make('Observações')
                            ->icon('heroicon-o-pencil-square')
                            ->schema([
                                Forms\Components\Textarea::make('notes')
                                    ->label('Notas técnicas')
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
                Tables\Columns\ImageColumn::make('image')
                    ->label('')
                    ->square()
                    ->size(48)
                    ->defaultImageUrl(fn (Asset $record): string => 'https://ui-avatars.com/api/?background=eef2ff&color=465fff&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Equipamento')
                    ->description(fn (Asset $record): string => $record->serial ? 'S/N: ' . $record->serial : '—')
                    ->searchable(['name', 'serial'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('brand')
                    ->label('Fabricante')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('model')
                    ->label('Modelo')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('jobs_count')
                    ->label('OSs')
                    ->counts('jobs')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('installed_at')
                    ->label('Instalado em')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('customer')
                    ->label('Cliente')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('brand')
                    ->label('Fabricante')
                    ->options(fn (): array => Asset::query()->whereNotNull('brand')->distinct()->pluck('brand', 'brand')->all()),
                Tables\Filters\Filter::make('installed_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Instalado de'),
                        Forms\Components\DatePicker::make('until')->label('Instalado até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('installed_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('installed_at', '<=', $v));
                    }),
                Tables\Filters\Filter::make('has_open_jobs')
                    ->label('Com OS ativa')
                    ->query(fn (Builder $query): Builder => $query->whereHas('jobs', fn (Builder $q): Builder => $q->whereIn('status', ['aberta', 'agendada', 'em_execucao'])))
                    ->toggle(),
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
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('installed_at', 'desc')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make()
                        ->schema([
                            Infolists\Components\TextEntry::make('name')->label('Equipamento')->size('lg')->weight('bold'),
                            Infolists\Components\TextEntry::make('customer.name')->label('Cliente')->placeholder('—'),
                            Infolists\Components\TextEntry::make('brand')->label('Fabricante')->badge()->color('gray'),
                            Infolists\Components\TextEntry::make('model')->label('Modelo')->placeholder('—'),
                            Infolists\Components\TextEntry::make('serial')->label('Número de série')->copyable()->placeholder('—'),
                            Infolists\Components\TextEntry::make('installed_at')->label('Instalado em')->date('d/m/Y')->placeholder('—'),
                        ])
                        ->columns(2),
                    Infolists\Components\ImageEntry::make('image')
                        ->label('')
                        ->height(160)
                        ->defaultImageUrl(fn (Asset $record): string => 'https://ui-avatars.com/api/?background=eef2ff&color=465fff&size=200&name=' . urlencode($record->name))
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Resumo')
                    ->schema([
                        Infolists\Components\TextEntry::make('total_jobs')
                            ->label('Total de OSs')
                            ->state(fn (Asset $record): int => $record->jobs()->count())
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('jobs_abertas')
                            ->label('OSs abertas')
                            ->state(fn (Asset $record): int => $record->jobs()->whereIn('status', ['aberta', 'agendada', 'em_execucao'])->count())
                            ->badge()
                            ->color('warning'),
                    ])
                    ->columns(4),
                Infolists\Components\Section::make('Observações')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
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
            'index'  => Pages\ListAssets::route('/'),
            'create' => Pages\CreateAsset::route('/create'),
            'view'   => Pages\ViewAsset::route('/{record}'),
            'edit'   => Pages\EditAsset::route('/{record}/edit'),
        ];
    }
}
