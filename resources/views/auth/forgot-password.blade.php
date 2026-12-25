<x-layouts.app :title="__('auth.reset_title')">
    <div class="animate-fade-up px-4 py-6">
        <div class="rounded-3xl border surface p-5">
            <h1 class="text-[18px] font-extrabold">{{ __('auth.reset_title') }}</h1>
            @if ($available)
                <p class="muted mt-1 text-[13px]">{{ __('auth.reset_intro') }}</p>
                <form method="POST" action="{{ route('password.email') }}" class="mt-4 space-y-4">
                    @csrf
                    <x-field :label="__('auth.email')" name="email"><input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="191" class="input"></x-field>
                    <x-button type="submit" full>{{ __('auth.reset_send') }}</x-button>
                </form>
            @else
                <x-alert tone="danger" class="mt-4">{{ __('auth.reset_unavailable') }}</x-alert>
            @endif
        </div>
    </div>
</x-layouts.app>
