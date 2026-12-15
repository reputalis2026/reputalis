<?php

namespace App\Filament\Resources\DistributorResource\Pages;

use App\Filament\Resources\DistributorResource;
use App\Models\Client;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListDistributors extends ListRecords
{
    protected static string $resource = DistributorResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getTitle(): string
    {
        return __('panel.distributors.navigation_label');
    }

    public function getMaxContentWidth(): \Filament\Support\Enums\MaxWidth|string|null
    {
        return \Filament\Support\Enums\MaxWidth::Full;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('panel.distributors.create_action'))
                ->visible(fn () => auth()->user()?->isSuperAdmin() ?? false),
        ];
    }

    public function getTabs(): array
    {
        return [
            'activos' => Tab::make(__('client.table.active'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true)),
            'inactivos' => Tab::make(__('client.table.inactive'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false)),
        ];
    }

    protected function getTableQuery(): Builder
    {
        return parent::getTableQuery()
            ->select([
                'clients.id',
                'clients.namecommercial',
                'clients.razon_social',
                'clients.fecha_inicio_alta',
                'clients.fecha_fin',
                'clients.is_active',
                'clients.deleted_at',
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->getTableQuery())
            ->defaultSort('namecommercial')
            ->recordUrl(fn (Client $record): string => DistributorResource::getUrl('view', ['record' => $record]))
            ->columns([
                Tables\Columns\TextColumn::make('namecommercial')
                    ->label(__('client.form.commercial_name'))
                    ->url(fn (Client $record): string => DistributorResource::getUrl('view', ['record' => $record]))
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('razon_social')
                    ->label(__('client.form.social_name'))
                    ->placeholder(__('common.placeholders.empty'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('fecha_inicio_alta')
                    ->label(__('common.fields.start_date'))
                    ->date('d/m/Y')
                    ->placeholder(__('common.placeholders.empty'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('fecha_fin')
                    ->label(__('common.fields.end_date'))
                    ->date('d/m/Y')
                    ->placeholder(__('common.placeholders.empty'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('estado')
                    ->label(__('common.fields.status'))
                    ->state(fn (Client $record): string => $record->is_active ? __('common.status.active') : __('common.status.inactive'))
                    ->badge()
                    ->color(fn (Client $record): string => $record->is_active ? 'success' : 'warning'),
            ]);
    }

    public function getTableEmptyStateHeading(): ?string
    {
        return __('panel.distributors.empty_heading');
    }

    public function getTableEmptyStateDescription(): ?string
    {
        return __('panel.distributors.empty_description');
    }
}
