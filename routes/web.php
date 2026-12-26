<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\Auth\EmailAuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OnboardingController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\PhoneOtpController;
use App\Http\Controllers\Employer;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IntentController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServicesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site (guests welcome)
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');
Route::post('/locale', LocaleController::class)->name('locale.update');

Route::get('/jobs', [JobController::class, 'index'])->middleware('throttle:search')->name('jobs.index');
Route::get('/jobs/{job}', [JobController::class, 'show'])->name('jobs.show');

Route::get('/post', [PostController::class, 'landing'])->name('post.index');
Route::get('/posts/{post}', [PostController::class, 'show'])->whereNumber('post')->name('posts.show');
Route::get('/media/posts/{post}', [PostController::class, 'image'])->whereNumber('post')->name('posts.image');
Route::get('/media/posts/{post}/images/{media}', [PostController::class, 'galleryImage'])->whereNumber(['post', 'media'])->name('posts.gallery');
Route::get('/media/posts/{post}/video/{file}', [PostController::class, 'video'])->whereNumber('post')->where('file', '[A-Za-z0-9_.]+')->name('posts.video');

Route::get('/services', [ServicesController::class, 'index'])->name('services.index');
Route::get('/services/{service}', [ServicesController::class, 'show'])
    ->whereIn('service', ['cv', 'verifier', 'licence', 'centres', 'govt'])
    ->name('services.show');

Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');

// A guest's blocked action (save / apply / compose) is remembered server-side, then resumed after sign-in.
Route::post('/intent', IntentController::class)->name('intent.store');

Route::get('/health/ready', HealthController::class)->name('health.ready');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login/phone', [PhoneOtpController::class, 'start'])->middleware(['throttle:phone-lookup', 'throttle:otp-send'])->name('login.phone');
    Route::get('/login/name', [PhoneOtpController::class, 'showName'])->name('login.name');
    Route::post('/login/name', [PhoneOtpController::class, 'submitName'])->middleware('throttle:otp-send')->name('login.name.store');
    Route::post('/login/otp/send', [PhoneOtpController::class, 'send'])->middleware('throttle:otp-send')->name('login.otp.send');
    Route::get('/login/otp', [PhoneOtpController::class, 'showVerify'])->name('login.otp.verify');
    Route::post('/login/otp/verify', [PhoneOtpController::class, 'verify'])->middleware('throttle:otp-verify')->name('login.otp.check');

    Route::post('/login/email', [EmailAuthController::class, 'login'])->middleware('throttle:login')->name('login.email');
    Route::get('/register', [EmailAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [EmailAuthController::class, 'register'])->middleware('throttle:login')->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:password-reset')->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');

    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::get('/onboarding/employer', [OnboardingController::class, 'showEmployer'])->name('onboarding.employer');
    Route::post('/onboarding/employer', [OnboardingController::class, 'storeEmployer'])->name('onboarding.employer.store');
});

