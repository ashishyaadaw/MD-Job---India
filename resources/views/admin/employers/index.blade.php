<x-layouts.admin title="Employer verification">
    <div class="flex gap-1.5">
        @foreach (['pending', 'approved', 'rejected'] as $s)
            <x-chip :href="route('admin.employers.index', ['status' => $s])" :active="$status === $s">{{ ucfirst($s) }}</x-chip>
        @endforeach
    </div>
    <div class="overflow-x-auto rounded-2xl border surface">
        <table class="w-full text-left text-[13px]">
            <thead class="muted border-b text-[11px] uppercase"><tr><th class="px-3 py-2.5">Submitted</th><th class="px-3 py-2.5">Organisation</th><th class="px-3 py-2.5">Licence / registration (self-declared)</th><th class="px-3 py-2.5">Document</th><th></th></tr></thead>
            <tbody>
                @forelse ($submissions as $s)
                    <tr class="border-b last:border-0">
                        <td class="px-3 py-2.5">{{ fmt_datetime($s->created_at) }}</td>
                        <td class="px-3 py-2.5">{{ $s->employerProfile?->organization_name->get('en') }}<span class="muted block text-[12px]">{{ $s->employerProfile?->user?->name }}</span></td>
                        <td class="px-3 py-2.5">{{ $s->licence_number ?: '—' }} / {{ $s->registration_number ?: '—' }}</td>
                        <td class="px-3 py-2.5">{{ $s->document_path ? 'Yes' : 'No' }}</td>
                        <td class="px-3 py-2.5 text-right"><a href="{{ route('admin.employers.show', $s) }}" class="font-semibold text-brand-600 dark:text-brand-300">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted px-3 py-8 text-center">Nothing here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $submissions->links() }}

    <h2 class="pt-4 text-[15px] font-bold">Employer profiles</h2>
    <form method="GET" class="flex gap-2"><input type="hidden" name="status" value="{{ $status }}"><input name="q" value="{{ request('q') }}" placeholder="Organisation or handle" class="input !w-64 !py-1.5"><x-button type="submit" variant="outline" class="!py-1.5">Search</x-button></form>
    <div class="overflow-x-auto rounded-2xl border surface">
        <table class="w-full text-left text-[13px]">
            <tbody>
                @foreach ($profiles as $p)
                    <tr class="border-b last:border-0">
                        <td class="px-3 py-2">{{ $p->organization_name->get('en') }}</td>
                        <td class="px-3 py-2">{{ $p->verification_status }}</td>
                        <td class="px-3 py-2 text-right">@can('users.view')<a href="{{ route('admin.users.show', $p->user_id) }}" class="font-semibold text-brand-600 dark:text-brand-300">Account</a>@endcan</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.admin>
