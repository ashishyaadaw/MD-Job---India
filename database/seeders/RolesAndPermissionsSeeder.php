<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Database\Seeder;

/**
 * Idempotent and safe in production: creates the permission catalogue and the
 * least-privilege role presets. Creates no users and no credentials.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Permissions::ALL as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label]);
        }

        foreach (Permissions::ROLES as $name => $preset) {
            $role = Role::firstOrCreate(['name' => $name], ['label' => $preset['label'], 'description' => $preset['description']]);
            // Only seed permissions for newly created roles so admin edits are preserved.
            if ($role->wasRecentlyCreated && $preset['permissions']) {
                $role->permissions()->sync(Permission::whereIn('name', $preset['permissions'])->pluck('id'));
            }
        }
    }
}
