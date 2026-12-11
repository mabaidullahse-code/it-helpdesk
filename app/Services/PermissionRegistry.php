<?php

namespace App\Services;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionRegistry
{
    /**
     * Map of legacy/system role keys to display names.
     */
    public const SYSTEM_ROLES = [
        'super_admin' => 'Super Administrator',
        'department_hod' => 'Department HOD',
        'it_technician' => 'IT Support Technician',
        'employee' => 'Department Employee / Complainant',
    ];

    /**
     * Get all modules and their respective granular permissions.
     *
     * @return array<string, array{icon: string, description: string, permissions: array<string, string>}>
     */
    public static function getModules(): array
    {
        return [
            'Tickets & Support Requests' => [
                'icon' => 'heroicon-o-ticket',
                'description' => 'Manage IT support tickets, assignments, workflow transitions, and resolutions.',
                'permissions' => [
                    'view_any_ticket' => 'View Tickets Directory',
                    'view_ticket' => 'View Ticket Details & History',
                    'create_ticket' => 'Lodge / Submit New Ticket',
                    'edit_ticket' => 'Edit Ticket Information',
                    'delete_ticket' => 'Delete Ticket',
                    'assign_ticket' => 'Assign / Reassign Technician',
                    'change_ticket_status' => 'Change Ticket Status (In Progress, Resolved, Closed, Reopened)',
                    'add_ticket_comment' => 'Add Discussion Comments & Internal Notes',
                    'export_tickets' => 'Export Tickets (CSV, Excel, PDF)',
                ],
            ],

            'IT Assets Register' => [
                'icon' => 'heroicon-o-computer-desktop',
                'description' => 'Hardware equipment, network infrastructure, printers, and workstation inventory.',
                'permissions' => [
                    'view_any_asset' => 'View Assets Directory',
                    'view_asset' => 'View Asset Specifications & History',
                    'create_asset' => 'Register New Asset',
                    'edit_asset' => 'Edit Asset Details',
                    'delete_asset' => 'Delete Asset Record',
                    'export_assets' => 'Export Assets List',
                ],
            ],

            'Department Directory' => [
                'icon' => 'heroicon-o-building-office-2',
                'description' => 'University departments, divisions, physical locations, and appointed HODs.',
                'permissions' => [
                    'view_any_department' => 'View Departments List',
                    'view_department' => 'View Department Profile',
                    'create_department' => 'Create New Department',
                    'edit_department' => 'Edit Department Details',
                    'delete_department' => 'Delete Department',
                ],
            ],

            'User & Staff Management' => [
                'icon' => 'heroicon-o-users',
                'description' => 'Manage user accounts, designations, employee credentials, and contact details.',
                'permissions' => [
                    'view_any_user' => 'View Users Directory',
                    'view_user' => 'View User Profile',
                    'create_user' => 'Create New User Account',
                    'edit_user' => 'Edit User Details',
                    'delete_user' => 'Delete User Account',
                ],
            ],

            'Roles & Permissions' => [
                'icon' => 'heroicon-o-shield-check',
                'description' => 'Create dynamic user roles and configure granular access control permissions.',
                'permissions' => [
                    'view_any_role' => 'View Roles & Permissions',
                    'view_role' => 'View Role Details',
                    'create_role' => 'Create New Custom Role',
                    'edit_role' => 'Edit Role & Assign Permissions',
                    'delete_role' => 'Delete Custom Role',
                ],
            ],

            'Complaint Categories & Catalog' => [
                'icon' => 'heroicon-o-folder',
                'description' => 'Categorization catalog, problem types, and default priority classifications.',
                'permissions' => [
                    'view_any_complaint_category' => 'View Categories List',
                    'view_complaint_category' => 'View Category Details',
                    'create_complaint_category' => 'Create New Category',
                    'edit_complaint_category' => 'Edit Category & Subcategories',
                    'delete_complaint_category' => 'Delete Category',
                ],
            ],

            'SLA Policies & Response Times' => [
                'icon' => 'heroicon-o-clock',
                'description' => 'Service level agreements, escalation thresholds, and resolution time targets.',
                'permissions' => [
                    'view_any_sla_policy' => 'View SLA Policies',
                    'view_sla_policy' => 'View SLA Policy Details',
                    'create_sla_policy' => 'Create New SLA Policy',
                    'edit_sla_policy' => 'Edit SLA Targets & Escalation Rules',
                    'delete_sla_policy' => 'Delete SLA Policy',
                ],
            ],

            'Knowledge Base & Self-Service' => [
                'icon' => 'heroicon-o-book-open',
                'description' => 'Self-help troubleshooting guides, standard operating procedures, and articles.',
                'permissions' => [
                    'view_any_knowledge_article' => 'View Knowledge Base Directory',
                    'view_knowledge_article' => 'Read Knowledge Article',
                    'create_knowledge_article' => 'Author New Knowledge Article',
                    'edit_knowledge_article' => 'Edit / Update Article',
                    'delete_knowledge_article' => 'Delete Knowledge Article',
                ],
            ],

            'Audit Logs & System History' => [
                'icon' => 'heroicon-o-clipboard-document-list',
                'description' => 'Security event logs, administrative changes, and user audit trails.',
                'permissions' => [
                    'view_any_audit_log' => 'View System Audit Logs',
                    'export_audit_logs' => 'Export Audit Trail Logs',
                ],
            ],

            'System Settings & Analytics' => [
                'icon' => 'heroicon-o-cog-6-tooth',
                'description' => 'System configuration, outbound email SMTP, ticket prefixes, and reports.',
                'permissions' => [
                    'manage_system_settings' => 'Manage System & Email Settings',
                    'view_reports' => 'View Performance & Department Reports',
                    'export_reports' => 'Export Executive Reports (PDF & Excel)',
                ],
            ],
        ];
    }

