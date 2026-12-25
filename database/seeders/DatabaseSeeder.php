<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Reference data is always seeded. Demo content (clearly labelled samples)
     * is seeded outside production only. No credentials live in code: the
     * admin account is created only when ADMIN_SEED_EMAIL / ADMIN_SEED_PASSWORD
     * are set in .env (or use `php artisan mdjob:create-admin`).
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            CategorySeeder::class,
            AdminAccountSeeder::class,
            DemoContentSeeder::class,
        ]);
    }
}
