<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'customers.view', 'customers.manage',
            'projects.view', 'projects.manage',
            'billing.view', 'billing.manage',
            'payments.view', 'payments.review', 'payments.refund',
            'agent.view', 'agent.manage',
            'tools.view', 'tools.manage',
            'media.view', 'media.manage',
            'monitoring.view',
            'security.view', 'security.manage',
            'settings.view', 'settings.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $roles = [
            'super_admin' => $permissions,
            'ops' => ['customers.view', 'projects.view', 'projects.manage', 'agent.view', 'agent.manage', 'tools.view', 'tools.manage', 'media.view', 'monitoring.view'],
            'finance' => ['customers.view', 'billing.view', 'billing.manage', 'payments.view', 'payments.review', 'payments.refund'],
            'support' => ['customers.view', 'projects.view', 'agent.view', 'tools.view', 'payments.view'],
            'ai_ops' => ['agent.view', 'agent.manage', 'tools.view', 'tools.manage', 'monitoring.view'],
            'security' => ['security.view', 'security.manage', 'monitoring.view', 'customers.view'],
            'content_moderator' => ['media.view', 'media.manage', 'tools.view'],
            'read_only' => ['customers.view', 'projects.view', 'billing.view', 'payments.view', 'agent.view', 'tools.view', 'monitoring.view', 'security.view'],
            'customer' => [],
        ];

        foreach ($roles as $name => $rolePermissions) {
            $role = Role::findOrCreate($name, 'web');
            $role->syncPermissions($rolePermissions);
        }
    }
}