    /**
     * Ensure all registered permissions exist in the database.
     */
    public static function syncDatabasePermissions(): void
    {
        $guardName = 'web';
        $existing = Permission::where('guard_name', $guardName)->pluck('name')->flip();

        foreach (static::getModules() as $moduleData) {
            foreach (array_keys($moduleData['permissions']) as $permissionName) {
                if (! isset($existing[$permissionName])) {
                    Permission::firstOrCreate([
                        'name' => $permissionName,
                        'guard_name' => $guardName,
                    ]);
                }
            }
        }
    }

    /**
     * Seed or sync default system roles with their predefined permission sets.
     */
    public static function seedDefaultRolesAndPermissions(): void
    {
        static::syncDatabasePermissions();

        // 1. Super Administrator (all permissions)
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Administrator', 'guard_name' => 'web']);
        $superAdminRole->syncPermissions(Permission::where('guard_name', 'web')->get());

        // Also alias 'super_admin' if referenced by key
        $superAdminSlugRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $superAdminSlugRole->syncPermissions(Permission::where('guard_name', 'web')->get());

        // 2. Department HOD
        $hodRole = Role::firstOrCreate(['name' => 'Department HOD', 'guard_name' => 'web']);
        $hodRole->syncPermissions([
            'view_any_ticket',
            'view_ticket',
            'create_ticket',
            'add_ticket_comment',
            'export_tickets',
            'view_any_asset',
            'view_asset',
            'view_any_department',
            'view_department',
            'view_any_user',
            'view_user',
            'create_user',
            'edit_user',
            'view_any_knowledge_article',
            'view_knowledge_article',
            'view_reports',
        ]);

        $hodSlugRole = Role::firstOrCreate(['name' => 'department_hod', 'guard_name' => 'web']);
        $hodSlugRole->syncPermissions($hodRole->permissions);

        // 3. IT Support Technician
        $techRole = Role::firstOrCreate(['name' => 'IT Support Technician', 'guard_name' => 'web']);
        $techRole->syncPermissions([
            'view_any_ticket',
            'view_ticket',
            'edit_ticket',
            'change_ticket_status',
            'add_ticket_comment',
            'export_tickets',
            'view_any_asset',
            'view_asset',
            'create_asset',
            'edit_asset',
            'view_any_knowledge_article',
            'view_knowledge_article',
            'create_knowledge_article',
            'edit_knowledge_article',
        ]);

        $techSlugRole = Role::firstOrCreate(['name' => 'it_technician', 'guard_name' => 'web']);
        $techSlugRole->syncPermissions($techRole->permissions);

        // 4. Department Employee / Complainant
        $empRole = Role::firstOrCreate(['name' => 'Department Employee / Complainant', 'guard_name' => 'web']);
        $empRole->syncPermissions([
            'create_ticket',
            'view_ticket',
            'add_ticket_comment',
            'view_any_knowledge_article',
            'view_knowledge_article',
        ]);

        $empSlugRole = Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'web']);
        $empSlugRole->syncPermissions($empRole->permissions);
    }

    /**
     * Get associative array of all available roles for Filament select options.
     *
     * @return array<string, string>
     */
    public static function getSelectableRoleOptions(bool $isSuperAdmin = false): array
    {
        static::syncDatabasePermissions();

        // System core display options
        $options = [
            'Super Administrator' => 'Super Administrator',
            'Department HOD' => 'Department HOD',
            'IT Support Technician' => 'IT Support Technician',
            'Department Employee / Complainant' => 'Department Employee / Complainant',
        ];

        // Include any newly created custom roles
        $customRoles = Role::whereNotIn('name', [
            'Super Administrator',
            'super_admin',
            'Department HOD',
            'department_hod',
            'IT Support Technician',
            'it_technician',
            'Department Employee / Complainant',
            'employee',
        ])->pluck('name', 'name')->toArray();

        foreach ($customRoles as $key => $val) {
            $options[$key] = $val;
        }

        if (! $isSuperAdmin) {
            // Non-superadmins cannot assign Super Administrator
            unset($options['Super Administrator']);
        }

        return $options;
    }

    /**
     * Map a role name or key to its primary canonical name for Spatie.
     */
    public static function normalizeRoleName(string $role): string
    {
        return match ($role) {
            'super_admin' => 'Super Administrator',
            'department_hod' => 'Department HOD',
            'it_technician' => 'IT Support Technician',
            'employee' => 'Department Employee / Complainant',
            default => $role,
        };
    }
}
