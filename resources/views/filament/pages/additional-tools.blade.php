<x-filament-panels::page>
    <style>
        .additional-tools-grid {
            display: grid;
            gap: 1rem;
            grid-template-columns: repeat(1, minmax(0, 1fr));
        }

        @media (min-width: 640px) {
            .additional-tools-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .additional-tools-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        .additional-tools-card {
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

        .additional-tools-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, .08);
        }

        .additional-tools-card-icon {
            display: flex;
            width: 2.75rem;
            height: 2.75rem;
            flex: 0 0 2.75rem;
            align-items: center;
            justify-content: center;
            border-radius: .7rem;
        }

        .additional-tools-card-body {
            min-width: 0;
            flex: 1 1 auto;
        }

        .additional-tools-card-title {
            display: flex;
            align-items: center;
            gap: .45rem;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .additional-tools-card-desc {
            margin-top: .3rem;
            font-size: .875rem;
            line-height: 1.4;
            opacity: .85;
        }

        .additional-tools-card--sectors {
            background: #dbeafe;
            border-color: #93c5fd;
            color: #1e3a8a;
        }

        .additional-tools-card--sectors .additional-tools-card-icon {
            background: #1d4ed8;
            color: #eff6ff;
            box-shadow: 0 0 0 3px rgba(29, 78, 216, .16);
        }

        .additional-tools-card--sectors:hover {
            border-color: #60a5fa;
        }

        .additional-tools-card--listings {
            background: #f3f4f6;
            border-color: #d1d5db;
            color: #1f2937;
        }

        .additional-tools-card--listings .additional-tools-card-icon {
            background: #4b5563;
            color: #f9fafb;
            box-shadow: 0 0 0 3px rgba(75, 85, 99, .16);
        }

        .additional-tools-card--listings:hover {
            border-color: #9ca3af;
        }

        .additional-tools-card--images {
            background: #e2e8f0;
            border-color: #94a3b8;
            color: #1e293b;
        }

        .additional-tools-card--images .additional-tools-card-icon {
            background: #334155;
            color: #f8fafc;
            box-shadow: 0 0 0 3px rgba(51, 65, 85, .16);
        }

        .additional-tools-card--images:hover {
            border-color: #64748b;
        }

        .dark .additional-tools-card--sectors {
            background: rgba(29, 78, 216, .32);
            border-color: rgba(147, 197, 253, .35);
            color: #dbeafe;
        }

        .dark .additional-tools-card--listings {
            background: rgba(75, 85, 99, .4);
            border-color: rgba(209, 213, 219, .3);
            color: #f3f4f6;
        }

        .dark .additional-tools-card--images {
            background: rgba(51, 65, 85, .45);
            border-color: rgba(148, 163, 184, .35);
            color: #e2e8f0;
        }
    </style>

    <div class="additional-tools-grid">
        @if ($this->canManageSectors())
            <a
                href="{{ \App\Filament\Resources\SectorResource::getUrl('index') }}"
                class="additional-tools-card additional-tools-card--sectors"
            >
                <div class="additional-tools-card-icon" aria-hidden="true">
                    <x-filament::icon icon="heroicon-o-adjustments-horizontal" class="h-6 w-6" />
                </div>
                <div class="additional-tools-card-body">
                    <h3 class="additional-tools-card-title">
                        {{ __('panel.additional_tools.cards.sectors.title') }}
                    </h3>
                    <p class="additional-tools-card-desc">
                        {{ __('panel.additional_tools.cards.sectors.description') }}
                    </p>
                </div>
            </a>
        @endif

        @if ($this->canUploadListings())
            <a
                href="{{ \App\Filament\Pages\SectorListings::getUrl() }}"
                class="additional-tools-card additional-tools-card--listings"
            >
                <div class="additional-tools-card-icon" aria-hidden="true">
                    <x-filament::icon icon="heroicon-o-table-cells" class="h-6 w-6" />
                </div>
                <div class="additional-tools-card-body">
                    <h3 class="additional-tools-card-title">
                        {{ __('panel.additional_tools.cards.listings.title') }}
                    </h3>
                    <p class="additional-tools-card-desc">
                        {{ __('panel.additional_tools.cards.listings.description') }}
                    </p>
                </div>
            </a>
        @endif

        <a
            href="{{ \App\Filament\Pages\ClientImagesGallery::getUrl() }}"
            class="additional-tools-card additional-tools-card--images"
        >
            <div class="additional-tools-card-icon" aria-hidden="true">
                <x-filament::icon icon="heroicon-o-photo" class="h-6 w-6" />
            </div>
            <div class="additional-tools-card-body">
                <h3 class="additional-tools-card-title">
                    {{ __('panel.additional_tools.cards.client_images.title') }}
                </h3>
                <p class="additional-tools-card-desc">
                    {{ __('panel.additional_tools.cards.client_images.description') }}
                </p>
            </div>
        </a>
    </div>
</x-filament-panels::page>
