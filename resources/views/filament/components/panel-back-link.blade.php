@php
    $page = \Livewire\Livewire::current();
    $backUrl = (is_object($page) && method_exists($page, 'getPanelBackUrl'))
        ? $page->getPanelBackUrl()
        : null;
@endphp
@if (filled($backUrl))
    <a href="{{ $backUrl }}" class="reputalis-page-back" @if (\Filament\Support\Facades\FilamentView::hasSpaMode($backUrl)) wire:navigate @endif>
        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M12.5 4.5L7 10l5.5 5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span>{{ __('common.actions.back') }}</span>
    </a>
    <style>
        .reputalis-page-back {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            width: fit-content;
            min-height: 2.25rem;
            margin-bottom: -.75rem;
            padding: .35rem .9rem .35rem .7rem;
            border: 1px solid #d5e2e4;
            border-radius: 999px;
            background: #fff;
            color: #12353c;
            font-size: .875rem;
            font-weight: 650;
            line-height: 1;
            text-decoration: none;
        }

        .reputalis-page-back svg {
            width: 16px;
            height: 16px;
            flex: none;
        }

        .reputalis-page-back:hover {
            background: #f3f7f6;
        }
    </style>
@endif
