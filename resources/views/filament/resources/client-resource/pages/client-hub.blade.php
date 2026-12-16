<x-filament-panels::page>
    <style>
        .client-hub-grid {
            display: grid;
            gap: 1rem;
            grid-template-columns: repeat(1, minmax(0, 1fr));
        }

        @media (min-width: 640px) {
            .client-hub-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .client-hub-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        .client-hub-card {
            display: flex;
            align-items: flex-start;
            gap: .85rem;
            border-radius: .9rem;
            border: 1px solid transparent;
            padding: 1.1rem 1.15rem;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .04);
            transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
        }

        .client-hub-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, .08);
        }

        .client-hub-card-icon {
            display: flex;
            width: 2.75rem;
            height: 2.75rem;
            flex: 0 0 2.75rem;
            align-items: center;
            justify-content: center;
            border-radius: .7rem;
        }

        .client-hub-card-body {
            min-width: 0;
            flex: 1 1 auto;
        }

        .client-hub-card-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .client-hub-card-desc {
            margin-top: .3rem;
            font-size: .875rem;
            line-height: 1.4;
            opacity: .85;
        }

        .client-hub-card--dashboard {
            background: #dbeafe;
            border-color: #93c5fd;
            color: #1e3a8a;
        }

        .client-hub-card--dashboard .client-hub-card-icon {
            background: #1d4ed8;
            color: #eff6ff;
            box-shadow: 0 0 0 3px rgba(29, 78, 216, .16);
        }

        .client-hub-card--dashboard:hover {
            border-color: #60a5fa;
        }

        .client-hub-card--profile {
            background: #f3f4f6;
            border-color: #d1d5db;
            color: #1f2937;
        }

        .client-hub-card--profile .client-hub-card-icon {
            background: #4b5563;
            color: #f9fafb;
            box-shadow: 0 0 0 3px rgba(75, 85, 99, .16);
        }

        .client-hub-card--profile:hover {
            border-color: #9ca3af;
        }

        .client-hub-card--survey {
            background: #e2e8f0;
            border-color: #94a3b8;
            color: #1e293b;
        }

        .client-hub-card--survey .client-hub-card-icon {
            background: #334155;
            color: #f8fafc;
            box-shadow: 0 0 0 3px rgba(51, 65, 85, .16);
        }

        .client-hub-card--survey:hover {
            border-color: #64748b;
        }

        .client-hub-card--employees {
            background: #eef2f6;
            border-color: #c5ced6;
            color: #243044;
        }

        .client-hub-card--employees .client-hub-card-icon {
            background: #5c6b7a;
            color: #f8fafc;
            box-shadow: 0 0 0 3px rgba(92, 107, 122, .16);
        }

        .client-hub-card--employees:hover {
            border-color: #94a3b8;
        }

        .client-hub-card--calls {
            background: #c9d7ef;
            border-color: #7ea0c9;
            color: #172554;
        }

        .client-hub-card--calls .client-hub-card-icon {
            background: #1e3a8a;
            color: #eff6ff;
            box-shadow: 0 0 0 3px rgba(30, 58, 138, .16);
        }

        .client-hub-card--calls:hover {
            border-color: #5b7cb5;
        }

        .dark .client-hub-card--dashboard {
            background: rgba(29, 78, 216, .32);
            border-color: rgba(147, 197, 253, .35);
            color: #dbeafe;
        }

        .dark .client-hub-card--profile {
            background: rgba(75, 85, 99, .4);
            border-color: rgba(209, 213, 219, .3);
            color: #f3f4f6;
        }

        .dark .client-hub-card--survey {
            background: rgba(51, 65, 85, .45);
            border-color: rgba(148, 163, 184, .35);
            color: #e2e8f0;
        }

        .dark .client-hub-card--employees {
            background: rgba(71, 85, 105, .4);
            border-color: rgba(148, 163, 184, .3);
            color: #e2e8f0;
        }

        .dark .client-hub-card--calls {
            background: rgba(30, 58, 138, .42);
            border-color: rgba(126, 160, 201, .4);
            color: #dbeafe;
        }
    </style>

    <div class="client-hub-grid">
        <a
            href="{{ \App\Filament\Resources\ClientResource::getUrl('dashboard', ['record' => $this->getRecord()]) }}"
            class="client-hub-card client-hub-card--dashboard"
        >
            <div class="client-hub-card-icon" aria-hidden="true">
                <x-filament::icon icon="heroicon-o-chart-bar-square" class="h-6 w-6" />
            </div>
            <div class="client-hub-card-body">
                <h3 class="client-hub-card-title">{{ __('client.hub.cards.dashboard.title') }}</h3>
                <p class="client-hub-card-desc">{{ __('client.hub.cards.dashboard.description') }}</p>
            </div>
        </a>

        <a
            href="{{ \App\Filament\Resources\ClientResource::getUrl('view', ['record' => $this->getRecord()]) }}"
            class="client-hub-card client-hub-card--profile"
        >
            <div class="client-hub-card-icon" aria-hidden="true">
                <x-filament::icon icon="heroicon-o-identification" class="h-6 w-6" />
            </div>
            <div class="client-hub-card-body">
                <h3 class="client-hub-card-title">{{ __('client.hub.cards.profile.title') }}</h3>
                <p class="client-hub-card-desc">{{ __('client.hub.cards.profile.description') }}</p>
            </div>
        </a>

        <a
            href="{{ \App\Filament\Resources\ClientResource::getUrl('puntos-de-mejora', ['record' => $this->getRecord()]) }}"
            class="client-hub-card client-hub-card--survey"
        >
            <div class="client-hub-card-icon" aria-hidden="true">
                <x-filament::icon icon="heroicon-o-clipboard-document-check" class="h-6 w-6" />
            </div>
            <div class="client-hub-card-body">
                <h3 class="client-hub-card-title">{{ __('client.hub.cards.survey.title') }}</h3>
                <p class="client-hub-card-desc">{{ __('client.hub.cards.survey.description') }}</p>
            </div>
        </a>

        <a
            href="{{ \App\Filament\Resources\ClientResource::getUrl('empleados', ['record' => $this->getRecord()]) }}"
            class="client-hub-card client-hub-card--employees"
        >
            <div class="client-hub-card-icon" aria-hidden="true">
                <x-filament::icon icon="heroicon-o-user-group" class="h-6 w-6" />
            </div>
            <div class="client-hub-card-body">
                <h3 class="client-hub-card-title">{{ __('client.hub.cards.employees.title') }}</h3>
                <p class="client-hub-card-desc">{{ __('client.hub.cards.employees.description') }}</p>
            </div>
        </a>

        @if ($this->canSeeCalls())
            <a
                href="{{ \App\Filament\Resources\ClientResource::getUrl('llamadas', ['record' => $this->getRecord()]) }}"
                class="client-hub-card client-hub-card--calls"
            >
                <div class="client-hub-card-icon" aria-hidden="true">
                    <x-filament::icon icon="heroicon-o-phone-arrow-up-right" class="h-6 w-6" />
                </div>
                <div class="client-hub-card-body">
                    <h3 class="client-hub-card-title">{{ __('client.hub.cards.calls.title') }}</h3>
                    <p class="client-hub-card-desc">{{ __('client.hub.cards.calls.description') }}</p>
                </div>
            </a>
        @endif
    </div>
</x-filament-panels::page>
