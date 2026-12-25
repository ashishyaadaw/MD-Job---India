<x-layouts.admin title="Applications">
    <form method="GET" class="flex flex-wrap gap-2">
        <input name="job" value="{{ $ref }}" placeholder="Job reference (MDJ-…)" class="input !w-56 !py-1.5">
        <select name="status" class="input !w-44 !py-1.5"><option value="">All statuses</option>@foreach (\App\Models\Application::STATUSES as $s)<option @selected($status === $s)>{{ $s }}</option>@endforeach</select>
        <x-button type="submit" variant="outline" class="!py-1.5">Filter</x-button>
    </form>
    <p class="muted text-[12px]">Privacy-limited view: no CVs, cover notes or applicant contact details are shown here.</p>
    <div class="overflow-x-auto rounded-2xl border surface">
        <table class="w-full text-left text-[13px]">
            <thead class="muted border-b text-[11px] uppercase"><tr><th class="px-3 py-2.5">#</th><th class="px-3 py-2.5">Job</th><th class="px-3 py-2.5">Applicant</th><th class="px-3 py-2.5">Type</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Submitted</th></tr></thead>
            <tbody>
                @forelse ($applications as $a)
                    <tr class="border-b last:border-0">
                        <td class="px-3 py-2.5"><a href="{{ route('admin.applications.show', $a) }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ $a->id }}</a></td>
                        <td class="px-3 py-2.5">{{ $a->jobListing?->reference }} — {{ $a->jobListing?->title->get('en') }}</td>
                        <td class="px-3 py-2.5">{{ $a->applicant?->name }}</td>
                        <td class="px-3 py-2.5">{{ $a->type }}</td>
                        <td class="px-3 py-2.5">{{ $a->status }}</td>
                        <td class="px-3 py-2.5">{{ fmt_datetime($a->submitted_at) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted px-3 py-8 text-center">Nothing here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $applications->links() }}
</x-layouts.admin>
