<x-layouts.admin title="Staff sign-in">
    <div class="mx-auto mt-10 max-w-sm rounded-2xl border surface p-5">
        <h2 class="text-[16px] font-extrabold">Staff sign-in</h2>
        <p class="muted mt-1 text-[12.5px]">For MD Job India staff only. Attempts are rate-limited and audited.</p>
        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-4 space-y-3">
            @csrf
            <x-field label="Email" name="email"><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" class="input" autofocus></x-field>
            <x-field label="Password" name="password"><input id="password" name="password" type="password" required autocomplete="current-password" class="input"></x-field>
            <x-button type="submit" full>Sign in</x-button>
        </form>
    </div>
</x-layouts.admin>
