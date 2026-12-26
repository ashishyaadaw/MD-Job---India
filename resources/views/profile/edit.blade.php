<x-layouts.app :title="__('ui.accountSettings')">
    <div class="animate-fade-up pb-10">
        <x-page-header :title="__('ui.accountSettings')" :back="route('profile.show')" />

        <div class="space-y-4 px-4">
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4 rounded-3xl border surface p-4">
                @csrf @method('PUT')
                <h2 class="text-[15px] font-bold">{{ __('portal.personalDetails') }}</h2>
                <x-field :label="__('ui.yourName')" name="name"><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120" class="input"></x-field>
                <x-field :label="__('ui.language')" name="locale">
                    <select id="locale" name="locale" class="input">
                        <option value="en" @selected(old('locale', $user->locale ?? app()->getLocale()) === 'en')>English</option>
                        <option value="hi" @selected(old('locale', $user->locale ?? app()->getLocale()) === 'hi')>हिन्दी</option>
                    </select>
                </x-field>
                @if ($user->isSeeker())
                    @php $p = $user->seekerProfile; @endphp
                    <x-field :label="__('ui.headline')" name="headline"><input id="headline" name="headline" value="{{ old('headline', $p?->headline) }}" maxlength="160" class="input"></x-field>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-field :label="__('ui.city')" name="city"><input id="city" name="city" value="{{ old('city', $p?->city) }}" maxlength="80" class="input"></x-field>
                        <x-field :label="__('portal.experienceYears')" name="experience_years"><input id="experience_years" name="experience_years" type="number" min="0" max="60" value="{{ old('experience_years', $p?->experience_years) }}" class="input"></x-field>
                    </div>
                    <x-field :label="__('portal.qualification')" name="qualification"><input id="qualification" name="qualification" value="{{ old('qualification', $p?->qualification) }}" maxlength="160" class="input"></x-field>
                    <x-field :label="__('portal.about')" name="about"><textarea id="about" name="about" rows="3" maxlength="2000" class="input">{{ old('about', $p?->about) }}</textarea></x-field>
                @endif
                <x-field :label="__('auth.email').($user->phone ? ' ('.__('auth.optional').')' : '')" name="email">
                    <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $user->email) }}" maxlength="191" @unless ($user->phone) required @endunless class="input" placeholder="name@example.com">
                </x-field>
                <p class="muted -mt-2 text-[12px]">
                    @if ($user->email && ! $user->email_verified_at)
                        {{ __('auth.email_unverified') }}
                    @elseif ($user->email)
                        {{ __('auth.email_verified_badge') }} ✓
                    @else
                        {{ __('auth.email_add_hint') }}
                    @endif
                </p>
                @if ($user->phone)
                    <p class="muted text-[12px]">{{ __('ui.mobileNumber') }}: {{ $user->maskedPhone() }} @if ($user->phone_verified_at) ✓ @endif</p>
                @endif
                <x-button type="submit">{{ __('portal.save') }}</x-button>
            </form>

            {{-- Password: lets phone/OTP users also sign in with mobile number + password. --}}
            <form method="POST" action="{{ route('profile.password') }}" id="password" class="space-y-3 rounded-3xl border surface p-4">
                @csrf @method('PUT')
                <h2 class="text-[15px] font-bold">{{ $user->password ? __('auth.change_password') : __('auth.set_password') }}</h2>
                <p class="muted text-[12.5px]">
                    {{ $user->password ? __('auth.change_password_intro') : __('auth.set_password_intro', ['phone' => $user->maskedPhone() ?: $user->email]) }}
                </p>
                @if ($user->password && ! $needsCurrentPassword)
                    <p class="muted text-[12px]">{{ __('auth.otp_reset_hint') }}</p>
                @endif
                @if ($needsCurrentPassword)
                    <div>
                        <label for="current_password" class="mb-1 block text-[12.5px] font-semibold">{{ __('auth.current_password') }}</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="input">
                        @error('current_password', 'password')<p class="mt-1 text-[12.5px] font-semibold text-red-600" role="alert">{{ $message }}</p>@enderror
                    </div>
                @endif
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="new_password" class="mb-1 block text-[12.5px] font-semibold">{{ __('auth.new_password') }}</label>
                        <input id="new_password" name="password" type="password" autocomplete="new-password" required minlength="10" class="input">
                    </div>
                    <div>
                        <label for="password_confirmation" class="mb-1 block text-[12.5px] font-semibold">{{ __('auth.confirm_password') }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="input">
                    </div>
                </div>
                @error('password', 'password')<p class="text-[12.5px] font-semibold text-red-600" role="alert">{{ $message }}</p>@enderror
                <x-button type="submit" variant="outline"><x-icon name="lock" :size="16" /> {{ $user->password ? __('auth.change_password') : __('auth.set_password') }}</x-button>
            </form>

            @if ($user->isSeeker())
                <section id="cv" class="space-y-3 rounded-3xl border surface p-4">
                    <h2 class="text-[15px] font-bold">{{ __('ui.cvManage') }}</h2>
                    <x-alert tone="brand" icon="lock">{{ __('ui.cvPrivate') }}</x-alert>
                    @if ($user->cv)
                        <div class="flex items-center gap-3 rounded-xl border px-3.5 py-3">
                            <x-icon name="file" :size="20" class="text-brand-600 dark:text-brand-300" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13.5px] font-semibold">{{ $user->cv->original_name }}</p>
                                <p class="muted text-[12px]">{{ fmt_num(round($user->cv->size_bytes / 1024)) }} KB · {{ fmt_date($user->cv->created_at) }}</p>
                            </div>
                            <a href="{{ route('profile.cv.download') }}" class="text-[12.5px] font-semibold text-brand-600 dark:text-brand-300">{{ __('ui.downloadCv') }}</a>
                        </div>
                        <form method="POST" action="{{ route('profile.cv.destroy') }}" onsubmit="return confirm(@js(__('portal.confirmRemoveCv')))">
                            @csrf @method('DELETE')
                            <x-button type="submit" variant="danger-outline">{{ __('ui.removeCv') }}</x-button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('profile.cv.store') }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <x-field :label="$user->cv ? __('portal.replaceCv') : __('ui.uploadCv')" name="cv" :hint="__('ui.cvHint')">
                            <input id="cv" name="cv" type="file" required accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="input">
                        </x-field>
                        <label class="flex items-start gap-2 text-[12.5px]">
                            <input type="checkbox" name="consent" value="1" required class="mt-0.5 rounded">
                            <span>{{ __('portal.cvConsent') }}</span>
                        </label>
                        @error('consent')<p class="text-[12.5px] font-semibold text-red-600">{{ $message }}</p>@enderror
                        <x-button type="submit" variant="outline"><x-icon name="upload" :size="16" /> {{ __('portal.upload') }}</x-button>
                    </form>
                    <a href="{{ route('services.show', 'cv') }}" class="inline-block text-[12.5px] font-semibold text-brand-600 dark:text-brand-300">{{ __('portal.editSkills') }} →</a>
                </section>
            @endif

            @if ($user->isSeeker() && ! $user->posts()->exists())
                <section class="rounded-3xl border surface p-4">
                    <h2 class="text-[15px] font-bold">{{ __('ui.employer') }}</h2>
                    <p class="muted mt-1 text-[12.5px]">{{ __('auth.upgrade_employer_intro') }}</p>
                    <x-button class="mt-3" variant="outline" :href="route('onboarding.employer')">{{ __('ui.switchToEmployer') }}</x-button>
                </section>
            @endif

            <section class="space-y-3 rounded-3xl border surface p-4">
                <h2 class="text-[15px] font-bold">{{ __('portal.yourData') }}</h2>
                <p class="muted text-[12.5px]">{{ __('portal.exportIntro') }}</p>
                <x-button variant="outline" :href="route('profile.export')"><x-icon name="download" :size="16" /> {{ __('portal.exportData') }}</x-button>
            </section>

            <section class="space-y-3 rounded-3xl border border-red-500/40 surface p-4" x-data="{ open: false }">
                <h2 class="text-[15px] font-bold text-red-600 dark:text-red-300">{{ __('portal.deleteAccount') }}</h2>
                <p class="muted text-[12.5px]">{{ __('portal.deleteIntro') }}</p>
                <x-button variant="danger-outline" x-on:click="open = ! open">{{ __('portal.deleteAccount') }}</x-button>
                <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-3" x-show="open" x-cloak>
                    @csrf @method('DELETE')
                    <x-field :label="__('portal.deleteTypeConfirm')" name="confirm"><input id="confirm" name="confirm" autocomplete="off" required class="input" placeholder="DELETE"></x-field>
                    <x-button type="submit" variant="danger">{{ __('portal.deleteForever') }}</x-button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.app>
