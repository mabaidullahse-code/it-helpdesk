<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\PermissionRegistry;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => static::getResource()::canDelete($this->getRecord())),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        // Synchronize plain_password with password (guaranteeing raw plaintext, never a hash)
        $newRawPassword = null;
        if (! empty($data['password']) && ! preg_match('/^\$2[abxy]\$|^(\$argon2)/', (string) $data['password'])) {
            $newRawPassword = (string) $data['password'];
        } elseif (
            ! empty($data['plain_password'])
            && $data['plain_password'] !== $this->getRecord()->plain_password
            && ! preg_match('/^\$2[abxy]\$|^(\$argon2)/', (string) $data['plain_password'])
        ) {
            $newRawPassword = (string) $data['plain_password'];
        }

        if ($newRawPassword !== null) {
            $data['plain_password'] = $newRawPassword;
            $data['password'] = $newRawPassword;
        } else {
            unset($data['password']);
            if (empty($data['plain_password']) || preg_match('/^\$2[abxy]\$|^(\$argon2)/', (string) ($data['plain_password'] ?? ''))) {
                unset($data['plain_password']);
            }
        }

        if ($user && ! $user->isSuperAdmin()) {
            $data['department_id'] = $user->department_id;

            // HOD can never change their own role or any HOD's role
            if ($this->getRecord()->id === $user->id || in_array($this->getRecord()->role, ['department_hod', 'Department HOD'], true)) {
                $data['role'] = $this->getRecord()->role;
            }

            // Prevent escalating to super_admin or department_hod for regular staff
            if (in_array($data['role'] ?? '', ['super_admin', 'Super Administrator', 'department_hod', 'Department HOD'], true) && ! in_array($this->getRecord()->role, ['department_hod', 'Department HOD'], true)) {
                $data['role'] = $this->getRecord()->role;
            }

            // Non-superadmin cannot change account active status
            $data['is_active'] = $this->getRecord()->is_active;
        }

        // Users cannot deactivate their own accounts
        if ($user && $this->getRecord()->id === $user->id) {
            $data['is_active'] = true;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $roleName = $this->record->role;
        if (! empty($roleName)) {
            $canonical = PermissionRegistry::normalizeRoleName($roleName);
            $role = Role::where('name', $canonical)->orWhere('name', $roleName)->first();
            if ($role) {
                $this->record->syncRoles([$role]);
            }
        }
    }
}
