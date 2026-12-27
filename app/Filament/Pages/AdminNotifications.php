<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ClientResource;
use App\Models\PanelMessage;
use App\Models\PanelMessageRecipient;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AdminNotifications extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-bell';

    public static function getNavigationLabel(): string
    {
        return __('panel.notifications.navigation_label');
    }

    public function getTitle(): string
    {
        return __('panel.notifications.title');
    }

    public function getMaxContentWidth(): \Filament\Support\Enums\MaxWidth|string|null
    {
        return \Filament\Support\Enums\MaxWidth::Full;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('panel.navigation_groups.system');
    }

    protected static string $view = 'filament.pages.admin-notifications';

    public static function shouldRegisterNavigation(): bool
    {
        return \App\Support\ClientPanel::allowsAdminNavigation()
            && (auth()->user()?->isSuperAdmin() ?? false);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isSuperAdmin() === true;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::pendingActivationCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::pendingActivationCount() > 0 ? 'success' : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return static::pendingActivationCount() > 0
            ? __('panel.notifications.badge_pending')
            : null;
    }

    public static function pendingActivationCount(): int
    {
        if (! auth()->id()) {
            return 0;
        }

        return PanelMessageRecipient::query()
            ->where('user_id', auth()->id())
            ->whereHas('panelMessage', function (Builder $query): void {
                $query->where('type', PanelMessage::TYPE_CLIENT_PENDING_ACTIVATION)
                    ->whereHas('client', fn (Builder $client): Builder => $client->where('is_active', false));
            })
            ->count();
    }

    protected function getTableQuery(): Builder
    {
        return PanelMessageRecipient::query()
            ->where('panel_message_recipients.user_id', auth()->id())
            ->whereHas('panelMessage', function (Builder $query): void {
                $query->where('type', PanelMessage::TYPE_CLIENT_PENDING_ACTIVATION)
                    ->whereHas('client', fn (Builder $client): Builder => $client->where('is_active', false));
            })
            ->with(['panelMessage.client', 'panelMessage.sender.ownedClient'])
            ->join('panel_messages', 'panel_message_recipients.panel_message_id', '=', 'panel_messages.id')
            ->orderByDesc('panel_messages.created_at')
            ->select('panel_message_recipients.*');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->getTableQuery())
            ->columns([
                TextColumn::make('panelMessage.created_at')
                    ->label(__('common.fields.date'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('panelMessage.client.namecommercial')
                    ->label(__('common.fields.client'))
                    ->placeholder(__('common.placeholders.empty')),
                TextColumn::make('panelMessage.sender.fullname')
                    ->label(__('client.actions.distributor'))
                    ->formatStateUsing(function ($state, PanelMessageRecipient $record): string {
                        $sender = $record->panelMessage?->sender;
                        if (! $sender || ! $sender->isDistributor()) {
                            return (string) __('client.actions.distributor_none');
                        }

                        return $sender->ownedClient?->namecommercial ?: ($sender->fullname ?: $sender->email);
                    }),
            ])
            ->recordUrl(function (PanelMessageRecipient $record): ?string {
                $clientId = $record->panelMessage?->client_id;

                return $clientId
                    ? ClientResource::getUrl('edit', ['record' => $clientId])
                    : null;
            })
            ->actions([])
            ->recordAction(null)
            ->emptyStateHeading(__('panel.notifications.empty_heading'))
            ->emptyStateDescription(__('panel.notifications.empty_description'))
            ->emptyStateIcon('heroicon-o-bell');
    }
}
