<?php

namespace App\Filament\Resources\ClientResource\Pages;

use App\Filament\Resources\ClientResource;
use App\Models\Client;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListClients extends ListRecords
{
    protected static string $resource = ClientResource::class;

    public function mount(): void
    {
        parent::mount();

        // El rol cliente no debe ver el listado; redirigir a su dashboard.
        $user = auth()->user();
        if ($user?->isClientOwner() && $user->ownedClient) {
            $this->redirect(ClientResource::getUrl('dashboard', ['record' => $user->ownedClient]));
        }
    }

    public function getTitle(): string
    {
        return __('client.pages.list_title');
    }

    public function getBreadcrumbs(): array
    {
        // Quitar breadcrumb superior "Cliente > Listado"
        return [];
    }

    public function getMaxContentWidth(): \Filament\Support\Enums\MaxWidth|string|null
    {
        return \Filament\Support\Enums\MaxWidth::Full;
    }

    public function getTabs(): array
    {
        return [
            'activos' => Tab::make(__('client.table.active'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true)),
            'inactivos' => Tab::make(__('client.table.inactive'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false)),
            'baja_proxima' => Tab::make(__('client.table.ending_soon'))
                ->modifyQueryUsing(function (Builder $query): Builder {
                    $limit = Carbon::today()->addMonths(2)->endOfDay();

                    return $query
                        ->where('is_active', true)
                        ->whereNotNull('fecha_fin')
                        ->where('fecha_fin', '<=', $limit);
                }),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('common.actions.create'))
                ->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->isDistributor() ?? false),
        ];
    }

    protected function getTableQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getTableQuery()
            ->select([
                'clients.id',
                'clients.namecommercial',
                'clients.razon_social',
                'clients.fecha_inicio_alta',
                'clients.fecha_fin',
                'clients.is_active',
                'clients.deleted_at',
                'clients.owner_id',
                'clients.created_by',
            ]);

        if (auth()->user()?->isClientOwner()) {
            $user = auth()->user();
            $query = $query->where('owner_id', $user->id);
        }

        if (auth()->user()?->isDistributor()) {
            $query = $query->where('created_by', auth()->id());
        }

        return $query;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->getTableQuery())
            ->defaultSort('namecommercial')
            ->recordUrl(fn (Client $record): string => ClientResource::getUrl('hub', ['record' => $record]))
            ->columns([
                Tables\Columns\TextColumn::make('namecommercial')
                    ->label(__('client.form.commercial_name'))
                    ->url(fn (Client $record): string => ClientResource::getUrl('hub', ['record' => $record]))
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
                    ->state(fn (Client $record): string => $record->trashed() ? __('common.status.deleted') : ($record->is_active ? __('common.status.active') : __('common.status.inactive')))
                    ->badge()
                    ->color(fn (Client $record): string => $record->trashed() ? 'danger' : ($record->is_active ? 'success' : 'warning')),
            ]);
    }

    public function getTableHeading(): ?string
    {
        return __('client.pages.list_heading');
    }

    public function getTableEmptyStateHeading(): ?string
    {
        return __('client.table.empty_heading');
    }

    public function getTableEmptyStateDescription(): ?string
    {
        return __('client.table.empty_description');
    }
}
