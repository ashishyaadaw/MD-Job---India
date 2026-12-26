@php
    // A failed password attempt comes back here: keep the password form open.
    if ($errors->has('login') || $errors->has('email') || $errors->has('password')) {
        $mode = 'password';
    }
@endphp
<x-layouts.admin title="Staff sign-in">
    <div class="mx-auto mt-10 max-w-sm rounded-2xl border surface p-5">
        <h2 class="text-[16px] font-extrabold">Staff sign-in</h2>
        <p class="muted mt-1 text-[12.5px]">For MD Job India staff only. Attempts are rate-limited and audited.</p>

        @if ($otpEnabled)
            <div class="mt-4 grid grid-cols-2 gap-1 rounded-xl border p-1 text-[12.5px] font-semibold" role="tablist">
                <a href="{{ route('admin.login') }}" role="tab" @class(['rounded-lg px-3 py-1.5 text-center', 'bg-brand-600 text-white' => $mode === 'otp', 'muted' => $mode !== 'otp']) @if ($mode === 'otp') aria-selected="true" @endif>Mobile + code</a>
                <a href="{{ route('admin.login', ['method' => 'password']) }}" role="tab" @class(['rounded-lg px-3 py-1.5 text-center', 'bg-brand-600 text-white' => $mode === 'password', 'muted' => $mode !== 'password']) @if ($mode === 'password') aria-selected="true" @endif>Password</a>
            </div>
        @endif

        @if ($mode === 'otp')
            <form method="POST" action="{{ route('admin.login.otp.send') }}" class="mt-4 space-y-3">
                @csrf
                <x-field label="Mobile number" name="phone" hint="The number on your staff account. A one-time code is sent by SMS.">
                    <input id="phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel" placeholder="+91 98XXXXXXXX" class="input" autofocus>
                </x-field>
                <x-button type="submit" full>Send code</x-button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.login.store') }}" class="mt-4 space-y-3">
                @csrf
                <x-field label="Mobile number or email" name="login">
                    <input id="login" name="login" type="text" value="{{ old('login', old('email')) }}" required maxlength="191" autocomplete="username" class="input" autofocus>
                </x-field>
                <x-field label="Password" name="password"><input id="password" name="password" type="password" required autocomplete="current-password" class="input"></x-field>
                <x-button type="submit" full>Sign in</x-button>
            </form>
            @if ($otpEnabled)
                <p class="muted mt-3 text-[12px]">Forgot your password? Sign in with a code instead, then set a new password.</p>
            @endif
        @endif
    </div>
</x-layouts.admin>
