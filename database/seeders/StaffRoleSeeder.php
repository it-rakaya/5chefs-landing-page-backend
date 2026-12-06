<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class StaffRoleSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::findOrCreate(User::PANEL_PERMISSION, 'web');

        foreach (['admin', 'cms_staff', 'order_management_staff', 'kitchen_staff'] as $role) {
            Role::findOrCreate($role, 'web')->givePermissionTo($permission);
        }
    }
}
