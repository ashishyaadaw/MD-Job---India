<x-layouts.app :title="__('auth.reset_title')">
    <div class="animate-fade-up px-4 py-6">
        <div class="rounded-3xl border surface p-5">
            <h1 class="text-[18px] font-extrabold">{{ __('auth.reset_title') }}</h1>
            <form method="POST" action="{{ route('password.store') }}" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <x-field :label="__('auth.email')" name="email"><input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="input"></x-field>
                <x-field :label="__('auth.new_password')" name="password"><input id="password" name="password" type="password" required autocomplete="new-password" class="input"></x-field>
                <x-field :label="__('auth.confirm_password')" name="password_confirmation"><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input"></x-field>
                <x-button type="submit" full>{{ __('auth.reset_submit') }}</x-button>
            </form>
        </div>
    </div>
</x-layouts.app>
