<?php

namespace App\Services;

use App\Models\CvDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Private CV storage on the non-public "local" disk under a random key.
 * The extension comes from the detected MIME type, never the client name.
 */
class CvStorage
{
    public const MIMES = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];

    public function store(User $user, UploadedFile $file): CvDocument
    {
        $mime = $file->getMimeType();
        $ext = self::MIMES[$mime] ?? null;
        abort_if($ext === null, 422);

        $key = 'cvs/'.$user->id.'/'.Str::random(40).'.'.$ext;
        Storage::disk('local')->putFileAs(dirname($key), $file, basename($key));

        return DB::transaction(function () use ($user, $file, $key, $mime) {
            $old = $user->cv()->first();
            $old?->delete();
            if ($old) {
                Storage::disk('local')->delete($old->storage_key);
            }

            $name = preg_replace('/[^\p{L}\p{N}._ -]/u', '_', $file->getClientOriginalName()) ?: 'cv';

            return CvDocument::create([
                'user_id' => $user->id,
                'storage_key' => $key,
                'original_name' => Str::limit($name, 180, ''),
                'mime' => $mime,
                'size_bytes' => $file->getSize(),
            ]);
        });
    }

    public function delete(User $user): void
    {
        $cv = $user->cv()->first();
        if (! $cv) {
            return;
        }
        Storage::disk('local')->delete($cv->storage_key);
        $cv->delete();
    }
}
