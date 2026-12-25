<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Reference data is always seeded. Demo content (clearly labelled samples)
     * is seeded outside production only. No user accounts or credentials are
     * created here: use `php artisan mdjob:create-admin` for the first admin.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            CategorySeeder::class,
            DemoContentSeeder::class,
        ]);
    }
}
