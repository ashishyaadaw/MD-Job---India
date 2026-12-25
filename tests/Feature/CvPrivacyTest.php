<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CvPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('My CV.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
        Storage::fake('local');
    }

    public function test_cv_is_stored_privately_with_a_random_key(): void
    {
        $seeker = $this->seeker();
        $this->actingAs($seeker)->post(route('profile.cv.store'), ['cv' => $this->pdf(), 'consent' => '1'])->assertRedirect();

        $cv = $seeker->cv()->first();
        $this->assertNotNull($cv);
        $this->assertSame('application/pdf', $cv->mime);
        $this->assertStringStartsWith('cvs/'.$seeker->id.'/', $cv->storage_key);
        $this->assertStringNotContainsString('My CV', $cv->storage_key);
        Storage::disk('local')->assertExists($cv->storage_key);
        $this->assertArrayNotHasKey('storage_key', $cv->toArray());
        // Nothing in the audit trail points at the file.
        $this->assertStringNotContainsString($cv->storage_key, AuditLog::all()->toJson());
    }

    public function test_cv_upload_requires_consent_and_real_document_type(): void
    {
        $seeker = $this->seeker();
        $this->actingAs($seeker)->post(route('profile.cv.store'), ['cv' => $this->pdf()])->assertSessionHasErrors('consent');
        // A script renamed to .pdf: the server sniffs the content, not the extension.
        $path = tempnam(sys_get_temp_dir(), 'cv');
        file_put_contents($path, "<?php echo 'x'; ?>
");
        $fake = new UploadedFile($path, 'cv.pdf', null, null, true);
        $this->post(route('profile.cv.store'), ['cv' => $fake, 'consent' => '1'])->assertSessionHasErrors('cv');
        $this->assertNull($seeker->cv()->first());
    }

    public function test_cv_download_rules(): void
    {
        $owner = $this->employer();
        $job = $this->liveJob($owner);
        $seeker = $this->seeker();
        $this->actingAs($seeker)->post(route('profile.cv.store'), ['cv' => $this->pdf(), 'consent' => '1']);

        // Seeker downloads their own CV as an attachment.
        $this->get(route('profile.cv.download'))->assertOk()->assertHeader('Content-Disposition');

        // Applied without sharing: the employer cannot download.
        $this->post(route('jobs.apply.store', $job), ['share_cv' => '0']);
        $application = Application::first();
        $this->actingAs($owner)->get(route('employer.applications.cv', $application))->assertForbidden();

        // Shared: the job owner can; another employer cannot; a guest cannot.
        $application->forceFill(['share_cv' => true])->save();
        $this->actingAs($owner)->get(route('employer.applications.cv', $application))->assertOk();
        $this->actingAs($this->employer())->get(route('employer.applications.cv', $application))->assertNotFound();
        auth()->logout();
        $this->get(route('employer.applications.cv', $application))->assertRedirect(route('login'));

        // Withdrawn: sharing ends.
        $this->actingAs($seeker)->post(route('applications.withdraw', $application));
        $this->actingAs($owner)->get(route('employer.applications.cv', $application))->assertForbidden();
    }

    public function test_cv_is_never_publicly_reachable(): void
    {
        $seeker = $this->seeker();
        $this->actingAs($seeker)->post(route('profile.cv.store'), ['cv' => $this->pdf(), 'consent' => '1']);
        $key = $seeker->cv()->first()->storage_key;
        auth()->logout();
        $this->get('/storage/'.$key)->assertNotFound();
        $this->get(route('profile.cv.download'))->assertRedirect(route('login'));
    }

    public function test_account_deletion_removes_cv_and_personal_data(): void
    {
        $seeker = $this->seeker(['phone' => '+919839012345']);
        $this->actingAs($seeker)->post(route('profile.cv.store'), ['cv' => $this->pdf(), 'consent' => '1']);
        $key = $seeker->cv()->first()->storage_key;

        $this->delete(route('profile.destroy'), ['confirm' => 'DELETE'])->assertRedirect(route('home'));
        $this->assertGuest();
        Storage::disk('local')->assertMissing($key);
        $row = User::withTrashed()->find($seeker->id);
        $this->assertNull($row->email);
        $this->assertNull($row->phone);
        $this->assertTrue($row->trashed());
    }

    public function test_export_contains_own_data_only(): void
    {
        $seeker = $this->seeker();
        $response = $this->actingAs($seeker)->get(route('profile.export'))->assertOk();
        $data = json_decode($response->getContent(), true);
        $this->assertSame($seeker->email, $data['account']['email']);
        $this->assertArrayNotHasKey('password', $data['account']);
    }
}
