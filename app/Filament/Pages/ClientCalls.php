<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ClientResource;
use App\Models\Client;
use App\Models\User;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientCalls extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-phone-arrow-up-right';

    protected static string $view = 'filament.pages.client-calls';

    public static function getNavigationLabel(): string
    {
        return __('client.menu.calls');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('client.menu.clients');
    }

    public function getTitle(): string
    {
        return __('client.calls.pending_title');
    }

    public function getMaxContentWidth(): \Filament\Support\Enums\MaxWidth|string|null
    {
        return \Filament\Support\Enums\MaxWidth::Full;
    }

    public static function shouldRegisterNavigation(): bool
    {
        if (! \App\Support\ClientPanel::allowsAdminNavigation()) {
            return false;
        }

        $user = auth()->user();

        return $user?->isSuperAdmin() === true || $user?->isDistributor() === true;
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->isSuperAdmin() === true || $user?->isDistributor() === true;
    }

    public static function getNavigationBadge(): ?string
    {
        $attention = static::callsAttention();

        return $attention === null ? null : (string) $attention['count'];
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $attention = static::callsAttention();

        return $attention['color'] ?? null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        $attention = static::callsAttention();

        return match ($attention['color'] ?? null) {
            'danger' => __('calls.badge_overdue'),
            'success' => __('calls.badge_today'),
            default => null,
        };
    }

    /**
     * Rojo con el número de llamadas vencidas. Verde con las de hoy, si no hay vencidas.
     *
     * @return array{color: string, count: int}|null
     */
    public static function callsAttention(): ?array
    {
        static $resolved = false;
        static $attention = null;

        if ($resolved) {
            return $attention;
        }

        $resolved = true;

        if (! static::canAccess()) {
            return $attention;
        }

        $now = now();
        $overdue = static::callsQuery()
            ->where('next_call_at', '<', $now)
            ->count();

        if ($overdue > 0) {
            return $attention = ['color' => 'danger', 'count' => $overdue];
        }

        $today = static::callsQuery()
            ->whereBetween('next_call_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
            ->count();

        if ($today > 0) {
            return $attention = ['color' => 'success', 'count' => $today];
        }

        return $attention;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->getTableQuery())
            ->columns([
                TextColumn::make('namecommercial')
                    ->label(__('common.fields.client'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('next_call_at')
                    ->label(__('client.table.next_call'))
                    ->sortable()
                    ->html()
                    ->formatStateUsing(fn ($state, Client $record): string => $this->callDateHtml($record->next_call_at, true)),
                TextColumn::make('last_call_at')
                    ->label(__('client.table.last_call'))
                    ->sortable()
                    ->html()
                    ->formatStateUsing(fn ($state, Client $record): string => $this->callDateHtml($record->last_call_at, false)),
            ])
            ->recordUrl(fn (Client $record): string => ClientResource::getUrl('llamadas', ['record' => $record, 'from' => 'calls']))
            ->emptyStateHeading(__('client.calls.pending_empty_heading'))
            ->emptyStateIcon('heroicon-o-phone-arrow-up-right');
    }

    protected function getTableQuery(): Builder
    {
        return static::callsQuery()
            ->with(['owner', 'calls' => fn ($q) => $q->latest('called_at')])
            ->select(['id', 'namecommercial', 'last_call_at', 'next_call_at', 'created_by'])
            ->orderByRaw('next_call_at IS NULL, next_call_at ASC')
            ->orderBy('namecommercial');
    }

    protected function callDateHtml(mixed $at, bool $markNext): string
    {
        if (! $at) {
            $empty = $markNext
                ? __('common.placeholders.empty')
                : __('client.table.no_calls_yet');

            return '<span class="call-date">'.e($empty).'</span>';
        }

        $moment = \Carbon\Carbon::parse($at);
        $tone = $markNext ? $this->nextCallTone($moment) : '';
        $class = trim('call-date '.($tone !== '' ? 'is-marked '.$tone : ''));

        return '<span class="'.$class.'">'.e($moment->format('d/m/Y H:i')).'</span>';
    }

    protected function nextCallTone(\Carbon\Carbon $at): string
    {
        $now = now();

        if ($at->lt($now)) {
            return 'is-overdue';
        }

        if ($at->isSameDay($now)) {
            return 'is-today';
        }

        if ($at->lte($now->copy()->addDays(3)->endOfDay())) {
            return 'is-soon';
        }

        return '';
    }

    protected static function callsQuery(): Builder
    {
        $query = Client::query()
            ->withoutTrashed()
            ->whereHas('owner', fn (Builder $q) => $q->where('role', User::ROLE_CLIENTE));

        $user = auth()->user();
        if ($user?->isDistributor() === true) {
            $query->where('created_by', $user->id);
        }

        return $query;
    }
}
