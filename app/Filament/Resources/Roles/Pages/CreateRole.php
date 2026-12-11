<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Services\PermissionRegistry;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\PermissionRegistrar;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    protected ?array $pendingPermissions = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingPermissions = $this->collectPermissionsFromFormData($data);

        return [
            'name' => $data['name'],
            'guard_name' => $data['guard_name'] ?? 'web',
        ];
    }

    protected function afterCreate(): void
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
