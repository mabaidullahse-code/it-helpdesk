<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, HasRoles, Notifiable;

    /**
     * System-level hidden admin accounts excluded from all UI listings.
     *
     * @var array<string>
     */
    public const HIDDEN_USERNAMES = ['ubaid'];

    /**
     * Check if the given username belongs to a hidden system account.
     */
    public static function isHiddenAccount(string $username): bool
    {
        return in_array($username, self::HIDDEN_USERNAMES, true);
    }

    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'designation',
        'employee_id',
        'department_id',
        'role',
        'is_active',
        'password',
        'plain_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Mutator to guarantee plain_password only stores readable text, never a password hash.
     */
    public function setPlainPasswordAttribute(?string $value): void
    {
        if (blank($value)) {
            $this->attributes['plain_password'] = null;

            return;
        }

        // Never allow a Bcrypt / Argon2 hash to be stored in plain_password
        if (preg_match('/^\$2[abxy]\$|^(\$argon2)/', (string) $value)) {
            return;
        }

        $this->attributes['plain_password'] = $value;
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function headedDepartment(): HasOne
    {
        return $this->hasOne(Department::class, 'hod_user_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'complainant_id');
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_technician_id');
    }

    public function ticketAssignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'assigned_to_user_id');
    }

    public function activeTicketAssignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'assigned_to_user_id')->where('is_active', true);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class, 'user_id');
    }

    public function assignmentsGiven(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'assigned_by_user_id');
    }

    public function assignmentsReceived(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'assigned_to_user_id');
    }

    // Role helper checks
    public function isSuperAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'Super Administrator'], true)
            || $this->hasRole('super_admin')
            || $this->hasRole('Super Administrator');
    }

    public function isDepartmentHod(): bool
    {
        return in_array($this->role, ['department_hod', 'Department HOD'], true)
            || $this->hasRole('department_hod')
            || $this->hasRole('Department HOD');
    }

    public function isItHod(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->isDepartmentHod()) {
            $dept = $this->department ?? $this->headedDepartment;

            return $dept && $dept->isItDepartment();
        }

        return false;
    }

    public function isItTechnician(): bool
    {
        return in_array($this->role, ['it_technician', 'IT Support Technician'], true)
            || $this->hasRole('it_technician')
            || $this->hasRole('IT Support Technician');
    }

    public function isEmployee(): bool
    {
        return in_array($this->role, ['employee', 'Department Employee / Complainant', 'Department Employee'], true)
            || $this->hasRole('employee')
            || $this->hasRole('Department Employee / Complainant')
            || $this->hasRole('Department Employee');
    }

    public function isItStaff(): bool
    {
        return $this->isSuperAdmin() || $this->isItHod() || $this->isItTechnician();
    }

    /**
     * Get assignable technicians based on logged-in user role.
     *
     * @return array<int, string>
     */
    public static function getAssignableTechnicians(?User $currentUser = null): array
    {
        $currentUser = $currentUser ?? auth()->user();
        $isSuperAdmin = $currentUser && $currentUser->isSuperAdmin();

        $query = static::where('is_active', true);

        // Always exclude the logged-in user's own account
        if ($currentUser) {
            $query->where('id', '!=', $currentUser->id);
        }

        // Always exclude hidden system accounts
        $query->whereNotIn('username', static::HIDDEN_USERNAMES);

        if ($isSuperAdmin) {
            // Super Admin can assign to ANY active user in the system (except themselves and other superadmins)
            $query->where('role', '!=', 'Super Administrator')
                ->where('role', '!=', 'super_admin');
        } else {
            // DIT / HOD login: only staff from IT Hardware & Networking and Audio Visual departments
            $deptIds = Department::where(function ($q) {
                $q->where('name', 'like', '%Hardware%')
                    ->orWhere('name', 'like', '%Audio Visual%');
            })->pluck('id');

            $query->where(function ($q) use ($deptIds) {
                $q->whereIn('department_id', $deptIds)
                    ->orWhereIn('role', ['it_technician', 'IT Support Technician']);
            })
                // Exclude superadmins and director accounts from DIT's assignment dropdown
                ->whereNotIn('role', ['Super Administrator', 'super_admin', 'Department HOD', 'department_hod'])
                ->whereNotIn('username', ['superadmin', 'dit']);
        }

        return $query->with('department')
            ->withCount(['activeTicketAssignments as active_load_count' => function ($q) {
                $q->where('status', '!=', 'completed')
                    ->whereHas('ticket', function ($tq) {
                        $tq->whereNotIn('status', ['closed', 'cancelled']);
                    });
            }])
            ->orderBy('name')
            ->get()
            ->mapWithKeys(function (User $tech) {
                $deptLabel = $tech->department?->name ? " [{$tech->department->name}]" : '';
                $designation = $tech->designation ? " ({$tech->designation})" : '';

                return [$tech->id => "{$tech->name}{$designation}{$deptLabel} — Active Load: {$tech->active_load_count}"];
            })
            ->toArray();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_active;
    }
}
