<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AdminAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_does_nothing_without_env_credentials(): void
    {
        config(['mdjob.admin.seed_email' => null, 'mdjob.admin.seed_password' => null]);
        $this->seed(AdminAccountSeeder::class);
        $this->assertSame(0, User::count());
    }

    public function test_it_creates_a_super_admin_and_is_idempotent(): void
    {
        config(['mdjob.admin.seed_email' => 'Boss@Example.test', 'mdjob.admin.seed_password' => 'S3cret-pass!']);
        $this->seed(AdminAccountSeeder::class);

        $admin = User::where('email', 'boss@example.test')->firstOrFail();
        $this->assertTrue($admin->isStaff());
        $this->assertTrue($admin->roles()->where('name', Role::SUPER_ADMIN)->exists());
        $this->assertTrue(Hash::check('S3cret-pass!', $admin->password));

        // A password changed later is not reset by re-seeding.
        $admin->forceFill(['password' => 'Changed-Later-123!'])->save();
        $this->seed(AdminAccountSeeder::class);
        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('Changed-Later-123!', $admin->fresh()->password));

        $this->post(route('admin.login.store'), ['email' => 'boss@example.test', 'password' => 'Changed-Later-123!'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_it_refuses_to_promote_a_non_staff_account(): void
    {
        $this->seedReference();
        $seeker = $this->seeker(['email' => 'boss@example.test']);
        config(['mdjob.admin.seed_email' => 'boss@example.test', 'mdjob.admin.seed_password' => 'S3cret-pass!']);

        $this->expectException(\RuntimeException::class);
        try {
            $this->seed(AdminAccountSeeder::class);
        } finally {
            $this->assertFalse($seeker->fresh()->isStaff());
        }
    }
}
