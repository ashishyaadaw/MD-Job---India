<?php

namespace App\Services;

use App\Models\EmployerProfile;
use App\Models\EmployerVerificationSubmission;
use App\Models\ModerationDecision;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Employers submit evidence; only a staff member with employers.verify can
 * change verification_status. Typing a licence number never verifies anyone.
 */
class EmployerVerificationService
{
    public const DOC_MIMES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    /** @param array<string,mixed> $data */
    public function submit(User $employer, array $data, ?UploadedFile $document): EmployerVerificationSubmission
    {
        $profile = $employer->employerProfile;

        return DB::transaction(function () use ($employer, $profile, $data, $document) {
            $submission = new EmployerVerificationSubmission([
                'licence_number' => $data['licence_number'] ?? null,
                'registration_number' => $data['registration_number'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $submission->employer_profile_id = $profile->id;
            $submission->submitted_by = $employer->id;
            $submission->status = 'pending';

            if ($document) {
                $mime = $document->getMimeType();
                $ext = self::DOC_MIMES[$mime] ?? null;
                abort_if($ext === null, 422);
                $path = 'verification-docs/'.$profile->id.'/'.Str::random(40).'.'.$ext;
                $document->storeAs(dirname($path), basename($path), 'local');
                $submission->forceFill([
                    'document_path' => $path,
                    'document_original_name' => Str::limit(preg_replace('/[^\p{L}\p{N}._ -]/u', '_', $document->getClientOriginalName()) ?: 'document', 180, ''),
                    'document_mime' => $mime,
                    'document_size' => $document->getSize(),
                ]);
            }
            $submission->save();

            if ($profile->verification_status !== 'verified') {
                $profile->forceFill(['verification_status' => 'pending'])->save();
            }
            Audit::log('employer.verification_submitted', $profile, [], $employer->id);

            return $submission;
        });
    }

    public function decide(EmployerVerificationSubmission $submission, User $reviewer, bool $approve, ?string $note, ?string $verifiedLicence = null): void
    {
        DB::transaction(function () use ($submission, $reviewer, $approve, $note, $verifiedLicence) {
            $profile = $submission->employerProfile;
            $submission->forceFill([
                'status' => $approve ? 'approved' : 'rejected',
                'reviewer_id' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ])->save();

            $this->setStatus($profile, $reviewer, $approve ? 'verified' : 'rejected', $note, $verifiedLicence);
        });
    }

    public function setStatus(EmployerProfile $profile, User $reviewer, string $status, ?string $note, ?string $verifiedLicence = null): void
    {
        $from = $profile->verification_status;
        $profile->forceFill([
            'verification_status' => $status,
            'verified_at' => $status === 'verified' ? now() : null,
            'verified_by' => $status === 'verified' ? $reviewer->id : null,
            'verification_note' => $note,
            'verified_licence_number' => $status === 'verified' ? ($verifiedLicence ?: null) : null,
        ])->save();

        ModerationDecision::create([
            'moderator_id' => $reviewer->id,
            'subject_type' => $profile->getMorphClass(),
            'subject_id' => $profile->id,
            'decision' => $status,
            'reason' => $note,
            'created_at' => now(),
        ]);
        Audit::log('employer.verification_'.$status, $profile, ['status' => ['from' => $from, 'to' => $status]], $reviewer->id);
    }
}
