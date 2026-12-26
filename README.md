# MD Job India (एमडी जॉब इंडिया)

A bilingual (English / हिन्दी) job marketplace for India, built as a single Laravel application. It is a rebuild of the earlier Next.js prototype. Laravel serves every page (Blade, Livewire and Alpine), owns the MySQL database, runs session authentication, and hosts the seeker and employer workflows and a separate `/admin` area.

> **Sample data.** `php artisan db:seed` imports the prototype's jobs, posts, agencies, job centres, government notices and verifier records **as demo content only**. Every demo row has `is_demo = 1`, shows a **“Sample”** badge, and triggers a site-wide banner. No demo employer is marked verified, and none can sign in. Demo content is not seeded in production unless `MDJOB_ALLOW_DEMO_SEED=true`.

## Stack

| Layer | Choice |
|---|---|
| Framework | Laravel 12 (PHP ≥ 8.2) |
| UI | Blade components, Livewire 3 (with bundled Alpine.js), Tailwind CSS v4 through Vite 7 |
| Database | MySQL 8 / MariaDB ≥ 10.4 (utf8mb4). Tests use SQLite in memory |
| Auth | Session-based web guard. Phone OTP and/or email and password, each switchable and fail-closed |
| HTML sanitising | `symfony/html-sanitizer` (strict allow-list) |
| Images | GD re-encode to JPEG (EXIF/metadata stripped, size capped) |

## Requirements

- PHP 8.2+ with `pdo_mysql`, `pdo_sqlite` (for tests), `mbstring`, `intl`, `gd`, `fileinfo`, `openssl`
- Composer 2
- Node.js 20+ and npm
- MySQL 8 or MariaDB 10.4+
- FFmpeg 6+ (`ffmpeg` and `ffprobe`) for video posts. Without it the video option is hidden; everything else works. On Windows: `winget install Gyan.FFmpeg`, then set `FFMPEG_BINARY` / `FFPROBE_BINARY` if they are not on `PATH`.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate

# Create the database (utf8mb4), then set DB_* in .env.
#   CREATE DATABASE md_job CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

