<x-layouts.app :title="__('auth.name_step_title')">
    <div class="animate-fade-up px-4 py-6">
        <div class="rounded-3xl border surface p-5">
            <h1 class="text-[18px] font-extrabold">{{ __('auth.name_step_title') }}</h1>
            <p class="muted mt-1 text-[13px]">{{ __('auth.name_step_intro', ['phone' => $maskedPhone]) }}</p>

            <form method="POST" action="{{ route('login.name.store') }}" class="mt-4 space-y-4">
                @csrf
                <x-field :label="__('ui.yourName')" name="name">
                    <input id="name" name="name" autocomplete="name" value="{{ old('name') }}" required minlength="2" maxlength="120" class="input" autofocus>
                </x-field>
                <x-button type="submit" full>{{ __('auth.send_code') }}</x-button>
                <p class="muted text-[12px]">{{ __('auth.name_step_note') }}</p>
            </form>

            <div class="mt-4 flex items-center justify-between text-[12.5px]">
                <a href="{{ route('login') }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.change_number') }}</a>
                <a href="{{ route('login', ['method' => 'password']) }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.have_account_login') }}</a>
            </div>
        </div>
    </div>
</x-layouts.app>
