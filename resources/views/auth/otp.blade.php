<x-layouts.app :title="__('auth.enter_code')">
    <div class="animate-fade-up px-4 py-6">
        <div class="rounded-3xl border surface p-5">
            <h1 class="text-[18px] font-extrabold">{{ __('auth.enter_code') }}</h1>
            <p class="muted mt-1 text-[13px]">{{ __('auth.code_sent_to', ['phone' => $maskedPhone]) }}</p>
            @if ($signupName)
                <p class="mt-2 text-[12.5px]">{{ __($signupRole === 'employer' ? 'auth.employer_otp_note' : 'auth.quick_otp_note', ['name' => $signupName]) }}</p>
            @endif

            <form method="POST" action="{{ route('login.otp.check') }}" class="mt-4 space-y-4">
                @csrf
                <x-field :label="__('auth.enter_code')" name="code">
                    <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" maxlength="{{ config('mdjob.otp.length') }}" required
                           class="input text-center text-[20px] font-bold tracking-[0.5em]" autofocus>
                </x-field>
                <x-button type="submit" full>{{ __('auth.verify') }}</x-button>
            </form>

            <div class="mt-4 flex items-center justify-between text-[12.5px]">
                <a href="{{ route('login') }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.change_number') }}</a>
                <form method="POST" action="{{ route('login.otp.send') }}" x-data="countdown({{ $cooldown }})">
                    @csrf
                    <input type="hidden" name="phone" value="{{ session('otp_phone') }}">
                    <button type="submit" x-bind:disabled="left > 0" class="font-semibold text-brand-600 disabled:opacity-50 dark:text-brand-300">
                        <span x-show="left === 0">{{ __('auth.resend') }}</span>
                        <span x-show="left > 0" x-text="@js(__('auth.resend_in', ['seconds' => '__S__'])).replace('__S__', left)"></span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
