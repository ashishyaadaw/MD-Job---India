<x-layouts.admin title="Staff">
    <div class="flex"><x-button :href="route('admin.staff.create')" class="ml-auto !py-1.5"><x-icon name="plus" :size="15" /> New staff member</x-button></div>
    <div class="overflow-x-auto rounded-2xl border surface">
        <table class="w-full text-left text-[13px]">
            <thead class="muted border-b text-[11px] uppercase"><tr><th class="px-3 py-2.5">Name</th><th class="px-3 py-2.5">Email / mobile</th><th class="px-3 py-2.5">Roles</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Last sign-in</th><th></th></tr></thead>
            <tbody>
                @foreach ($staff as $s)
                    <tr class="border-b last:border-0">
                        <td class="px-3 py-2.5">{{ $s->name }} @if ($s->must_change_password)<span class="text-[11px] text-saffron-600">(must change password)</span>@endif</td>
                        <td class="px-3 py-2.5">{{ $s->email ?? "—" }}@if ($s->phone)<span class="muted block text-[12px]">{{ $s->phone }}</span>@endif</td>
                        <td class="px-3 py-2.5">{{ $s->roles->pluck('label')->implode(', ') }}</td>
                        <td class="px-3 py-2.5">{{ $s->status }}</td>
                        <td class="px-3 py-2.5">{{ $s->last_login_at ? fmt_datetime($s->last_login_at) : '—' }}</td>
                        <td class="px-3 py-2.5 text-right"><a href="{{ route('admin.staff.edit', $s) }}" class="font-semibold text-brand-600 dark:text-brand-300">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.admin>
