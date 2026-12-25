<x-layouts.admin title="Job listings">
    <div class="flex flex-wrap items-center gap-1.5">
        @foreach (\App\Models\JobListing::STATUSES as $s)
            <x-chip :href="route('admin.jobs.index', ['status' => $s])" :active="$status === $s">{{ ucfirst($s) }} ({{ $counts[$s] ?? 0 }})</x-chip>
        @endforeach
        <form method="GET" class="ml-auto flex gap-2"><input type="hidden" name="status" value="{{ $status }}"><input name="q" value="{{ $q }}" placeholder="Title, reference, city…" class="input !w-56 !py-1.5"><x-button type="submit" variant="outline" class="!py-1.5">Search</x-button></form>
    </div>
    <div class="overflow-x-auto rounded-2xl border surface">
        <table class="w-full text-left text-[13px]">
            <thead class="muted border-b text-[11px] uppercase"><tr><th class="px-3 py-2.5">Reference</th><th class="px-3 py-2.5">Title</th><th class="px-3 py-2.5">Employer</th><th class="px-3 py-2.5">Submitted</th><th class="px-3 py-2.5">Apps</th><th></th></tr></thead>
            <tbody>
                @forelse ($jobs as $job)
                    <tr class="border-b last:border-0">
                        <td class="px-3 py-2.5">{{ $job->reference }} @if ($job->is_demo)<span class="text-[11px] text-violet-600">[sample]</span>@endif</td>
                        <td class="px-3 py-2.5">{{ $job->title->get('en') }}<span class="muted block text-[12px]">{{ $job->category?->name->get('en') }} · {{ $job->city->get('en') }}</span></td>
                        <td class="px-3 py-2.5">{{ $job->employerName()->get('en') }} @if ($job->isVerifiedEmployer())<span class="text-emerald-600">✓</span>@endif</td>
                        <td class="px-3 py-2.5">{{ $job->submitted_at ? fmt_datetime($job->submitted_at) : '—' }}</td>
                        <td class="px-3 py-2.5">{{ $job->applications_count }}</td>
                        <td class="px-3 py-2.5 text-right"><a href="{{ route('admin.jobs.show', $job) }}" class="font-semibold text-brand-600 dark:text-brand-300">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted px-3 py-8 text-center">Nothing here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $jobs->links() }}
</x-layouts.admin>
