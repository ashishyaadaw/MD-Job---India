<x-layouts.admin title="Users">
    <form method="GET" class="flex flex-wrap gap-2">
        <input name="q" value="{{ $q }}" placeholder="Name, exact email, or phone digits" class="input !w-72 !py-1.5 text-[13px]">
        <select name="type" class="input !w-40 !py-1.5 text-[13px]"><option value="">All types</option>@foreach (['seeker', 'employer', 'staff'] as $t)<option @selected($type === $t)>{{ $t }}</option>@endforeach</select>
        <select name="status" class="input !w-40 !py-1.5 text-[13px]"><option value="">All statuses</option>@foreach (['active', 'suspended', 'deactivated'] as $s)<option @selected($status === $s)>{{ $s }}</option>@endforeach</select>
        <x-button type="submit" variant="outline" class="!py-1.5">Filter</x-button>
    </form>
    <div class="overflow-x-auto rounded-2xl border surface">
        <table class="w-full text-left text-[13px]">
            <thead class="muted border-b text-[11px] uppercase"><tr><th class="px-3 py-2.5">ID</th><th class="px-3 py-2.5">Name</th><th class="px-3 py-2.5">Type</th><th class="px-3 py-2.5">Contact</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Joined</th></tr></thead>
            <tbody>
                @foreach ($users as $u)
                    <tr class="border-b last:border-0">
                        <td class="px-3 py-2.5">{{ $u->id }}</td>
                        <td class="px-3 py-2.5"><a href="{{ route('admin.users.show', $u) }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ $u->name ?: '—' }}</a>
                            @if ($u->employerProfile)<span class="muted block text-[12px]">{{ $u->employerProfile->organization_name->get('en') }} · {{ $u->employerProfile->verification_status }}</span>@endif
                            @if ($u->is_demo)<span class="text-[11px] text-violet-600">[sample]</span>@endif</td>
                        <td class="px-3 py-2.5">{{ $u->account_type ?? 'new' }}</td>
                        <td class="px-3 py-2.5">{{ $u->maskedPhone() ?? '' }} {{ $u->email }}</td>
                        <td class="px-3 py-2.5"><x-badge :tone="$u->status === 'active' ? 'success' : 'danger'">{{ $u->status }}</x-badge></td>
                        <td class="px-3 py-2.5">{{ fmt_date($u->created_at) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</x-layouts.admin>