php artisan migrate --seed          # reference data + clearly-labelled demo content
php artisan mdjob:create-admin you@example.com --name="Your Name"
npm install
npm run build                       # or `npm run dev` while developing
php artisan serve                   # http://127.0.0.1:8000
```

On XAMPP the bundled MariaDB often listens on **3307**, so set `DB_PORT=3307`.

### Signing in locally

Seekers, employers and staff all sign in the same two ways: **mobile number + SMS code**, or **mobile number / email + password**.

**Public sign-in (`/login`)**

1. **Mobile number.** A registered number (seeker, employer *or* staff) is sent a code straight away. A new number is asked for a **name** and **"I want a job" / "I'm hiring"**, then sent a code. A new job seeker is signed in and ready immediately; a new employer goes on to add organisation details (employers always start unverified). Because this step tells the visitor whether a number is registered, lookups are limited to 6 a minute and 30 an hour per IP.
2. **"Already have an account? Log in"** opens the password form: mobile number *or* email, plus a password. Failures show one generic message. Attempts are rate-limited per account (any spelling of the number counts as the same account) and per IP.
3. **Staff** who sign in here are sent to the admin area with staff rules applied: they need an active account with a role, are never "remembered", and the sign-in is audited.
4. **Account settings:** add, change or remove an email (a new email must be verified by link; an email-only account must keep one), **set a first password**, or **change the password**.
5. **Forgot your password?** Sign in with a code. For 15 minutes afterwards (once) a new password can be set without the old one, because the code has just proved the phone. After a password sign-in the current password is always required. Email accounts can also use the emailed reset link.

**Admin sign-in (`/admin/login`)**

- **Mobile + code:** the staff member's number gets an SMS code. Every number gets the same "if this is a staff number, a code was sent" answer, and an SMS is only actually sent to active staff with a role, so the form cannot be used to find staff numbers or to send SMS to strangers. Set `ADMIN_PHONE_OTP=false` to allow password sign-in only for staff.
- **Password:** mobile number or email, plus password. A new password is still required at first sign-in (temporary passwords); after a code sign-in it can be set without the temporary one.
- Super-admins add a mobile number to any staff member under **Staff**. Changing it clears its verification until the next code sign-in.

**Accounts for testing**

- **Admin:** `php artisan db:seed --class=AdminAccountSeeder` creates or repairs a super-admin from `ADMIN_SEED_PASSWORD` plus `ADMIN_SEED_EMAIL` and/or `ADMIN_SEED_PHONE`. Re-running never resets a changed password and never promotes a seeker or employer account. Or use `php artisan mdjob:create-admin you@example.com --phone=98XXXXXXXX` (either the email or `--phone` is enough).
- **Seeker and employer:** `php artisan db:seed --class=DemoAccountsSeeder` creates a test seeker and a test employer from `DEMO_ACCOUNT_PASSWORD` plus `DEMO_SEEKER_PHONE` / `DEMO_SEEKER_EMAIL` and `DEMO_EMPLOYER_PHONE` / `DEMO_EMPLOYER_EMAIL`. Never runs in production; the employer is not verified; existing accounts are left alone. Use numbers you own, because codes are sent by SMS when a real SMS driver is set.
- There is no default administrator or password in the code.

**Delivery in development**

- **Phone OTP.** Set `SMS_DRIVER=dev_outbox`. Codes go to `storage/app/private/dev-sms/outbox.log`; read them with `php artisan sms:outbox`. This driver refuses to work outside `local` and `testing`. There is **no universal or test code**.
- **Email + password.** With `MAIL_MAILER=log`, the verification and reset links are written to `storage/logs/laravel.log`. Outside local and testing, email sign-in turns itself off unless a real mailer is configured.

## Feature map

| Area | Where |
|---|---|
| Responsive shell (top bar, drawer, side and right rails, bottom tabs, carousel), language and theme toggle | `resources/views/components/layouts/app.blade.php`, `resources/views/partials/*` |
| Job scopes (nearby, national, abroad, job centre), search, categories, sort, pagination (server-side) | `App\Livewire\JobExplorer`, `JobListing::live/inScope/search` |
| Save and apply, with “interest” records for walk-in and job-centre jobs | `SaveButton`, `ApplicationController`, `ApplicationService` |
| Interrupted action resumed after sign-in (server session; type and id only, re-authorised on resume) | `IntentController`, `App\Services\PendingAction` |
| Employer posts with structured details, no reactions: image, multiple images (2–6, swipeable), video, or rich text | `Employer\PostController`, `PostService`, `RichText`, `ImageProcessor`, `PostMedia` |
| Video compression and low-bandwidth playback (see below) | `VideoTranscoder`, `App\Jobs\ProcessPostVideo`, `videoPlayer` in `resources/js/app.js` |
| CV and skills matching (deterministic: matched ÷ total job skills; never sent to third parties) | `App\Services\CvMatcher`, `App\Livewire\CvMatcher` |
| Private CV storage (random key, MIME sniffed, consent required, download only through policy checks) | `CvStorage`, `ProfileController`, `ApplicationPolicy::downloadCv` |
| Verifier (exact normalised match, published records only, rate-limited) | `App\Livewire\VerifierLookup`, `VerificationRecord` |
| Licensed agencies, job centres, government notices | `ServicesController`, admin CRUD |
| Employer verification (documents reviewed by staff; typing a licence number never verifies) | `Employer\ProfileController`, `EmployerVerificationService`, `Admin\EmployerVerificationController` |
| Moderation (jobs, posts, reports), user suspension | `Admin\*Controller`, `JobListingService`, `PostService`, `UserModerationService` |
| Staff RBAC (roles → permissions → gates), staff management, settings | `App\Support\Permissions`, `Admin\StaffController`, `Admin\RoleController` |
| Append-only audit log (secrets, codes, CV contents and file paths are never recorded) | `App\Services\Audit`, `App\Models\AuditLog` |
| Account export and deletion | `ProfileController@export/destroy`, `AccountService` |

### Staff roles (least privilege)

| Role | Permissions |
|---|---|
| `super-admin` | everything, including staff, roles and settings |
| `listings-moderator` | users.view, jobs.moderate, posts.moderate, reports.manage |
| `verification-manager` | users.view, employers.verify, verification.manage, directory.manage, govt.manage |
| `support-viewer` | users.view, applications.view (privacy-limited, no CVs) |
| `content-editor` | content.manage, govt.manage |

Role permissions can be edited at `/admin/roles`. `staff.manage` and `settings.manage` are reserved for super-admins, and the last active super-admin cannot be removed.

## Security notes

- Auth state lives in server sessions (HttpOnly cookies). Nothing auth-related is stored in `localStorage`; the only thing stored there is the light/dark theme choice.
- OTPs are stored as HMAC-SHA256 only, with TTL, resend cooldown, attempt limits, per-number send limits and route throttles.
- Role, status and verification columns are not mass-assignable. Staff accounts exist only through the CLI or a super-admin. Public users can never become staff or mark themselves verified.
- All authorisation is server-side: policies (`JobListingPolicy`, `PostPolicy`, `ApplicationPolicy`), `role:` / `staff` middleware, and a permission gate per admin section. Other users' private records return 404.
- Post HTML is sanitised on the server against an allow-list, both at write time and at render time. Uploaded images are decoded and re-encoded. CVs and verification documents sit on the private `local` disk (`serve` is disabled) and are streamed only after a policy check, with `nosniff` and `no-store`.
- Security headers on every response (CSP and HSTS in production, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, COOP). Session cookies are `Secure` by default in production.
- Rate limits cover OTP send and verify, login, admin login, password reset, search, verifier lookups, reports, applications and uploads.
- Health check: `GET /health/ready` (database and private storage) and Laravel's built-in `GET /up`.

## Scheduled tasks

Add the scheduler to cron (`* * * * * php /path/artisan schedule:run`):

| Command | When | Purpose |
|---|---|---|
| `jobs:expire` | hourly | Approved listings past `expires_at` become `expired` |
| `mdjob:prune` | daily 03:15 | Deletes expired OTP challenges; ends CV sharing on long-closed applications |
| `auth:clear-resets` | daily | Removes expired password-reset tokens |

## Testing and quality

```bash
php artisan test        # feature tests incl. an end-to-end smoke test
vendor/bin/pint --test  # code style
npm run build           # production assets
```

The suite covers OTP and email auth, role boundaries, server-side search, duplicate applications, ownership of saves, applications and CVs, HTML sanitisation, image validation, verifier visibility, admin permissions, the append-only audit log, the admin CLI, and a full guest → seeker → employer → admin flow (`tests/Feature/EndToEndSmokeTest.php`).

## Video posts

**Upload.** The employer picks a file. The browser checks its size (35 MB) and length (3 min) before uploading. The server validates the container by content, then runs `ffprobe` to check the real streams and duration, and stores the original privately. A queued `ProcessPostVideo` job does the transcoding, never the web request. The post stays out of the feed (`media_status = processing`) until the job finishes. The original upload is deleted whether the job succeeds or fails.

**Compression** (`App\Services\VideoTranscoder`, settings in `config/mdjob.php` → `video`):

- The source is decoded once and split into an H.264/AAC HLS ladder of 240p, 360p, 480p and 720p, using only rungs at or below the source's short edge (no upscaling; portrait phone videos are handled).
- Each rung uses capped CRF with `maxrate`/`bufsize` (about 300 / 600 / 1000 / 1800 kbit/s). Simple scenes come out much smaller than the cap, and complex scenes cannot spike and stall a slow connection.
- Encoding uses x264 `preset slow` (smaller files for the same quality), a 30 fps cap, mono 48–64k audio on the low rungs, and 4-second segments with aligned keyframes so quality can switch cleanly.
- The pipeline also writes a poster JPEG and `fallback.mp4`. The fallback is the lowest rung remuxed with `+faststart`, so it costs no extra encode.
- In a local test, a 12-second 720p60 clip of 11.4 MB transcoded in about 8 seconds, and its 240p rung runs at about 190 kbit/s.

**Low-bandwidth playback** (`videoPlayer` in `resources/js/app.js`):

- `preload="none"` and a poster: nothing but a small JPEG loads until the viewer presses play.
- hls.js (light build) is a separate chunk downloaded only on first play. Safari/iOS uses native HLS; browsers with neither get the progressive MP4. The server supports Range requests, so seeking and resuming work.
- Playback starts on the lowest rendition and adapts up. With Data Saver on or a 2G connection, quality is capped at the lowest rung, buffers are kept short, and a “Data saver” badge shows. Viewers can still pick a quality manually.
- Fragment loads retry with back-off on flaky networks. A video pauses (and stops buffering) when scrolled out of view, and only one video plays at a time.

**Serving.** `/media/posts/{post}/video/{file}` goes through `PostPolicy::view` and only serves names the transcoder produces (`master.m3u8`, `{N}p.m3u8`, `{N}p_000.ts`, `poster.jpg`, `fallback.mp4`). Published media is cacheable (`public`). Media of pending or rejected posts is `private, no-store`. In production you can put a CDN in front of these URLs for published posts.

## Deployment checklist

1. `APP_ENV=production`, `APP_DEBUG=false`, HTTPS only (session cookies are secure by default; HSTS is sent).
2. Set `TRUSTED_PROXIES` when running behind a load balancer.
3. Configure a real mailer (`MAIL_*`) for email sign-in, verification and reset. Without one, email auth stays off.
4. Phone OTP needs `SMS_DRIVER=twilio` plus `TWILIO_SID`, `TWILIO_TOKEN` and `TWILIO_FROM`. Without them, phone sign-in stays off. Check your DLT/sender-ID registration requirements for Indian numbers.
5. `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, then `php artisan migrate --force` and `php artisan db:seed --class=RolesAndPermissionsSeeder --force` (and `CategorySeeder`).
6. `php artisan config:cache route:cache view:cache`.
7. Run a queue worker (`php artisan queue:work --tries=1 --timeout=1600`, kept alive by Supervisor/systemd/NSSM) and the scheduler cron. Video posts stay in “processing” until the worker transcodes them.
8. Create the first admin with `php artisan mdjob:create-admin`, sign in, and rotate the password.
9. Back up the database and `storage/app/private` (CVs, verification documents, post images and videos). Keep both out of web roots and source control.

## Not included (needs a product or provider decision)

- **CV parsing and third-party AI.** Not implemented on purpose. CVs are stored and shared only with consent; matching uses the skills the seeker enters. Adding a parser needs a configured provider, an explicit consent flow and a retention policy.
- **SMS provider.** Twilio is the only real driver included. Other Indian gateways can implement `App\Services\Sms\SmsSender`.
- **Official data feeds.** Agencies, verifier records and government notices are entered by staff. There is no live integration with eMigrate or government portals.
#   M D - J o b - - - I n d i a 
 
 