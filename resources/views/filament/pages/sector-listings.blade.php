<x-filament-panels::page>
    <form wire:submit="save" class="flex flex-col gap-y-4">
        {{ $this->form }}

        <div>
            <x-filament::button type="submit">
                {{ __('panel.sector_listings.submit') }}
            </x-filament::button>
        </div>
    </form>

    <div class="mt-8">
        {{ $this->table }}
    </div>
</x-filament-panels::page>
