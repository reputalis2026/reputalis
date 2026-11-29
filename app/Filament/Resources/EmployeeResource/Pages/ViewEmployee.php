<?php

namespace App\Filament\Resources\EmployeeResource\Pages;

use App\Filament\Resources\ClientResource;
use App\Filament\Resources\EmployeeResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEmployee extends ViewRecord
{
    protected static string $resource = EmployeeResource::class;

    public function getTitle(): string
    {
        return __('employees.title.view');
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getPanelBackUrl(): string
    {
        $employee = $this->getRecord();
        $client = $employee->client ?? null;

        if ($employee->client_id && $client && ClientResource::canView($client)) {
            return ClientResource::getUrl('empleados', ['record' => $client]);
        }

        return EmployeeResource::getUrl('index');
    }

    public function getMaxContentWidth(): \Filament\Support\Enums\MaxWidth|string|null
    {
        return \Filament\Support\Enums\MaxWidth::Full;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()->label(__('common.actions.edit')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
