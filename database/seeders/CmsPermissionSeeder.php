<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Registers the CMS permissions and grants them to the roles listed in config/cms.php. Idempotent. */
class CmsPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $ids = collect(config('cms.permissions'))->map(fn (array $p) => Permission::updateOrCreate(
            ['slug' => $p['slug']],
            ['name' => $p['name'], 'group' => $p['group']],
        )->id);

        Role::query()
            ->whereIn('slug', config('cms.admin_role_slugs'))
            ->get()
            ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching($ids->all()));
    }
}
