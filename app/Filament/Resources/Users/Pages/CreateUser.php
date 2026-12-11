<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\PermissionRegistry;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        // Synchronize plain_password with password (guaranteeing raw plaintext, never a hash)
        $rawPassword = null;
        if (! empty($data['password']) && ! preg_match('/^\$2[abxy]\$|^(\$argon2)/', (string) $data['password'])) {
            $rawPassword = (string) $data['password'];
        } elseif (! empty($data['plain_password']) && ! preg_match('/^\$2[abxy]\$|^(\$argon2)/', (string) $data['plain_password'])) {
            $rawPassword = (string) $data['plain_password'];
        }

        if ($rawPassword !== null) {
            $data['plain_password'] = $rawPassword;
            $data['password'] = $rawPassword;
        }

        // Enforce departmental isolation on the server side
        if ($user && ! $user->isSuperAdmin()) {
            $data['department_id'] = $user->department_id;
            if ($user->isItHod()) {
                if (! in_array($data['role'] ?? '', ['it_technician', 'employee', 'IT Support Technician', 'Department Employee / Complainant'], true)) {
                    $data['role'] = 'Department Employee / Complainant';
                }
            } else {
                $data['role'] = 'Department Employee / Complainant';
            }
            $data['is_active'] = true;
        }

        return $data;
    }

    protected function afterCreate(): void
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