/*
|--------------------------------------------------------------------------
| Signed-in, onboarded accounts
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'onboarded'])->group(function () {
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:login')->name('profile.password');
    Route::get('/profile/export', [ProfileController::class, 'export'])->name('profile.export');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:reports')->name('reports.store');

    // Job seekers
    Route::middleware('role:seeker')->group(function () {
        Route::post('/jobs/{job}/save', [JobController::class, 'toggleSave'])->name('jobs.save');
        Route::post('/posts/{post}/save', [PostController::class, 'toggleSave'])->whereNumber('post')->name('posts.save');

        Route::get('/jobs/{job}/apply', [ApplicationController::class, 'create'])->name('jobs.apply.create');
        Route::post('/jobs/{job}/apply', [ApplicationController::class, 'store'])->middleware('throttle:applications')->name('jobs.apply.store');
        Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
        Route::post('/applications/{application}/withdraw', [ApplicationController::class, 'withdraw'])->name('applications.withdraw');

        Route::post('/profile/cv', [ProfileController::class, 'storeCv'])->middleware('throttle:uploads')->name('profile.cv.store');
        Route::get('/profile/cv', [ProfileController::class, 'downloadCv'])->name('profile.cv.download');
        Route::delete('/profile/cv', [ProfileController::class, 'destroyCv'])->name('profile.cv.destroy');
    });

    // Employers
    Route::middleware('role:employer')->prefix('employer')->name('employer.')->group(function () {
        Route::get('/', [Employer\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/jobs/create', [Employer\JobController::class, 'create'])->name('jobs.create');
        Route::post('/jobs', [Employer\JobController::class, 'store'])->name('jobs.store');
        Route::get('/jobs/{job}/edit', [Employer\JobController::class, 'edit'])->name('jobs.edit');
        Route::put('/jobs/{job}', [Employer\JobController::class, 'update'])->name('jobs.update');
        Route::post('/jobs/{job}/close', [Employer\JobController::class, 'close'])->name('jobs.close');
        Route::get('/jobs/{job}/applications', [Employer\ApplicationController::class, 'index'])->name('jobs.applications');

        Route::get('/applications/{application}', [Employer\ApplicationController::class, 'show'])->name('applications.show');
        Route::patch('/applications/{application}/status', [Employer\ApplicationController::class, 'updateStatus'])->name('applications.status');
        Route::get('/applications/{application}/cv', [Employer\ApplicationController::class, 'cv'])->name('applications.cv');

        Route::get('/posts/create', [Employer\PostController::class, 'create'])->name('posts.create');
        Route::post('/posts', [Employer\PostController::class, 'store'])->middleware('throttle:uploads')->name('posts.store');
        Route::delete('/posts/{post}', [Employer\PostController::class, 'destroy'])->whereNumber('post')->name('posts.destroy');

        Route::get('/profile', [Employer\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [Employer\ProfileController::class, 'update'])->name('profile.update');
        Route::post('/verification', [Employer\ProfileController::class, 'submitVerification'])->middleware('throttle:uploads')->name('verification.store');
    });
});

/*
|--------------------------------------------------------------------------
| Admin (staff only; phone + code or password sign-in; permission-checked per section)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [Admin\AuthController::class, 'show'])->name('login');
        Route::post('/login', [Admin\AuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.store');
        Route::post('/login/otp/send', [Admin\AuthController::class, 'sendOtp'])->middleware(['throttle:admin-login', 'throttle:otp-send'])->name('login.otp.send');
        Route::get('/login/otp', [Admin\AuthController::class, 'showOtp'])->name('login.otp');
        Route::post('/login/otp/verify', [Admin\AuthController::class, 'verifyOtp'])->middleware('throttle:otp-verify')->name('login.otp.check');
    });

    Route::middleware(['auth', 'staff'])->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/password', [Admin\AuthController::class, 'editPassword'])->name('password.edit');
        Route::put('/password', [Admin\AuthController::class, 'updatePassword'])->name('password.update');

        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::middleware('can:users.view')->group(function () {
            Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
            Route::get('/users/{user}', [Admin\UserController::class, 'show'])->whereNumber('user')->name('users.show');
        });
        Route::middleware('can:users.manage')->group(function () {
            Route::post('/users/{user}/suspend', [Admin\UserController::class, 'suspend'])->whereNumber('user')->name('users.suspend');
            Route::post('/users/{user}/reactivate', [Admin\UserController::class, 'reactivate'])->whereNumber('user')->name('users.reactivate');
        });

        Route::middleware('can:employers.verify')->group(function () {
            Route::get('/employers', [Admin\EmployerVerificationController::class, 'index'])->name('employers.index');
            Route::get('/employers/submissions/{submission}', [Admin\EmployerVerificationController::class, 'show'])->name('employers.show');
            Route::post('/employers/submissions/{submission}/decide', [Admin\EmployerVerificationController::class, 'decide'])->name('employers.decide');
            Route::get('/employers/submissions/{submission}/document', [Admin\EmployerVerificationController::class, 'document'])->name('employers.document');
            Route::post('/employers/profiles/{profile}/status', [Admin\EmployerVerificationController::class, 'setStatus'])->name('employers.status');
        });

        Route::middleware('can:jobs.moderate')->group(function () {
            Route::get('/jobs', [Admin\JobModerationController::class, 'index'])->name('jobs.index');
            Route::get('/jobs/{job}', [Admin\JobModerationController::class, 'show'])->name('jobs.show');
            Route::post('/jobs/{job}/approve', [Admin\JobModerationController::class, 'approve'])->name('jobs.approve');
            Route::post('/jobs/{job}/reject', [Admin\JobModerationController::class, 'reject'])->name('jobs.reject');
            Route::post('/jobs/{job}/status', [Admin\JobModerationController::class, 'status'])->name('jobs.status');
        });

        Route::middleware('can:posts.moderate')->group(function () {
            Route::get('/posts', [Admin\PostModerationController::class, 'index'])->name('posts.index');
            Route::get('/posts/{post}', [Admin\PostModerationController::class, 'show'])->whereNumber('post')->name('posts.show');
            Route::post('/posts/{post}/moderate', [Admin\PostModerationController::class, 'moderate'])->whereNumber('post')->name('posts.moderate');
        });

        Route::middleware('can:reports.manage')->group(function () {
            Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
            Route::post('/reports/{report}/resolve', [Admin\ReportController::class, 'resolve'])->name('reports.resolve');
        });

        Route::middleware('can:applications.view')->group(function () {
            Route::get('/applications', [Admin\ApplicationController::class, 'index'])->name('applications.index');
            Route::get('/applications/{application}', [Admin\ApplicationController::class, 'show'])->name('applications.show');
        });

        Route::resource('verification-records', Admin\VerificationRecordController::class)
            ->except(['show'])->middleware('can:verification.manage');
        Route::resource('agencies', Admin\AgencyController::class)->except(['show'])->middleware('can:directory.manage');
        Route::resource('centres', Admin\JobCentreController::class)->except(['show'])
            ->parameters(['centres' => 'centre'])->middleware('can:directory.manage');
        Route::resource('govt-vacancies', Admin\GovtVacancyController::class)->except(['show'])
            ->parameters(['govt-vacancies' => 'govtVacancy'])->middleware('can:govt.manage');
        Route::resource('categories', Admin\CategoryController::class)->except(['show', 'destroy'])->middleware('can:content.manage');
        Route::resource('slides', Admin\SlideController::class)->except(['show'])->middleware('can:content.manage');

        Route::middleware('can:staff.manage')->group(function () {
            Route::get('/staff', [Admin\StaffController::class, 'index'])->name('staff.index');
            Route::get('/staff/create', [Admin\StaffController::class, 'create'])->name('staff.create');
            Route::post('/staff', [Admin\StaffController::class, 'store'])->name('staff.store');
            Route::get('/staff/{user}/edit', [Admin\StaffController::class, 'edit'])->name('staff.edit');
            Route::put('/staff/{user}', [Admin\StaffController::class, 'update'])->name('staff.update');
            Route::get('/roles', [Admin\RoleController::class, 'index'])->name('roles.index');
            Route::put('/roles/{role}', [Admin\RoleController::class, 'update'])->name('roles.update');
        });

        Route::middleware('can:settings.manage')->group(function () {
            Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        });

        Route::get('/audit', [Admin\AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit.index');
    });
});
