<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClientResource\Pages;
use App\Models\Client;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\SubNavigationPosition;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\Section as InfolistSection;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?int $navigationSort = -1;

    protected static SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public static function getNavigationLabel(): string
    {
        return __('client.menu.clients');
    }

    public static function getModelLabel(): string
    {
        return __('client.resource.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('client.resource.plural_model_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('owner', fn (Builder $q) => $q->where('role', User::ROLE_CLIENTE));
    }

    public static function resolveRecordRouteBinding(int|string $key): ?\Illuminate\Database\Eloquent\Model
    {
        return parent::resolveRecordRouteBinding($key)
            ?? app(static::getModel())
                ->resolveRouteBindingQuery(static::getEloquentQuery()->withTrashed(), $key, static::getRecordRouteKeyName())
                ->first();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Bloque 1: Identificador (solo Create, oculto - autogenerado en CreateClient)
                Forms\Components\Hidden::make('code')
                    ->default('CLIEN000001')
                    ->dehydrated(true),

                Forms\Components\Section::make(__('client.actions.distributor'))
                    ->icon('heroicon-o-arrows-right-left')
                    ->description(__('client.actions.distributor_help'))
                    ->schema([
                        Forms\Components\Select::make('distributor_user_id')
                            ->label(__('client.actions.distributor'))
                            ->options(fn (): array => static::distributorChoices())
                            ->searchable()
                            ->placeholder(__('client.actions.distributor_none'))
                            ->dehydrated(false)
                            ->afterStateHydrated(function (Forms\Components\Select $component, ?Client $record): void {
                                if ($record?->createdBy?->isDistributor()) {
                                    $component->state((string) $record->created_by);
                                }
                            }),
                    ])
                    ->visible(fn ($livewire) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient
                        && auth()->user()?->isSuperAdmin()),

                // Bloque 2: Datos de Facturación
                Forms\Components\Section::make(__('client.sections.client_data'))
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Forms\Components\DatePicker::make('fecha_inicio_alta')
                            ->label(__('client.form.start_date'))
                            ->default(now()->toDateString())
                            ->disabled()
                            ->dehydrated(true)
                            ->displayFormat('d/m/Y')
                            ->visible(fn ($livewire) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\CreateClient ||
                                $livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient
                            ),
                        Forms\Components\TextInput::make('nif')
                            ->label(__('client.form.nif'))
                            ->unique(ignoreRecord: true)
                            ->maxLength(20)
                            ->placeholder(__('client.placeholders.nif')),
                        Forms\Components\TextInput::make('razon_social')
                            ->label(__('client.form.social_name'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('namecommercial')
                            ->label(__('client.form.commercial_name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('calle')
                            ->label(__('client.form.street'))
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('pais')
                            ->label(__('client.form.country'))
                            ->default('España')
                            ->options([
                                'España' => __('client.countries.spain'),
                                'Portugal' => __('client.countries.portugal'),
                                'Francia' => __('client.countries.france'),
                                'Andorra' => __('client.countries.andorra'),
                                'Otro' => __('client.countries.other'),
                            ])
                            ->searchable()
                            ->native(false),
                        Forms\Components\TextInput::make('codigo_postal')
                            ->label(__('client.form.postal_code'))
                            ->maxLength(20)
                            ->placeholder(__('client.placeholders.postal_code')),
                        Forms\Components\TextInput::make('ciudad')
                            ->label(__('client.form.city'))
                            ->maxLength(100),
                        Forms\Components\Select::make('sector')
                            ->label(__('client.form.sector'))
                            ->options(fn () => \App\Models\Sector::orderBy('sort_order')->orderBy('name')->pluck('name', 'name'))
                            ->default(fn () => \App\Models\Sector::orderBy('sort_order')->orderBy('name')->value('name'))
                            ->searchable()
                            ->native(false),
                        Forms\Components\TextInput::make('telefono_negocio')
                            ->label(__('client.form.business_phone'))
                            ->tel()
                            ->maxLength(30)
                            ->placeholder(__('client.placeholders.business_phone')),
                        Forms\Components\TextInput::make('telefono_cliente')
                            ->label(__('client.form.customer_phone'))
                            ->tel()
                            ->maxLength(30)
                            ->placeholder(__('client.placeholders.customer_phone')),
                        Forms\Components\TextInput::make('admin_email')
                            ->label(__('client.form.admin_email'))
                            ->email()
                            ->maxLength(255)
                            ->afterStateHydrated(function (Forms\Components\TextInput $component, $state, $record) {
                                if ($record?->owner) {
                                    $component->state($record->owner->admin_email);
                                }
                            }),
                    ])
                    ->columns(2),

                Forms\Components\Section::make(__('panel.distributors.support_section'))
                    ->icon('heroicon-o-phone')
                    ->schema([
                        Forms\Components\TextInput::make('support_contact_name')
                            ->label(__('panel.distributors.support_name'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('support_phone')
                            ->label(__('panel.distributors.support_phone'))
                            ->tel()
                            ->maxLength(30),
                        Forms\Components\TextInput::make('support_email')
                            ->label(__('panel.distributors.support_email'))
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('support_whatsapp')
                            ->label(__('panel.distributors.support_whatsapp'))
                            ->tel()
                            ->maxLength(30),
                    ])
                    ->columns(2)
                    ->visible(function ($livewire): bool {
                        $user = auth()->user();
                        if (! $user?->isSuperAdmin()) {
                            return false;
                        }
                        if ($livewire instanceof \App\Filament\Resources\ClientResource\Pages\CreateClient) {
                            return true;
                        }
                        if (! $livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient) {
                            return false;
                        }
                        $creator = $livewire->record?->createdBy;
                        return ! $creator || ! $creator->isDistributor();
                    }),

                Forms\Components\Section::make(__('client.sections.google_maps'))
                    ->icon('heroicon-o-map-pin')
                    ->description(__('client.descriptions.google_maps'))
                    ->schema([
                        Forms\Components\TextInput::make('google_place_id')
                            ->label(__('client.form.google_place_id'))
                            ->maxLength(255)
                            ->placeholder('ChIJxxxxxxxxxxxxxxxx')
                            ->helperText(__('client.form.google_place_id_help'))
                            ->columnSpanFull()
                            ->suffixAction(
                                Forms\Components\Actions\Action::make('googlePlaceIdHelp')
                                    ->icon('heroicon-o-question-mark-circle')
                                    ->tooltip(__('client.form.google_place_id_help_link'))
                                    ->url(\App\Models\ClientImprovementConfig::GOOGLE_PLACE_ID_FINDER_URL)
                                    ->openUrlInNewTab()
                            )
                            ->dehydrateStateUsing(fn (?string $state): ?string => \App\Models\Client::normalizeGooglePlaceId($state))
                            ->rule(function () {
                                return function (string $attribute, $value, \Closure $fail): void {
                                    if ($value === null || $value === '') {
                                        return;
                                    }
                                    if (\App\Models\Client::normalizeGooglePlaceId((string) $value) === null) {
                                        $fail(__('client.form.google_place_id_invalid'));
                                    }
                                };
                            }),
                    ])
                    ->columns(1)
                    ->visible(fn ($livewire) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\CreateClient ||
                        $livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient
                    ),

                Forms\Components\Section::make(__('client.sections.contacts'))
                    ->icon('heroicon-o-users')
                    ->schema([
                        Forms\Components\Repeater::make('contacts')
                            ->relationship()
                            ->hiddenLabel()
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label(__('common.fields.name'))
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('phone')
                                    ->label(__('common.fields.phone'))
                                    ->tel()
                                    ->maxLength(30),
                                Forms\Components\TextInput::make('email')
                                    ->label(__('common.fields.email'))
                                    ->email()
                                    ->maxLength(255),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->addActionLabel(__('client.form.add_contact'))
                            ->reorderable(false),
                    ])
                    ->visible(fn ($livewire) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\CreateClient ||
                        $livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient
                    ),

                // Bloque 4: Acceso Plataforma (al editar solo se puede cambiar la contraseña, no el usuario)
                Forms\Components\Section::make(__('client.sections.access'))
                    ->icon('heroicon-o-key')
                    ->schema([
                        // Al crear: campo para escribir el usuario de acceso.
                        Forms\Components\TextInput::make('access_email')
                            ->label(__('client.form.platform_user'))
                            ->required()
                            ->unique('users', 'email')
                            ->maxLength(255)
                            ->helperText(__('client.form.platform_user_help'))
                            ->placeholder(__('client.placeholders.platform_user'))
                            ->visible(fn ($livewire) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\CreateClient),
                        Forms\Components\TextInput::make('access_password')
                            ->label(__('client.form.password'))
                            ->password()
                            ->required(fn ($livewire, $get) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\CreateClient ||
                                ($livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient && $get('show_password'))
                            )
                            ->minLength(8)
                            ->visible(fn ($livewire, $get) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\CreateClient ||
                                ($livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient && $get('show_password'))
                            )
                            ->helperText(__('client.form.password_help')),
                        Forms\Components\TextInput::make('access_password_confirmation')
                            ->label(__('client.form.confirm_password'))
                            ->password()
                            ->required(fn ($livewire, $get) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\CreateClient ||
                                ($livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient && $get('show_password'))
                            )
                            ->same('access_password')
                            ->visible(fn ($livewire, $get) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\CreateClient ||
                                ($livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient && $get('show_password'))
                            ),
                        Forms\Components\Toggle::make('show_password')
                            ->label(__('client.form.show_password'))
                            ->visible(fn ($livewire) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient)
                            ->dehydrated(false)
                            ->reactive()
                            ->default(false),
                    ])
                    ->visible(fn ($livewire) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\CreateClient ||
                        $livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient
                    ),
                Forms\Components\Section::make(__('client.sections.status_validity'))
                    ->icon('heroicon-o-calendar-days')
                    ->description(__('client.descriptions.status_validity'))
                    ->schema([
                        Forms\Components\Placeholder::make('contracted_summary')
                            ->label(__('client.form.contracted_duration'))
                            ->content(fn (?Client $record): string => $record?->contractedDurationLabel()
                                ?? (string) __('client.form.contracted_duration_missing'))
                            ->visible(fn (?Client $record): bool => $record !== null && $record->is_active !== true),
                        Forms\Components\Toggle::make('is_active')
                            ->label(fn (?Client $record): string => $record?->is_active
                                ? __('client.form.active')
                                : __('client.form.activate'))
                            ->default(false)
                            ->live()
                            ->disabled(fn () => ! auth()->user()?->isSuperAdmin())
                            ->helperText(__('client.form.active_help'))
                            ->afterStateUpdated(function ($state, $set, $get, $livewire): void {
                                if (! $state) {
                                    return;
                                }

                                $record = $livewire->getRecord();
                                $duration = $record?->contracted_duration ?: 12;

                                if ($duration === 'custom') {
                                    $set('activation_duration', 'custom');
                                    if ($record?->contracted_end_date) {
                                        $set('fecha_fin', $record->contracted_end_date->toDateString());
                                    }

                                    return;
                                }

                                $months = (int) $duration;
                                $set('activation_duration', $months);
                                $base = $livewire->expirationBaseDate();
                                $set('fecha_fin', $base->copy()->addMonths($months)->toDateString());
                            }),
                        Forms\Components\Select::make('activation_duration')
                            ->label(__('client.form.activation_duration'))
                            ->options([
                                6 => __('client.form.months.6'),
                                12 => __('client.form.months.12'),
                                18 => __('client.form.months.18'),
                                24 => __('client.form.months.24'),
                                36 => __('client.form.months.36'),
                                'custom' => __('client.form.custom_date'),
                            ])
                            ->default(12)
                            ->live()
                            ->dehydrated(false)
                            ->required(fn ($get) => (bool) $get('is_active'))
                            ->afterStateUpdated(function ($state, $set, $livewire): void {
                                if (! is_numeric($state)) {
                                    return;
                                }

                                $base = $livewire->expirationBaseDate();
                                $set('fecha_fin', $base->copy()->addMonths((int) $state)->toDateString());
                            })
                            ->visible(fn ($get) => (bool) $get('is_active')),
                        Forms\Components\DatePicker::make('fecha_fin')
                            ->label(__('client.form.end_date'))
                            ->displayFormat('d/m/Y')
                            ->required(fn ($get) => (bool) $get('is_active'))
                            ->disabled(fn ($get) => $get('activation_duration') !== 'custom')
                            ->visible(fn ($get) => (bool) $get('is_active')),
                    ])
                    ->visible(fn ($livewire) => $livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient
                        && auth()->user()?->isSuperAdmin()
                    )
                    ->columns(1),
                Forms\Components\Section::make(__('client.sections.contracted_duration'))
                    ->description(__('client.descriptions.contracted_duration'))
                    ->schema([
                        Forms\Components\Select::make('contracted_duration')
                            ->label(__('client.form.contracted_duration'))
                            ->options([
                                '6' => __('client.form.months.6'),
                                '12' => __('client.form.months.12'),
                                '18' => __('client.form.months.18'),
                                '24' => __('client.form.months.24'),
                                '36' => __('client.form.months.36'),
                                'custom' => __('client.form.custom_date'),
                            ])
                            ->default('12')
                            ->live()
                            ->required()
                            ->native(false),
                        Forms\Components\DatePicker::make('contracted_end_date')
                            ->label(__('client.form.end_date'))
                            ->displayFormat('d/m/Y')
                            ->required(fn ($get): bool => $get('contracted_duration') === 'custom')
                            ->visible(fn ($get): bool => $get('contracted_duration') === 'custom'),
                    ])
                    ->visible(function ($livewire): bool {
                        if (auth()->user()?->isDistributor() !== true) {
                            return false;
                        }

                        if ($livewire instanceof \App\Filament\Resources\ClientResource\Pages\CreateClient) {
                            return true;
                        }

                        return $livewire instanceof \App\Filament\Resources\ClientResource\Pages\EditClient
                            && $livewire->getRecord()->is_active !== true;
                    })
                    ->columns(1),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                InfolistSection::make(__('client.actions.distributor'))
                    ->icon('heroicon-o-arrows-right-left')
                    ->schema([
                        TextEntry::make('created_by')
                            ->label(__('client.actions.distributor'))
                            ->formatStateUsing(function ($state, Client $record): string {
                                $user = $record->createdBy;
                                if (! $user || ! $user->isDistributor()) {
                                    return __('client.actions.distributor_none');
                                }

                                return $user->ownedClient?->namecommercial ?: ($user->fullname ?: $user->email);
                            }),
                    ])
                    ->visible(fn () => auth()->user()?->isSuperAdmin()),
                InfolistSection::make(__('client.sections.client_data'))
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        TextEntry::make('code')->label(__('common.fields.code')),
                        TextEntry::make('fecha_inicio_alta')->label(__('client.form.start_date'))->date('d/m/Y')->placeholder(__('common.placeholders.empty')),
                        TextEntry::make('fecha_fin')->label(__('client.form.end_date'))->date('d/m/Y')->placeholder(__('common.placeholders.empty'))->visible(fn () => auth()->user()?->isSuperAdmin() || auth()->user()?->isDistributor()),
                        TextEntry::make('nif')->label(__('client.form.nif'))->placeholder(__('common.placeholders.empty')),
                        TextEntry::make('razon_social')->label(__('client.form.social_name'))->placeholder(__('common.placeholders.empty')),
                        TextEntry::make('namecommercial')->label(__('client.form.commercial_name')),
                        TextEntry::make('calle')->label(__('client.form.street'))->placeholder(__('common.placeholders.empty'))->columnSpanFull(),
                        TextEntry::make('pais')->label(__('client.form.country'))->placeholder(__('common.placeholders.empty')),
                        TextEntry::make('codigo_postal')->label(__('client.form.postal_code'))->placeholder(__('common.placeholders.empty')),
                        TextEntry::make('ciudad')->label(__('client.form.city'))->placeholder(__('common.placeholders.empty')),
                        TextEntry::make('sector')->label(__('client.form.sector'))->placeholder(__('common.placeholders.empty')),
                        TextEntry::make('telefono_negocio')->label(__('client.form.business_phone'))->placeholder(__('common.placeholders.empty')),
                        TextEntry::make('telefono_cliente')->label(__('client.form.customer_phone'))->placeholder(__('common.placeholders.empty')),
                        TextEntry::make('owner.admin_email')->label(__('client.form.admin_email'))->placeholder(__('common.placeholders.empty')),
                        TextEntry::make('google_place_id')
                            ->label(__('client.form.google_place_id'))
                            ->placeholder(__('common.placeholders.empty'))
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                InfolistSection::make(__('client.sections.contacts'))
                    ->icon('heroicon-o-users')
                    ->schema([
                        RepeatableEntry::make('contacts')
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('name')->label(__('common.fields.name'))->placeholder(__('common.placeholders.empty')),
                                TextEntry::make('phone')->label(__('common.fields.phone'))->placeholder(__('common.placeholders.empty')),
                                TextEntry::make('email')->label(__('common.fields.email'))->placeholder(__('common.placeholders.empty')),
                            ])
                            ->columns(3),
                    ]),
                InfolistSection::make(__('client.sections.access'))
                    ->icon('heroicon-o-key')
                    ->schema([
                        TextEntry::make('owner.email')->label(__('client.form.platform_user'))->placeholder(__('common.placeholders.empty')),
                        TextEntry::make('owner.id')->label(__('client.form.password'))->formatStateUsing(fn () => '••••••••')->placeholder(__('common.placeholders.empty')),
                    ])
                    ->columns(2),
                InfolistSection::make(__('client.sections.status'))
                    ->schema([
                        TextEntry::make('is_active')->label(__('client.form.active'))->badge()->formatStateUsing(fn ($state) => $state ? __('common.status.yes') : __('common.status.no'))->color(fn ($state) => $state ? 'success' : 'gray'),
                    ])
                    ->visible(fn () => auth()->user()?->isSuperAdmin()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading(__('client.table.empty_heading'))
            ->emptyStateDescription(__('client.table.empty_description'))
            ->emptyStateIcon('heroicon-o-building-storefront')
            ->columns([
                Tables\Columns\TextColumn::make('namecommercial')
                    ->label(__('client.form.commercial_name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('common.fields.status'))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->sortable(),
                Tables\Columns\TextColumn::make('last_call_at')
                    ->label(__('client.table.last_call'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder(__('client.table.no_calls_yet')),
                Tables\Columns\TextColumn::make('next_call_at')
                    ->label(__('client.table.next_call'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder(__('common.placeholders.empty'))
                    ->badge()
                    ->color(function ($state, Client $record): string {
                        return $record->next_call_at && $record->next_call_at->isPast() ? 'danger' : 'gray';
                    }),
                Tables\Columns\TextColumn::make('createdBy.fullname')
                    ->label(__('common.fields.creator'))
                    ->formatStateUsing(fn ($state, $record) => $record->createdBy?->fullname ?: $record->createdBy?->name ?: $record->createdBy?->email ?: __('common.placeholders.empty'))
                    ->searchable(query: function ($query, $search) {
                        $search = addcslashes($search, '%_');

                        return $query->whereHas('createdBy', fn ($q) => $q->where('fullname', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                    })
                    ->sortable()
                    ->placeholder(__('common.placeholders.empty')),
                Tables\Columns\TextColumn::make('code')
                    ->label(__('common.fields.code'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('common.fields.status'))
                    ->placeholder(__('client.table.all'))
                    ->trueLabel(__('client.table.active'))
                    ->falseLabel(__('client.table.inactive')),
                Tables\Filters\SelectFilter::make('created_by')
                    ->label(__('common.fields.creator'))
                    ->relationship('createdBy', 'fullname')
                    ->searchable()
                    ->preload()
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->fullname ?: $record->email),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label(__('common.actions.view'))
                    ->url(fn (Client $record): string => static::getUrl('hub', ['record' => $record])),
                Tables\Actions\EditAction::make()
                    ->label(__('common.actions.edit')),
                Tables\Actions\Action::make('changeDistributor')
                    ->label(__('client.actions.change_distributor'))
                    ->icon('heroicon-o-arrows-right-left')
                    ->visible(fn () => auth()->user()?->isSuperAdmin() === true)
                    ->form(fn () => static::changeDistributorFormSchema())
                    ->fillForm(fn (Client $record): array => [
                        'distributor_user_id' => $record->createdBy?->isDistributor() ? (string) $record->created_by : null,
                    ])
                    ->action(function (Client $record, array $data): void {
                        static::applyDistributorChange($record, (string) ($data['distributor_user_id'] ?? ''));
                    }),
                Tables\Actions\Action::make('llamadas')
                    ->label(__('client.menu.calls'))
                    ->icon('heroicon-o-phone-arrow-up-right')
                    ->url(fn (Client $record): string => static::getUrl('llamadas', ['record' => $record]))
                    ->visible(function () {
                        $user = auth()->user();

                        return $user?->isSuperAdmin() === true || $user?->isDistributor() === true;
                    })
                    ->openUrlInNewTab(false),
                Tables\Actions\Action::make('puntosDeMejora')
                    ->label(__('client.menu.survey'))
                    ->icon('heroicon-o-light-bulb')
                    ->url(fn (Client $record): string => static::getUrl('puntos-de-mejora', ['record' => $record]))
                    ->visible(fn (Client $record): bool => static::canView($record))
                    ->openUrlInNewTab(false),
                Tables\Actions\Action::make('empleados')
                    ->label(__('client.menu.employees'))
                    ->icon('heroicon-o-user-group')
                    ->url(fn (Client $record): string => static::getUrl('empleados', ['record' => $record]))
                    ->visible(fn (Client $record): bool => static::canView($record))
                    ->openUrlInNewTab(false),
                Tables\Actions\DeleteAction::make()
                    ->label(__('common.actions.delete'))
                    ->modalHeading(__('client.actions.delete_client'))
                    ->modalDescription(__('client.actions.delete_description'))
                    ->visible(fn ($record) => ! $record->trashed() && static::canDelete($record)),
                RestoreAction::make()
                    ->label(__('common.actions.restore'))
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->modalHeading(__('client.actions.restore_heading'))
                    ->modalDescription(__('client.actions.restore_description'))
                    ->visible(fn ($record) => $record->trashed() && static::canRestore($record)),
                Tables\Actions\Action::make('forceDelete')
                    ->label(__('client.actions.delete_database'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('client.actions.force_delete_heading'))
                    ->modalDescription(__('client.actions.force_delete_description'))
                    ->modalSubmitActionLabel(__('common.actions.delete'))
                    ->visible(fn ($record) => $record->trashed() && static::canDelete($record))
                    ->action(function (Client $record): void {
                        $ownerId = $record->owner_id;
                        $clientId = $record->id;
                        \Illuminate\Support\Facades\DB::table('users')->where('id', $ownerId)->delete();
                        \Illuminate\Support\Facades\DB::table('users')->where('client_id', $clientId)->delete();
                        $record->forceDelete();
                    })
                    ->successRedirectUrl(ClientResource::getUrl('index')),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClients::route('/'),
            'create' => Pages\CreateClient::route('/create'),
            'hub' => Pages\ClientHub::route('/{record}/inicio'),
            'dashboard' => Pages\ClientDashboard::route('/{record}'),
            'view' => Pages\ViewClient::route('/{record}/ficha'),
            'edit' => Pages\EditClient::route('/{record}/edit'),
            'puntos-de-mejora' => Pages\PuntosDeMejora::route('/{record}/puntos-de-mejora'),
            'reputacion-externa' => Pages\ReputacionExterna::route('/{record}/reputacion-externa'),
            'empleados' => Pages\Empleados::route('/{record}/empleados'),
            'llamadas' => Pages\Llamadas::route('/{record}/llamadas'),
        ];
    }

    /**
     * Subnavegación del registro de cliente.
     *
     * @return array<\Filament\Navigation\NavigationItem>
     */
    public static function getRecordSubNavigation(\Filament\Resources\Pages\Page $page): array
    {
        return [];
    }

    /**
     * @return array<int, Forms\Components\Component>
     */
    public static function changeDistributorFormSchema(): array
    {
        return [
            Forms\Components\Select::make('distributor_user_id')
                ->label(__('client.actions.distributor'))
                ->options(fn (): array => static::distributorChoices())
                ->searchable()
                ->required()
                ->helperText(__('client.actions.distributor_help')),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function distributorChoices(): array
    {
        return User::query()
            ->where('role', User::ROLE_DISTRIBUIDOR)
            ->whereHas('ownedClient', fn ($query) => $query->where('is_active', true))
            ->with('ownedClient')
            ->orderBy('fullname')
            ->get()
            ->mapWithKeys(function (User $user): array {
                $commercial = trim((string) $user->ownedClient?->namecommercial);
                $person = trim((string) ($user->fullname ?: $user->email));
                $label = $commercial !== '' && $person !== '' && $commercial !== $person
                    ? $commercial.' — '.$person
                    : ($commercial !== '' ? $commercial : $person);

                return [(string) $user->id => $label];
            })
            ->all();
    }

    public static function applyDistributorChange(Client $client, string $distributorUserId): void
    {
        $distributor = User::query()
            ->whereKey($distributorUserId)
            ->where('role', User::ROLE_DISTRIBUIDOR)
            ->whereHas('ownedClient', fn ($query) => $query->where('is_active', true))
            ->with('ownedClient')
            ->first();

        if (! $distributor) {
            Notification::make()
                ->danger()
                ->title(__('client.actions.distributor_invalid'))
                ->send();

            return;
        }

        $client->created_by = $distributor->id;
        $client->save();

        Notification::make()
            ->success()
            ->title(__('client.actions.distributor_changed'))
            ->body($distributor->ownedClient?->namecommercial ?: $distributor->fullname)
            ->send();
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user?->isSuperAdmin() || $user?->isDistributor() || $user?->isClientOwner() || false;
    }

    /**
     * El ítem "Clientes" no se muestra en el menú para el rol cliente.
     */
    public static function shouldRegisterNavigation(): bool
    {
        if (! \App\Support\ClientPanel::allowsAdminNavigation()) {
            return false;
        }

        $user = auth()->user();

        return $user?->isSuperAdmin() || $user?->isDistributor() || false;
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user?->isSuperAdmin() || $user?->isDistributor() || false;
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isDistributor()) {
            return $record->created_by === $user->id;
        }

        if ($user->isClientOwner()) {
            return $record->owner_id === $user->id;
        }

        return false;
    }

    public static function canView(\Illuminate\Database\Eloquent\Model $record): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isDistributor()) {
            return $record->created_by === $user->id;
        }

        if ($user->isClientOwner()) {
            return $record->owner_id === $user->id;
        }

        return false;
    }

    /**
     * Solo el superadmin puede eliminar clientes. El distribuidor no puede eliminar.
     */
    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function canRestore(\Illuminate\Database\Eloquent\Model $record): bool
    {
        // Solo el SuperAdmin puede restaurar clientes eliminados.
        return auth()->user()?->isSuperAdmin() ?? false;
    }
}
