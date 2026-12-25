<x-layouts.app :title="__('auth.verify_email_title')">
    <div class="animate-fade-up px-4 py-6">
        <div class="rounded-3xl border surface p-5">
            <h1 class="text-[18px] font-extrabold">{{ __('auth.verify_email_title') }}</h1>
            <p class="muted mt-1 text-[13px]">{{ __('auth.verify_email_body', ['email' => $email]) }}</p>
            <form method="POST" action="{{ route('verification.send') }}" class="mt-4">
                @csrf
                <x-button type="submit" variant="outline" full>{{ __('auth.verify_email_resend') }}</x-button>
            </form>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <x-button type="submit" variant="ghost" full>{{ __('ui.signOut') }}</x-button>
            </form>
        </div>
    </div>
</x-layouts.app>
