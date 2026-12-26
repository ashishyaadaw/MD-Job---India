<x-layouts.admin title="Change password">
    <div class="max-w-md rounded-2xl border surface p-5">
        @if ($forced)
            <x-alert tone="saffron">You must set a new password before using the admin area.</x-alert>
        @endif
        @if (! $needsCurrent)
            <p class="muted text-[12.5px]">You signed in with a code a few minutes ago, so your current password is not needed.</p>
        @endif
        <form method="POST" action="{{ route('admin.password.update') }}" class="mt-3 space-y-3">
            @csrf @method('PUT')
            @if ($needsCurrent)
                <x-field label="Current (or temporary) password" name="current_password"><input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input"></x-field>
            @endif
            <x-field label="New password" name="password" hint="At least 12 characters with upper and lower case letters, a number and a symbol."><input id="password" name="password" type="password" required autocomplete="new-password" class="input"></x-field>
            <x-field label="Confirm new password" name="password_confirmation"><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input"></x-field>
            <x-button type="submit">Update password</x-button>
        </form>
    </div>
</x-layouts.admin>
