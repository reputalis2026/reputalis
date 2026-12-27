<x-filament-panels::page
    @class([
        'fi-resource-empleados-page',
        'fi-resource-' . str_replace('/', '-', $this->getResource()::getSlug()),
        'fi-resource-record-' . $record->getKey(),
    ])
>
    @php
        $employees = $this->getEmployees();
        $employeesCount = $this->getEmployeesCount();
        $canEdit = $this->canEditEmpleados();
        $tabs = [
            'active' => __('employees.tabs.active').' ('.$this->getActiveEmployeesCount().')',
            'inactive' => __('employees.tabs.inactive').' ('.$this->getInactiveEmployeesCount().')',
        ];
    @endphp

    @if (!$canEdit)
        <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
            {{ __('employees.intro_read_only') }}
        </p>
    @endif

    @if ($employeesCount === 0)
        <x-filament::section>
            <div class="fi-ta-empty-state px-6 py-12 mx-auto grid max-w-lg justify-items-center text-center">
                <div class="fi-ta-empty-state-icon-ctn mb-4 rounded-full bg-gray-100 dark:bg-gray-500/20 p-3">
                    <x-filament::icon icon="heroicon-o-user-group" class="h-6 w-6 text-gray-500 dark:text-gray-400" />
                </div>
                <h3 class="fi-ta-empty-state-heading text-base font-semibold leading-6 text-gray-950 dark:text-white">
                    {{ __('employees.empty.heading') }}
                </h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    @if ($canEdit)
                        {{ __('employees.empty.editable') }}
                    @else
                        {{ __('employees.empty.read_only') }}
                    @endif
                </p>
            </div>
        </x-filament::section>
    @else
        <div class="space-y-4">
            <div class="flex flex-wrap gap-2">
                @foreach ($tabs as $key => $label)
                    <x-filament::button
                        type="button"
                        size="sm"
                        :color="$employeeStatusTab === $key ? 'primary' : 'gray'"
                        :outlined="$employeeStatusTab !== $key"
                        wire:click="switchEmployeeStatusTab('{{ $key }}')"
                    >
                        {{ $label }}
                    </x-filament::button>
                @endforeach
            </div>

            @if ($employees->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('employees.empty.read_only') }}</p>
            @else
                <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-xs font-medium uppercase tracking-wide text-gray-500 dark:bg-white/5 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">{{ __('common.fields.name') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('common.fields.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                            @foreach ($employees as $employee)
                                @php
                                    $surveyUrl = $employee->surveyUrl();
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white">
                                        {{ $employee->name }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @if ($canEdit)
                                                <x-filament::button
                                                    tag="a"
                                                    :href="\App\Filament\Resources\EmployeeResource::getUrl('edit', ['record' => $employee]).'?client_id='.$record->id"
                                                    size="sm"
                                                    color="gray"
                                                    icon="heroicon-o-pencil-square"
                                                    outlined
                                                >
                                                    {{ __('common.actions.edit') }}
                                                </x-filament::button>
                                                @if ($employee->is_active)
                                                    <x-filament::button
                                                        size="sm"
                                                        color="gray"
                                                        icon="heroicon-o-pause"
                                                        outlined
                                                        wire:click="deactivateEmployee('{{ $employee->id }}')"
                                                    >
                                                        {{ __('employees.actions.deactivate') }}
                                                    </x-filament::button>
                                                @else
                                                    <x-filament::button
                                                        size="sm"
                                                        color="gray"
                                                        icon="heroicon-o-play"
                                                        outlined
                                                        wire:click="activateEmployee('{{ $employee->id }}')"
                                                    >
                                                        {{ __('employees.actions.activate') }}
                                                    </x-filament::button>
                                                @endif
                                                @if (! $employee->is_active)
                                                    <x-filament::button
                                                        size="sm"
                                                        color="danger"
                                                        icon="heroicon-o-trash"
                                                        outlined
                                                        wire:click="deleteEmployee('{{ $employee->id }}')"
                                                        wire:confirm="{{ __('employees.actions.delete_confirm', ['name' => $employee->name]) }}"
                                                    >
                                                        {{ __('common.actions.delete') }}
                                                    </x-filament::button>
                                                @endif
                                            @endif
                                            <x-filament::button
                                                size="sm"
                                                color="gray"
                                                icon="heroicon-o-clipboard-document"
                                                outlined
                                                data-copy-url="{{ $surveyUrl }}"
                                                onclick="window.reputalisCopyEmployeeSurveyUrl(this.dataset.copyUrl)"
                                            >
                                                {{ __('common.actions.copy_link') }}
                                            </x-filament::button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    <div
        id="employee-copy-feedback"
        class="fixed bottom-6 right-6 z-50 hidden rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white shadow-lg"
        role="status"
        aria-live="polite"
    ></div>

    <script>
        window.reputalisCopyEmployeeSurveyUrl = async function (url) {
            const successMessage = @js(__('employees.actions.link_copied'));
            const errorMessage = @js(__('employees.form.copy_failed'));
            const showFeedback = (message) => {
                const el = document.getElementById('employee-copy-feedback');
                if (!el) {
                    return;
                }
                el.textContent = message;
                el.classList.remove('hidden');
                window.clearTimeout(window.reputalisEmployeeCopyFeedbackTimer);
                window.reputalisEmployeeCopyFeedbackTimer = window.setTimeout(() => {
                    el.classList.add('hidden');
                }, 2500);
            };
            const fallbackCopy = () => {
                const textarea = document.createElement('textarea');
                textarea.value = url;
                textarea.setAttribute('readonly', '');
                textarea.style.position = 'fixed';
                textarea.style.left = '-9999px';
                document.body.appendChild(textarea);
                textarea.select();
                const copied = document.execCommand('copy');
                document.body.removeChild(textarea);
                if (!copied) {
                    throw new Error('Copy command failed');
                }
            };

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(url);
                } else {
                    fallbackCopy();
                }
                window.dispatchEvent(new CustomEvent('notificationSent', {
                    detail: { notification: { title: successMessage, status: 'success' } },
                }));
                showFeedback(successMessage);
            } catch (e) {
                try {
                    fallbackCopy();
                    showFeedback(successMessage);
                } catch (fallbackError) {
                    showFeedback(errorMessage);
                }
            }
        };
    </script>

    @if (!$canEdit)
        <div class="mt-6">
            <x-filament::button
                tag="a"
                :href="\App\Filament\Pages\Dashboard::getUrl()"
                color="gray"
                icon="heroicon-o-arrow-left"
                outlined
            >
                {{ __('common.actions.back_to_dashboard') }}
            </x-filament::button>
        </div>
    @endif
</x-filament-panels::page>
