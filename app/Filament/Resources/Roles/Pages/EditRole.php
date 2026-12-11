<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Policies\RolePolicy;
use App\Services\PermissionRegistry;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\PermissionRegistrar;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected ?array $pendingPermissions = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => ! in_array($this->record->name, RolePolicy::PROTECTED_ROLES, true)),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingPermissions = $this->collectPermissionsFromFormData($data);

        return [
            'name' => $data['name'],
            'guard_name' => $data['guard_name'] ?? 'web',
        ];
    }

    protected function afterSave(): void
    {
        $permissions = $this->pendingPermissions !== null
            ? $this->pendingPermissions
            : $this->collectPermissionsFromFormData($this->form->getRawState());

        $this->record->syncPermissions($permissions);

        // Clear Spatie permission cache so all workers pick up updates immediately
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        cache()->forget('spatie.permission.cache');
    }

    /**
     * Extract selected permissions from form components.
     *
     * @param  array<string, mixed>  $data
     * @return array<string>
     */
    private function collectPermissionsFromFormData(array $data): array
    {
        $permissions = [];
        $modules = PermissionRegistry::getModules();

        foreach ($modules as $moduleName => $moduleData) {
            $fieldKey = 'permissions_'.md5($moduleName);
            if (! empty($data[$fieldKey]) && is_array($data[$fieldKey])) {
                $permissions = array_merge($permissions, $data[$fieldKey]);
            }
        }

        return array_values(array_unique($permissions));
    }
}
