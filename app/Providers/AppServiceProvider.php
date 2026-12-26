<?php

namespace App\Providers;

use App\Models\Agency;
use App\Models\Application;
use App\Models\Category;
use App\Models\CvDocument;
use App\Models\EmployerProfile;
use App\Models\EmployerVerificationSubmission;
use App\Models\FeaturedSlide;
use App\Models\GovtVacancy;
use App\Models\JobCentre;
use App\Models\JobListing;
use App\Models\Post;
use App\Models\Report;
use App\Models\Role;
use App\Models\SeekerProfile;
use App\Models\User;
use App\Models\VerificationRecord;
use App\Services\PhoneNumber;
use App\Services\Sms\DevOutboxSmsSender;
use App\Services\Sms\Fast2SmsSender;
use App\Services\Sms\NullSmsSender;
use App\Services\Sms\SmsSender;
use App\Services\Sms\TwilioSmsSender;
use App\Services\ViewerState;
use App\Support\Permissions;
use App\View\Composers\ShellComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ViewerState::class);

        $this->app->singleton(SmsSender::class, function () {
            return match (config('mdjob.sms.driver')) {
                'dev_outbox' => new DevOutboxSmsSender,
                'twilio' => new TwilioSmsSender(
                    config('mdjob.sms.twilio.sid'),
                    config('mdjob.sms.twilio.token'),
                    config('mdjob.sms.twilio.from'),
                ),
                'fast2sms' => new Fast2SmsSender(
                    config('mdjob.sms.fast2sms.url'),
                    config('mdjob.sms.fast2sms.api_key'),
                    config('mdjob.sms.fast2sms.sender_id'),
                    config('mdjob.sms.fast2sms.message_id'),
                    (string) config('mdjob.sms.fast2sms.second_var'),
                ),
                default => new NullSmsSender,
            };
        });
    }

    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // Stable, short morph names; unknown classes are refused.
        Relation::enforceMorphMap([
            'user' => User::class,
            'job' => JobListing::class,
            'post' => Post::class,
            'application' => Application::class,
            'employer_profile' => EmployerProfile::class,
            'employer_submission' => EmployerVerificationSubmission::class,
            'agency' => Agency::class,
            'job_centre' => JobCentre::class,
            'verification_record' => VerificationRecord::class,
            'govt_vacancy' => GovtVacancy::class,
            'category' => Category::class,
            'featured_slide' => FeaturedSlide::class,
            'report' => Report::class,
            'role' => Role::class,
            'cv_document' => CvDocument::class,
            'seeker_profile' => SeekerProfile::class,
        ]);

        Password::defaults(fn () => Password::min(10)->letters()->numbers()
            ->when($this->app->isProduction(), fn ($rule) => $rule->uncompromised()));

        // Staff permissions: each permission is a gate backed by the user's roles.
        foreach (array_keys(Permissions::ALL) as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasPermission($permission));
        }
        Gate::define('admin.access', fn (User $user) => $user->isStaff() && $user->isActive() && $user->roles->isNotEmpty());

        View::composer('components.layouts.app', ShellComposer::class);

        $this->rateLimiters();
    }

    private function rateLimiters(): void
    {
        // The phone-first step tells the user whether a number is registered:
        // cap lookups per IP so numbers cannot be checked in bulk.
        RateLimiter::for('phone-lookup', fn (Request $request) => [
            Limit::perMinute(6)->by('phone-lookup-min:'.$request->ip()),
            Limit::perHour(30)->by('phone-lookup-hour:'.$request->ip()),
        ]);
        RateLimiter::for('otp-send', fn (Request $request) => [
            Limit::perMinutes(10, 3)->by('otp-send-phone:'.sha1((string) (PhoneNumber::normalize((string) $request->input('phone')) ?? $request->session()->get('signup_phone') ?? $request->input('phone')))),
            Limit::perHour(10)->by('otp-send-ip:'.$request->ip()),
        ]);
        RateLimiter::for('otp-verify', fn (Request $request) => [
            Limit::perMinute(10)->by('otp-verify-ip:'.$request->ip()),
        ]);
        RateLimiter::for('login', function (Request $request) {
            // The identifier may be an email or a mobile number (normalised so
            // "98390 12345" and "+919839012345" share one bucket).
            $raw = trim((string) ($request->input('login') ?? $request->input('email')));
            $id = str_contains($raw, '@') ? mb_strtolower($raw) : (PhoneNumber::normalize($raw) ?? $raw);

            return [
                Limit::perMinute(5)->by('login:'.sha1($id.'|'.$request->ip())),
                Limit::perMinute(20)->by('login-ip:'.$request->ip()),
                // Per account across all IPs, to slow distributed password guessing.
                Limit::perHour(30)->by('login-id:'.sha1($id === '' ? 'ip:'.$request->ip() : $id)),
            ];
        });
        RateLimiter::for('admin-login', function (Request $request) {
            $raw = trim((string) ($request->input('login') ?? $request->input('email') ?? $request->input('phone')));
            $id = str_contains($raw, '@') ? mb_strtolower($raw) : (PhoneNumber::normalize($raw) ?? $raw);

            return [
                Limit::perMinute(5)->by('admin-login:'.sha1($id.'|'.$request->ip())),
                Limit::perHour(30)->by('admin-login-ip:'.$request->ip()),
            ];
        });
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perHour(5)->by('pwreset:'.$request->ip()));
        RateLimiter::for('search', fn (Request $request) => Limit::perMinute(90)->by('search:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('verifier', fn (Request $request) => Limit::perMinute(20)->by('verifier:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('reports', fn (Request $request) => Limit::perHour(10)->by('reports:'.$request->user()?->id));
        RateLimiter::for('applications', fn (Request $request) => Limit::perHour(30)->by('applications:'.$request->user()?->id));
        RateLimiter::for('uploads', fn (Request $request) => Limit::perHour(30)->by('uploads:'.$request->user()?->id));
    }
}
