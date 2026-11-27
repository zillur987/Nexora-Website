<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CmsDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CmsPermissionSeeder::class,
            SiteSettingSeeder::class,
            ServiceSeeder::class,
        ]);
    }
}
