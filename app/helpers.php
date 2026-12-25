<?php

use Illuminate\Support\Carbon;

/*
 * Display helpers. Timestamps are stored in UTC and shown in the display time
 * zone (Asia/Kolkata by default) using the active locale (en-IN / hi-IN).
 */

if (! function_exists('intl_locale')) {
    function intl_locale(): string
    {
        return app()->getLocale() === 'hi' ? 'hi-IN' : 'en-IN';
    }
}

if (! function_exists('fmt_date')) {
    /** "12 Aug 2026" / "12 अग॰ 2026" */
    function fmt_date(DateTimeInterface|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '—';
        }
        $carbon = $date instanceof DateTimeInterface ? Carbon::instance($date) : Carbon::parse($date);
        // Pure dates (no time component) are calendar dates: do not shift them across zones.
        $tz = $carbon->format('H:i:s') === '00:00:00' ? 'UTC' : config('app.display_timezone');
        $formatter = new IntlDateFormatter(intl_locale(), IntlDateFormatter::NONE, IntlDateFormatter::NONE, $tz, null, 'd MMM y');

        return (string) $formatter->format($carbon);
    }
}

if (! function_exists('fmt_datetime')) {
    function fmt_datetime(?DateTimeInterface $date): string
    {
        if (! $date) {
            return '—';
        }
        $formatter = new IntlDateFormatter(intl_locale(), IntlDateFormatter::MEDIUM, IntlDateFormatter::SHORT, config('app.display_timezone'));

        return (string) $formatter->format($date);
    }
}

if (! function_exists('fmt_num')) {
    /** Indian digit grouping: 17,727 / 1,28,400 */
    function fmt_num(int|float|null $n): string
    {
        if ($n === null) {
            return '—';
        }

        return (string) (new NumberFormatter('en-IN', NumberFormatter::DECIMAL))->format($n);
    }
}

if (! function_exists('time_ago')) {
    /** Short "2h ago" / "2 घंटे पहले" stamp, mirroring the prototype. */
    function time_ago(?DateTimeInterface $date): string
    {
        if (! $date) {
            return '';
        }
        $mins = max(0, (int) round((now()->getTimestamp() - $date->getTimestamp()) / 60));
        $hi = app()->getLocale() === 'hi';
        if ($mins < 5) {
            return __('ui.justNow');
        }
        if ($mins < 60) {
            return $hi ? "{$mins} मिनट पहले" : "{$mins}m ago";
        }
        $hours = (int) round($mins / 60);
        if ($hours < 24) {
            return $hours.__('ui.hoursAgo');
        }
        $days = (int) round($hours / 24);
        if ($days < 60) {
            return $days.__('ui.daysAgo');
        }

        return fmt_date($date);
    }
}
