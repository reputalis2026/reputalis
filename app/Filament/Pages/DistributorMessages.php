<?php

namespace App\Filament\Pages;

use App\Models\PanelMessage;
use App\Models\PanelMessageRecipient;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DistributorMessages extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    public static function getNavigationLabel(): string
    {
        return __('panel.messages.navigation_label');
    }

    public function getTitle(): string
    {
        return __('panel.messages.title');
    }

    public function getMaxContentWidth(): \Filament\Support\Enums\MaxWidth|string|null
    {
        return \Filament\Support\Enums\MaxWidth::Full;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('panel.navigation_groups.communication');
    }

    protected static string $view = 'filament.pages.distributor-messages';

    public static function shouldRegisterNavigation(): bool
    {
        return \App\Support\ClientPanel::allowsAdminNavigation()
            && (auth()->user()?->isDistributor() ?? false);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isDistributor() === true;
    }

    public function mount(): void
    {
        static::markUnreadAsRead();
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::unreadAttention();

        return $count === null ? null : (string) $count;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::unreadAttention() === null ? null : 'success';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return static::unreadAttention() === null ? null : __('panel.messages.badge_unread');
    }

    /**
     * Número de mensajes sin leer. Al abrir la pantalla no hay aviso: ya quedan leídos.
     */
    public static function unreadAttention(): ?int
    {
        static $resolved = false;
        static $count = null;

        if ($resolved) {
            return $count;
        }

        $resolved = true;

        if (auth()->user()?->isDistributor() !== true) {
            return $count;
        }

        if (static::viewingMessages()) {
            static::markUnreadAsRead();

            return $count;
        }

        $unread = PanelMessageRecipient::query()
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->count();

        return $count = $unread > 0 ? $unread : null;
    }

    public static function markUnreadAsRead(): void
    {
        $userId = auth()->id();

        if ($userId === null) {
            return;
        }

        PanelMessageRecipient::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    protected static function viewingMessages(): bool
    {
        return request()->route()?->getName() === 'filament.admin.pages.distributor-messages';
    }

    protected function getTableQuery(): Builder
    {
        return PanelMessageRecipient::query()
            ->where('user_id', auth()->id())
            ->with(['panelMessage.client', 'panelMessage.sender'])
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
                TextColumn::make('panelMessage.type')
                    ->label(__('common.fields.type'))
                    ->formatStateUsing(fn (?string $state): string => $state ? self::typeLabel($state) : __('common.placeholders.empty')),
                TextColumn::make('panelMessage.client.namecommercial')
                    ->label(__('common.fields.client'))
                    ->placeholder(__('common.placeholders.empty')),
            ])
            ->actions([])
            ->recordAction(null)
            ->emptyStateHeading(__('panel.messages.empty_heading'))
            ->emptyStateDescription(__('panel.messages.empty_description'))
            ->emptyStateIcon('heroicon-o-envelope');
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            PanelMessage::TYPE_CLIENT_PENDING_ACTIVATION => __('panel.notifications.types.client_pending_activation'),
            PanelMessage::TYPE_CLIENT_ACTIVATED => __('panel.notifications.types.client_activated'),
            default => $type,
        };
    }
}
