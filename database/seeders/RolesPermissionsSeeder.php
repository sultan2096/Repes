<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissionIds = [];

        foreach (config('access.permissions') as $permission) {
            $model = Permission::updateOrCreate(['code' => $permission['code']], $permission);
            $permissionIds[$model->code] = $model->id;
        }

        foreach (config('access.roles') as $code => $definition) {
            $role = Role::updateOrCreate(['code' => $code], ['label' => $definition['label']]);
            $codes = $definition['permissions'] === '*'
                ? array_keys($permissionIds)
                : $definition['permissions'];

            $role->permissions()->sync(array_values(array_intersect_key($permissionIds, array_flip($codes))));
        }
    }
}
