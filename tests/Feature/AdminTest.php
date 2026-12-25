<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\JobListing;
use App\Models\Role;
use App\Models\User;
use App\Models\VerificationRecord;
use App\Services\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_admin_login_accepts_only_active_staff_with_roles(): void
    {
        $seeker = $this->seeker();
        $this->post(route('admin.login.store'), ['email' => $seeker->email, 'password' => 'Password-123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $roleless = User::factory()->create(['account_type' => 'staff']);
        $this->post(route('admin.login.store'), ['email' => $roleless->email, 'password' => 'Password-123'])->assertSessionHasErrors('email');

        $admin = $this->staff();
        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'Password-123'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertTrue(AuditLog::where('action', 'admin.login')->exists());
        $this->assertTrue(AuditLog::where('action', 'admin.login_failed')->exists());
    }

    public function test_forced_password_change_blocks_the_admin_area(): void
    {
        $admin = $this->staff();
        $admin->forceFill(['must_change_password' => true])->save();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('admin.password.edit'));

        $this->put(route('admin.password.update'), [
            'current_password' => 'Password-123', 'password' => 'New-Strong-Pass-9!', 'password_confirmation' => 'New-Strong-Pass-9!',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertFalse($admin->fresh()->must_change_password);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_permissions_are_enforced_per_section(): void
    {
        $support = $this->staff('support-viewer');
        $this->actingAs($support)->get(route('admin.users.index'))->assertOk();
        $this->get(route('admin.applications.index'))->assertOk();
        $this->get(route('admin.jobs.index'))->assertForbidden();
        $this->get(route('admin.verification-records.index'))->assertForbidden();
        $this->get(route('admin.staff.index'))->assertForbidden();
        $this->get(route('admin.settings.edit'))->assertForbidden();
        $this->get(route('admin.audit.index'))->assertForbidden();
        $job = JobListing::factory()->pending()->create();
        $this->post(route('admin.jobs.approve', $job))->assertForbidden();
        $this->assertSame('pending', $job->fresh()->status);
    }

    public function test_moderator_approves_and_rejects_listings(): void
    {
        $mod = $this->staff('listings-moderator');
        $job = JobListing::factory()->pending()->create();
        $this->actingAs($mod)->get(route('admin.jobs.show', $job))->assertOk();
        $this->post(route('admin.jobs.approve', $job))->assertRedirect();
        $this->assertTrue($job->fresh()->isLive());

        $other = JobListing::factory()->pending()->create();
        $this->post(route('admin.jobs.reject', $other), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post(route('admin.jobs.reject', $other), ['reason' => 'Asks candidates for a fee'])->assertRedirect();
        $this->assertSame('rejected', $other->fresh()->status);
        $this->assertTrue(AuditLog::where('action', 'job.rejected')->where('subject_id', $other->id)->exists());
    }

    public function test_verification_manager_maintains_verifier_records(): void
    {
        $mgr = $this->staff('verification-manager');
        $this->actingAs($mgr)->post(route('admin.verification-records.store'), [
            'reference' => 'RA-IN/1234/UP/IT/2024', 'kind' => 'agency', 'subject_name' => ['en' => 'Acme Agency'],
            'status' => 'verified', 'evidence_reference' => 'secret-evidence-ref', 'is_published' => '1',
        ])->assertRedirect(route('admin.verification-records.index'));

        $record = VerificationRecord::firstOrFail();
        $this->assertSame('RA-IN/1234/UP/IT/2024', $record->reference_normalized);
        $this->assertSame($mgr->id, $record->created_by);
        // Evidence references never reach the audit log.
        $this->assertStringNotContainsString('secret-evidence-ref', AuditLog::all()->toJson());

        // Duplicate normalised references are refused.
        $this->post(route('admin.verification-records.store'), [
            'reference' => 'ra-in/1234/up/it/2024 ', 'kind' => 'agency', 'subject_name' => ['en' => 'Dup'], 'status' => 'verified',
        ])->assertSessionHasErrors('reference');
    }

    public function test_employer_verification_only_by_staff_decision(): void
    {
        Storage::fake('local');
        $employer = $this->employer();
        $this->actingAs($employer)->post(route('employer.verification.store'), [
            'licence_number' => 'RA-1', 'document' => UploadedFile::fake()->createWithContent('l.pdf', "%PDF-1.4\n%%EOF"),
        ]);
        $submission = $employer->employerProfile->submissions()->firstOrFail();

        $mgr = $this->staff('verification-manager');
        $this->actingAs($mgr)->get(route('admin.employers.document', $submission))->assertOk();
        $this->post(route('admin.employers.decide', $submission), ['decision' => 'approve', 'verified_licence_number' => 'RA-1'])->assertRedirect();
        $this->assertTrue($employer->fresh()->isVerifiedEmployer());

        // Listings moderators cannot verify employers.
        $this->actingAs($this->staff('listings-moderator'))->get(route('admin.employers.index'))->assertForbidden();
    }

    public function test_suspending_a_user_requires_permission_and_reason(): void
    {
        $seeker = $this->seeker();
        $this->actingAs($this->staff('support-viewer'))->post(route('admin.users.suspend', $seeker), ['reason' => 'spam'])->assertForbidden();

        $admin = $this->staff();
        $this->actingAs($admin)->post(route('admin.users.suspend', $seeker), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post(route('admin.users.suspend', $seeker), ['reason' => 'Fraud reports'])->assertRedirect();
        $this->assertSame('suspended', $seeker->fresh()->status);
        $this->post(route('admin.users.suspend', $admin), ['reason' => 'x']);
        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_staff_management_is_super_admin_only_and_keeps_a_super_admin(): void
    {
        $admin = $this->staff();
        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'Mod One', 'email' => 'mod@example.com', 'roles' => [Role::where('name', 'listings-moderator')->value('id')],
        ])->assertRedirect()->assertSessionHas('temporary_password');
        $mod = User::where('email', 'mod@example.com')->firstOrFail();
        $this->assertTrue($mod->isStaff());
        $this->assertTrue($mod->must_change_password);
        $this->assertFalse($mod->hasPermission('staff.manage'));

        // The last super-admin cannot demote themselves.
        $this->put(route('admin.staff.update', $admin), [
            'name' => $admin->name, 'status' => 'active', 'roles' => [Role::where('name', 'support-viewer')->value('id')],
        ])->assertStatus(422);

        // Super-admin-only permissions cannot be granted to other roles.
        $role = Role::where('name', 'listings-moderator')->first();
        $this->put(route('admin.roles.update', $role), ['permissions' => ['jobs.moderate', 'staff.manage']])->assertSessionHasErrors('permissions.1');
    }

    public function test_audit_log_is_append_only(): void
    {
        $entry = Audit::log('test.event', null, ['password' => 'x', 'code' => '123456', 'ok' => 'yes']);
        $this->assertSame(['ok' => 'yes'], $entry->summary);
        $this->expectException(LogicException::class);
        $entry->update(['action' => 'tampered']);
    }

    public function test_audit_log_cannot_be_deleted(): void
    {
        $entry = Audit::log('test.event');
        $this->expectException(LogicException::class);
        $entry->delete();
    }

    public function test_create_admin_command_has_no_defaults_and_forces_rotation(): void
    {
        $this->artisan('mdjob:create-admin', ['email' => 'root@example.com', '--name' => 'Root', '--generate' => true, '--no-interaction' => true])
            ->assertSuccessful();
        $user = User::where('email', 'root@example.com')->firstOrFail();
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue($user->must_change_password);

        $this->artisan('mdjob:create-admin', ['email' => 'root@example.com', '--generate' => true, '--no-interaction' => true])->assertFailed();
        $this->artisan('mdjob:create-admin', ['email' => 'not-an-email', '--generate' => true, '--no-interaction' => true])->assertFailed();
    }

    public function test_every_admin_screen_renders_for_super_admin(): void
    {
        $this->actingAs($this->staff());
        JobListing::factory()->pending()->create();
        foreach (['admin.dashboard', 'admin.users.index', 'admin.employers.index', 'admin.jobs.index', 'admin.posts.index', 'admin.reports.index',
            'admin.applications.index', 'admin.verification-records.index', 'admin.verification-records.create', 'admin.agencies.index',
            'admin.agencies.create', 'admin.centres.index', 'admin.centres.create', 'admin.govt-vacancies.index', 'admin.govt-vacancies.create',
            'admin.categories.index', 'admin.categories.create', 'admin.slides.index', 'admin.slides.create', 'admin.staff.index',
            'admin.staff.create', 'admin.roles.index', 'admin.settings.edit', 'admin.audit.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }
}
