<x-layouts.admin title="Enter sign-in code">
    <div class="mx-auto mt-10 max-w-sm rounded-2xl border surface p-5">
        <h2 class="text-[16px] font-extrabold">Enter sign-in code</h2>
        <p class="muted mt-1 text-[12.5px]">Code requested for {{ $maskedPhone }}.</p>
        <form method="POST" action="{{ route('admin.login.otp.check') }}" class="mt-4 space-y-3">
            @csrf
            <x-field label="Code" name="code">
                <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" maxlength="{{ config('mdjob.otp.length') }}" required
                       class="input text-center text-[20px] font-bold tracking-[0.5em]" autofocus>
            </x-field>
            <x-button type="submit" full>Verify &amp; sign in</x-button>
        </form>
        <div class="mt-4 flex items-center justify-between text-[12.5px]">
            <a href="{{ route('admin.login') }}" class="font-semibold text-brand-600 dark:text-brand-300">Use another number</a>
            <form method="POST" action="{{ route('admin.login.otp.send') }}" x-data="countdown({{ $cooldown }})">
                @csrf
                <input type="hidden" name="phone" value="{{ session('admin_otp_phone') }}">
                <button type="submit" x-bind:disabled="left > 0" class="font-semibold text-brand-600 disabled:opacity-50 dark:text-brand-300">
                    <span x-show="left === 0">Resend code</span>
                    <span x-show="left > 0" x-text="'Resend in ' + left + 's'"></span>
                </button>
            </form>
        </div>
        <p class="mt-3"><a href="{{ route('admin.login', ['method' => 'password']) }}" class="text-[12.5px] font-semibold text-brand-600 dark:text-brand-300">Use password instead</a></p>
    </div>
</x-layouts.admin>
