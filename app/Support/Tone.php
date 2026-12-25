<?php

namespace App\Support;

/**
 * Gradient tones from the prototype. Only tone *keys* are stored in the database;
 * the Tailwind classes live here (this file is a Tailwind @source) so arbitrary
 * class strings never come from user input.
 */
final class Tone
{
    public const KEYS = ['brand', 'rose', 'indigo', 'amber', 'emerald', 'cyan', 'teal', 'fuchsia', 'saffron', 'slate'];

    private const AVATAR = [
        'brand' => 'from-brand-500 to-brand-700',
        'rose' => 'from-rose-400 to-rose-600',
        'indigo' => 'from-indigo-400 to-indigo-600',
        'amber' => 'from-amber-400 to-amber-600',
        'emerald' => 'from-emerald-400 to-teal-600',
        'cyan' => 'from-sky-400 to-blue-600',
        'teal' => 'from-teal-400 to-cyan-700',
        'fuchsia' => 'from-fuchsia-400 to-purple-600',
        'saffron' => 'from-orange-400 to-red-600',
        'slate' => 'from-slate-500 to-slate-700',
    ];

    private const POSTER = [
        'brand' => 'from-brand-600 via-brand-500 to-orange-300',
        'rose' => 'from-rose-500 via-rose-400 to-orange-300',
        'indigo' => 'from-indigo-500 via-violet-400 to-fuchsia-300',
        'amber' => 'from-amber-400 via-yellow-300 to-emerald-300',
        'emerald' => 'from-emerald-500 via-teal-400 to-cyan-300',
        'cyan' => 'from-sky-500 via-cyan-400 to-emerald-300',
        'teal' => 'from-teal-500 via-cyan-400 to-sky-300',
        'fuchsia' => 'from-fuchsia-500 via-purple-400 to-indigo-300',
        'saffron' => 'from-saffron-600 via-saffron-500 to-amber-300',
        'slate' => 'from-slate-700 via-slate-600 to-slate-400',
    ];

    private const SLIDE = [
        'brand' => 'from-brand-600 via-brand-500 to-emerald-400',
        'saffron' => 'from-saffron-600 via-saffron-500 to-amber-400',
        'slate' => 'from-slate-700 via-slate-600 to-brand-600',
        'indigo' => 'from-indigo-600 via-violet-500 to-fuchsia-400',
        'cyan' => 'from-cyan-600 via-sky-500 to-blue-400',
        'rose' => 'from-rose-600 via-rose-500 to-orange-400',
        'amber' => 'from-amber-600 via-amber-500 to-yellow-400',
        'emerald' => 'from-emerald-600 via-emerald-500 to-teal-400',
        'teal' => 'from-teal-600 via-teal-500 to-cyan-400',
        'fuchsia' => 'from-fuchsia-600 via-purple-500 to-indigo-400',
    ];

    public static function avatar(?string $key): string
    {
        return self::AVATAR[$key] ?? self::AVATAR['brand'];
    }

    public static function poster(?string $key): string
    {
        return self::POSTER[$key] ?? self::POSTER['brand'];
    }

    public static function slide(?string $key): string
    {
        return self::SLIDE[$key] ?? self::SLIDE['brand'];
    }

    public static function pick(int $seed): string
    {
        return self::KEYS[$seed % count(self::KEYS)];
    }

    /** Badge tone (x-badge) for an application status. */
    public static function applicationStatus(string $status): string
    {
        return match ($status) {
            'shortlisted', 'hired' => 'success',
            'viewed' => 'brand',
            'rejected', 'withdrawn', 'closed' => 'neutral',
            default => 'saffron',
        };
    }

    /** Badge tone for a moderation status of a listing or post. */
    public static function moderationStatus(string $status): string
    {
        return match ($status) {
            'approved', 'published', 'verified', 'resolved' => 'success',
            'pending', 'open' => 'saffron',
            'rejected', 'removed', 'suspended' => 'danger',
            default => 'neutral',
        };
    }
}
