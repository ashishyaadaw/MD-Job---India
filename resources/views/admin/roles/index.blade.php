<x-layouts.admin title="Roles & permissions">
    <p class="muted text-[12.5px]">The super-admin role always has every permission. Staff and settings management are reserved for super-admins.</p>
    <div class="grid gap-3 lg:grid-cols-2">
        @foreach ($roles as $role)
            <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="space-y-2 rounded-2xl border surface p-4 text-[13px]">
                @csrf @method('PUT')
                <p class="font-bold">{{ $role->label }} <span class="muted font-normal">({{ $role->users_count }} member{{ $role->users_count === 1 ? '' : 's' }})</span></p>
                <p class="muted text-[12px]">{{ $role->description }}</p>
                @if ($role->name === \App\Models\Role::SUPER_ADMIN)
                    <p>All permissions.</p>
                @else
                    <div class="grid gap-1 sm:grid-cols-2">
                        @foreach ($permissions as $perm)
                            @continue(in_array($perm->name, $superOnly))
                            <label class="flex items-center gap-2"><input type="checkbox" name="permissions[]" value="{{ $perm->name }}" @checked($role->permissions->contains('id', $perm->id))> {{ $perm->label }}</label>
                        @endforeach
                    </div>
                    <x-button type="submit" variant="outline" class="!py-1.5">Save</x-button>
                @endif
            </form>
        @endforeach
    </div>
</x-layouts.admin>
