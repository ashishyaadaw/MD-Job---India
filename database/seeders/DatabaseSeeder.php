<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * 1. Roles/permissions and categories: reference data, always seeded.
     * 2. AdminAccountSeeder: a super-admin, only when ADMIN_SEED_PASSWORD and
     *    ADMIN_SEED_EMAIL and/or ADMIN_SEED_PHONE are set in .env (or use
     *    `php artisan mdjob:create-admin`). Signs in at /admin/login with a
     *    password, or with an SMS code when a phone is set.
     * 3. DemoAccountsSeeder: a test seeker and employer for local sign-in
     *    testing, only outside production and only when DEMO_* values are set.
     * 4. DemoContentSeeder: clearly labelled sample content, outside production.
     *
     * No credentials live in code; every seeder is safe to re-run.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            CategorySeeder::class,
            AdminAccountSeeder::class,
            DemoAccountsSeeder::class,
            DemoContentSeeder::class,
        ]);
    }
}
