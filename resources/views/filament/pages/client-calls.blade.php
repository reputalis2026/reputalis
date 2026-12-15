<x-filament-panels::page>
    <style>
        .call-date {
            display: inline-block;
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.35;
        }

        .call-date.is-marked {
            padding: 0.3rem 0.65rem;
            border-radius: 0.6rem;
            border: 1px solid transparent;
        }

        .call-date.is-today {
            background: #e7f6ee;
            border-color: #3dae78;
            color: #146c43;
        }

        .call-date.is-soon {
            background: #fff6df;
            border-color: #e2b657;
            color: #8a5a12;
        }

        .call-date.is-overdue {
            background: #fdecec;
            border-color: #e08b8b;
            color: #9a3030;
        }
    </style>

    {{ $this->table }}
</x-filament-panels::page>
