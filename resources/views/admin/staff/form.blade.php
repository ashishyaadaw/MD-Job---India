<x-layouts.admin :title="$member->exists ? 'Edit staff member' : 'New staff member'">
    @if (session('temporary_password'))
        <x-alert tone="saffron" icon="lock">
            Temporary password (shown once — share it through a secure channel; it must be changed at first sign-in):
            <code class="mt-1 block select-all rounded bg-black/10 px-2 py-1 font-mono text-[14px] dark:bg-white/10">{{ session('temporary_password') }}</code>
        </x-alert>
    @endif
    <form method="POST" action="{{ $member->exists ? route('admin.staff.update', $member) : route('admin.staff.store') }}" class="max-w-xl space-y-3 rounded-2xl border surface p-4 text-[13px]">
        @csrf
        @if ($member->exists) @method('PUT') @endif
        <x-field label="Name" name="name"><input id="name" name="name" value="{{ old('name', $member->name) }}" required maxlength="120" class="input"></x-field>
        @if ($member->exists)
            <p>Email: <b>{{ $member->email ?? '—' }}</b></p>
            <x-field label="Mobile number" name="phone" hint="Used for SMS code sign-in. Changing it requires a fresh code sign-in to verify the new number.">
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $member->phone) }}" maxlength="20" class="input" @if (! $member->email) required @endif>
            </x-field>
            <x-field label="Status" name="status"><select id="status" name="status" class="input">@foreach (['active', 'suspended'] as $s)<option @selected(old('status', $member->status) === $s)>{{ $s }}</option>@endforeach</select></x-field>
            <label class="flex items-center gap-2"><input type="checkbox" name="reset_password" value="1"> Issue a new temporary password (signs the member out)</label>
        @else
            <x-field label="Work email" name="email" hint="Email, mobile number, or both."><input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="191" class="input"></x-field>
            <x-field label="Mobile number" name="phone" hint="Lets the member sign in with an SMS code."><input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="20" placeholder="+91 98XXXXXXXX" class="input"></x-field>
        @endif
        <fieldset>
            <legend class="muted mb-1.5 text-[12px] font-semibold uppercase">Roles</legend>
            @foreach ($roles as $role)
                <label class="flex items-start gap-2 py-1">
                    <input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, old('roles', $assigned))) class="mt-0.5">
                    <span><b>{{ $role->label }}</b><span class="muted block text-[12px]">{{ $role->description }}</span></span>
                </label>
            @endforeach
        </fieldset>
        <x-button type="submit">Save</x-button>
    </form>
</x-layouts.admin>
