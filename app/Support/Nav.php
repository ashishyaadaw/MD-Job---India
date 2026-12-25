<?php

namespace App\Support;

/** Navigation definitions shared by the rails, drawer, tabs and services pages. */
final class Nav
{
    /** @return array<string, array{label:string, desc:string, icon:string}> */
    public static function scopes(): array
    {
        return [
            'local' => ['label' => 'scopeLocal', 'desc' => 'scopeLocalDesc', 'icon' => 'pin'],
            'national' => ['label' => 'scopeNational', 'desc' => 'scopeNationalDesc', 'icon' => 'briefcase'],
            'country' => ['label' => 'scopeCountry', 'desc' => 'scopeCountryDesc', 'icon' => 'globe'],
            'centre' => ['label' => 'scopeCenter', 'desc' => 'scopeCenterDesc', 'icon' => 'building'],
        ];
    }

    /** @return array<string, array{label:string, desc:string, heading:string, icon:string, tone:string}> */
    public static function services(): array
    {
        return [
            'cv' => ['label' => 'svcCv', 'desc' => 'svcCvDesc', 'heading' => 'cvHeading', 'icon' => 'doc', 'tone' => 'from-indigo-500 to-violet-600'],
            'verifier' => ['label' => 'svcVerifier', 'desc' => 'svcVerifierDesc', 'heading' => 'verifierHeading', 'icon' => 'shield', 'tone' => 'from-slate-600 to-slate-800'],
            'licence' => ['label' => 'svcLicence', 'desc' => 'svcLicenceDesc', 'heading' => 'licenceHeading', 'icon' => 'sparkle', 'tone' => 'from-cyan-500 to-blue-600'],
            'centres' => ['label' => 'svcCenters', 'desc' => 'svcCentersDesc', 'heading' => 'centersHeading', 'icon' => 'building', 'tone' => 'from-brand-500 to-brand-700'],
            'govt' => ['label' => 'svcGovt', 'desc' => 'svcGovtDesc', 'heading' => 'govtHeading', 'icon' => 'bank', 'tone' => 'from-saffron-500 to-saffron-700'],
        ];
    }

    /** @return array<string,string> employment type => ui key */
    public static function employmentLabels(): array
    {
        return [
            'full_time' => 'typeFullTime',
            'part_time' => 'typePartTime',
            'contract' => 'typeContract',
            'daily_wage' => 'typeDailyWage',
            'govt' => 'typeGovt',
        ];
    }

    public static function applyLabel(string $mode): string
    {
        return __(match ($mode) {
            'walkin' => 'ui.walkIn',
            'centre' => 'ui.viaCenter',
            default => 'ui.applyOnline',
        });
    }

    /** Which bottom-tab / rail entry is active for the current route. */
    public static function active(): string
    {
        $r = request();

        return match (true) {
            $r->routeIs('home') => 'home',
            $r->routeIs('jobs.*') => 'jobs',
            $r->routeIs('post.*', 'posts.*', 'employer.posts.*') => 'post',
            $r->routeIs('services.*') => 'services',
            $r->routeIs('profile.*', 'employer.*', 'applications.*') => 'profile',
            default => '',
        };
    }
}
