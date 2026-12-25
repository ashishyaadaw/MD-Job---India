<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AccountService
{
    public function __construct(private readonly CvStorage $cvs) {}

    /**
     * Self-service deletion: private files are removed immediately, personal
     * fields are anonymised, open applications are withdrawn, and the user's
     * public content is taken down. The anonymised row is kept (soft-deleted)
     * so employers' application history and the audit trail stay consistent.
     */
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $this->cvs->delete($user);
            $user->skills()->delete();
            $user->savedJobs()->detach();
            $user->savedPosts()->detach();
            $user->seekerProfile()?->delete();

            foreach ($user->applications()->whereNotIn('status', ['withdrawn', 'rejected', 'closed', 'hired'])->get() as $application) {
                $application->forceFill(['status' => 'withdrawn', 'status_changed_at' => now(), 'cover_note' => null, 'share_cv' => false])->save();
                $application->history()->create(['from_status' => $application->getOriginal('status'), 'to_status' => 'withdrawn', 'actor_id' => $user->id, 'note' => 'Account deleted', 'created_at' => now()]);
            }
            $user->applications()->update(['cover_note' => null, 'share_cv' => false]);

            // Post media is personal content: remove the files, keep the moderation record.
            $posts = app(PostService::class);
            foreach ($user->posts()->with('media')->get() as $post) {
                foreach ($post->media as $media) {
                    $posts->deleteMediaFiles($media);
                }
                $post->media()->delete();
                if ($post->image_path) {
                    Storage::disk('local')->delete($post->image_path);
                }
            }
            $user->posts()->update(['status' => 'removed', 'image_path' => null]);
            $user->jobListings()->whereIn('status', ['approved', 'pending', 'draft'])->update(['status' => 'closed', 'closed_at' => now()]);

            Audit::log('account.deleted', $user, ['account_type' => $user->account_type], $user->id);

            $user->forceFill([
                'name' => 'Deleted user',
                'email' => null,
                'phone' => null,
                'password' => null,
                'email_verified_at' => null,
                'phone_verified_at' => null,
                'status' => 'deactivated',
                'remember_token' => null,
            ])->save();
            $user->delete();
        });
    }

    /** @return array<string,mixed> */
    public function export(User $user): array
    {
        $user->load(['seekerProfile', 'employerProfile', 'skills', 'cv', 'applications.jobListing', 'savedJobs', 'savedPosts']);

        return [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'account_type' => $user->account_type,
                'locale' => $user->locale,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'seeker_profile' => $user->seekerProfile?->only(['headline', 'city', 'qualification', 'experience_years', 'about']),
            'employer_profile' => $user->employerProfile ? [
                'organization_name' => $user->employerProfile->organization_name->toArray(),
                'contact_person' => $user->employerProfile->contact_person,
                'contact_phone' => $user->employerProfile->contact_phone,
                'contact_email' => $user->employerProfile->contact_email,
                'city' => $user->employerProfile->city,
                'verification_status' => $user->employerProfile->verification_status,
            ] : null,
            'skills' => $user->skills->pluck('name')->all(),
            'cv' => $user->cv ? ['file_name' => $user->cv->original_name, 'uploaded_at' => $user->cv->created_at?->toIso8601String()] : null,
            'applications' => $user->applications->map(fn ($a) => [
                'job_reference' => $a->jobListing?->reference,
                'job_title' => $a->jobListing?->title->toArray(),
                'type' => $a->type,
                'status' => $a->status,
                'submitted_at' => $a->submitted_at?->toIso8601String(),
            ])->all(),
            'saved_jobs' => $user->savedJobs->pluck('reference')->all(),
            'saved_posts' => $user->savedPosts->pluck('id')->all(),
        ];
    }
}
