<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes append-only audit events. Summaries must only contain safe fields:
 * callers pass explicit before/after values, and known-sensitive keys are
 * stripped defensively.
 */
class Audit
{
    private const FORBIDDEN_KEYS = [
        'password', 'remember_token', 'code', 'code_hash', 'otp', 'token', 'storage_key',
        'document_path', 'image_path', 'evidence_reference', 'cover_note',
    ];

    /** @param array<string,mixed> $summary */
    public static function log(string $action, ?Model $subject = null, array $summary = [], ?int $actorId = null): AuditLog
    {
        return AuditLog::create([
            'actor_id' => $actorId ?? auth()->id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'summary' => self::scrub($summary) ?: null,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * Before/after diff limited to the given safe attributes.
     *
     * @param  list<string>  $fields
     * @return array<string,array{from:mixed,to:mixed}>
     */
    public static function diff(array $before, array $after, array $fields): array
    {
        $changes = [];
        foreach ($fields as $field) {
            $from = $before[$field] ?? null;
            $to = $after[$field] ?? null;
            if ($from != $to) {
                $changes[$field] = ['from' => self::shorten($from), 'to' => self::shorten($to)];
            }
        }

        return $changes;
    }

    private static function shorten(mixed $value): mixed
    {
        if (is_string($value) && mb_strlen($value) > 200) {
            return mb_substr($value, 0, 200).'…';
        }

        return $value;
    }

    /** @param array<string,mixed> $data */
    private static function scrub(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::FORBIDDEN_KEYS, true)) {
                unset($data[$key]);

                continue;
            }
            if (is_array($value)) {
                $data[$key] = self::scrub($value);
            }
        }

        return $data;
    }
}
