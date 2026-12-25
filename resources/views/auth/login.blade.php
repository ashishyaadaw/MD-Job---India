<x-layouts.app :title="__('ui.signIn')">
    <div class="animate-fade-up px-4 py-6" x-data="{ tab: @js($phoneEnabled ? $tab : 'email') }">
        <div class="rounded-3xl border surface p-5">
            <h1 class="text-[18px] font-extrabold">{{ __('ui.signInRequired') }}</h1>
            <p class="muted mt-1 text-[13px]">{{ $reason ? __('ui.'.$reason) : __('ui.guestProfileDesc') }}</p>

            @if (! $phoneEnabled && ! $emailEnabled)
                <x-alert tone="danger" class="mt-4">{{ __('auth.no_methods') }}</x-alert>
            @endif

            @if ($phoneEnabled && $emailEnabled)
                <div class="mt-4 grid grid-cols-2 gap-1 rounded-xl border p-1 text-[12.5px] font-bold" role="tablist">
                    <button type="button" role="tab" x-on:click="tab = 'phone'" x-bind:aria-selected="tab === 'phone'" class="rounded-lg px-3 py-2 transition" x-bind:class="tab === 'phone' ? 'bg-brand-600 text-white' : 'muted'">{{ __('auth.use_phone') }}</button>
                    <button type="button" role="tab" x-on:click="tab = 'email'" x-bind:aria-selected="tab === 'email'" class="rounded-lg px-3 py-2 transition" x-bind:class="tab === 'email' ? 'bg-brand-600 text-white' : 'muted'">{{ __('auth.use_email') }}</button>
                </div>
            @endif

            @if ($phoneEnabled)
                <form method="POST" action="{{ route('login.otp.send') }}" class="mt-4 space-y-4" x-show="tab === 'phone'">
                    @csrf
                    <p class="muted text-[12.5px]">{{ __('auth.phone_intro') }}</p>
                    <x-field :label="__('ui.mobileNumber')" name="phone">
                        <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="+91" required maxlength="20" class="input" autofocus>
                    </x-field>
                    <x-button type="submit" full>{{ __('auth.send_code') }}</x-button>
                </form>
            @endif

            @if ($emailEnabled)
                <form method="POST" action="{{ route('login.email') }}" class="mt-4 space-y-4" x-show="tab === 'email'" @if ($phoneEnabled) x-cloak @endif>
                    @csrf
                    <x-field :label="__('auth.email')" name="email">
                        <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required maxlength="191" class="input">
                    </x-field>
                    <x-field :label="__('auth.password_label')" name="password">
                        <input id="password" name="password" type="password" autocomplete="current-password" required class="input">
                    </x-field>
                    <label class="flex items-center gap-2 text-[13px]"><input type="checkbox" name="remember" value="1" class="rounded"> {{ __('auth.remember') }}</label>
                    <x-button type="submit" full>{{ __('auth.sign_in') }}</x-button>
                    <div class="flex items-center justify-between text-[12.5px]">
                        <a href="{{ route('password.request') }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.forgot') }}</a>
                        <a href="{{ route('register') }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.register') }}</a>
                    </div>
                </form>
            @endif
        </div>
        <p class="muted mt-4 text-center text-[12px]">
            <a href="{{ route('home') }}" class="underline">{{ __('ui.maybeLater') }}</a>
        </p>
    </div>
</x-layouts.app>
