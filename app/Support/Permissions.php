<?php

namespace App\Support;

/**
 * Staff permission catalogue and the default least-privilege role presets.
 * super-admin is implicit "all permissions" and is the only role allowed to
 * manage staff, roles and platform settings.
 */
final class Permissions
{
    public const ALL = [
        'users.view' => 'View user accounts',
        'users.manage' => 'Suspend / reactivate user accounts',
        'employers.verify' => 'Review employer verification submissions',
        'jobs.moderate' => 'Moderate job listings',
        'posts.moderate' => 'Moderate employer posts',
        'reports.manage' => 'Review and resolve reports',
        'applications.view' => 'Oversee applications (privacy-limited)',
        'verification.manage' => 'Manage verifier records',
        'directory.manage' => 'Manage licensed agencies and job centres',
        'govt.manage' => 'Manage government vacancy notices',
        'content.manage' => 'Manage categories and featured slides',
        'audit.view' => 'View the audit log',
        'staff.manage' => 'Manage staff accounts and roles (super-admin only)',
        'settings.manage' => 'Change platform settings (super-admin only)',
    ];

    /** Permissions that only the super-admin role may hold. */
    public const SUPER_ADMIN_ONLY = ['staff.manage', 'settings.manage'];

    public const ROLES = [
        'super-admin' => [
            'label' => 'Super administrator',
            'description' => 'Full access, including staff, roles and settings.',
            'permissions' => [],
        ],
        'listings-moderator' => [
            'label' => 'Listings moderator',
            'description' => 'Moderates job listings, employer posts and reports.',
            'permissions' => ['users.view', 'jobs.moderate', 'posts.moderate', 'reports.manage'],
        ],
        'verification-manager' => [
            'label' => 'Verification manager',
            'description' => 'Reviews employers and maintains verifier, agency, centre and government data.',
            'permissions' => ['users.view', 'employers.verify', 'verification.manage', 'directory.manage', 'govt.manage'],
        ],
        'support-viewer' => [
            'label' => 'Support (read-only)',
            'description' => 'Read-only view of accounts and applications for support cases.',
            'permissions' => ['users.view', 'applications.view'],
        ],
        'content-editor' => [
            'label' => 'Content editor',
            'description' => 'Maintains categories, featured slides and government notices.',
            'permissions' => ['content.manage', 'govt.manage'],
        ],
    ];
}
