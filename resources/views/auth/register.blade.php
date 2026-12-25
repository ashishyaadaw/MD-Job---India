<x-layouts.app :title="__('auth.register')">
    <div class="animate-fade-up px-4 py-6">
        <div class="rounded-3xl border surface p-5">
            <h1 class="text-[18px] font-extrabold">{{ __('auth.register') }}</h1>
            <form method="POST" action="{{ route('register.store') }}" class="mt-4 space-y-4">
                @csrf
                <x-field :label="__('ui.yourName')" name="name"><input id="name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" class="input"></x-field>
                <x-field :label="__('auth.email')" name="email"><input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="191" autocomplete="email" class="input"></x-field>
                <x-field :label="__('auth.password_label')" name="password"><input id="password" name="password" type="password" required autocomplete="new-password" class="input"></x-field>
                <x-field :label="__('auth.confirm_password')" name="password_confirmation"><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input"></x-field>
                <x-button type="submit" full>{{ __('ui.createAccount') }}</x-button>
            </form>
            <p class="muted mt-4 text-center text-[12.5px]">{{ __('auth.have_account') }} <a href="{{ route('login', ['method' => 'email']) }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.sign_in') }}</a></p>
        </div>
    </div>
</x-layouts.app>
