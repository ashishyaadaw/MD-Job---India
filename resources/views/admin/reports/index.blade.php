<x-layouts.admin title="Reports">
    <div class="flex gap-1.5">
        @foreach (['open', 'resolved', 'dismissed'] as $s)
            <x-chip :href="route('admin.reports.index', ['status' => $s])" :active="$status === $s">{{ ucfirst($s) }}</x-chip>
        @endforeach
    </div>
    <div class="space-y-2">
        @forelse ($reports as $r)
            @php $t = $r->reportable; @endphp
            <div class="rounded-2xl border surface p-3.5 text-[13px]">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge tone="danger">{{ str_replace('_', ' ', $r->reason) }}</x-badge>
                    <span class="font-semibold">
                        @if ($r->reportable_type === 'job' && $t)
                            @can('jobs.moderate')<a href="{{ route('admin.jobs.show', $t) }}" class="text-brand-600 dark:text-brand-300">Job {{ $t->reference }}</a>@else Job {{ $t->reference }} @endcan — {{ $t->title->get('en') }}
                        @elseif ($r->reportable_type === 'post' && $t)
                            @can('posts.moderate')<a href="{{ route('admin.posts.show', $t->id) }}" class="text-brand-600 dark:text-brand-300">Post #{{ $t->id }}</a>@else Post #{{ $t->id }} @endcan — {{ $t->role }}
                        @else
                            {{ $r->reportable_type }} #{{ $r->reportable_id }} (gone)
                        @endif
                    </span>
                    <span class="muted ml-auto">{{ fmt_datetime($r->created_at) }} · by {{ $r->reporter?->name }}</span>
                </div>
                @if ($r->details)<p class="mt-1.5">{{ $r->details }}</p>@endif
                @if ($r->status === 'open')
                    <form method="POST" action="{{ route('admin.reports.resolve', $r) }}" class="mt-2 flex flex-wrap gap-2">
                        @csrf
                        <input name="resolution_note" maxlength="1000" placeholder="Resolution note" class="input !w-72 !py-1.5">
                        <button name="status" value="resolved" class="rounded-lg bg-brand-600 px-3 py-1.5 font-semibold text-white">Resolve</button>
                        <button name="status" value="dismissed" class="rounded-lg border px-3 py-1.5 font-semibold">Dismiss</button>
                    </form>
                @else
                    <p class="muted mt-1.5">{{ ucfirst($r->status) }} by {{ $r->resolver?->name }} {{ fmt_datetime($r->resolved_at) }} {{ $r->resolution_note }}</p>
                @endif
            </div>
        @empty
            <p class="muted py-8 text-center text-[13px]">Nothing here.</p>
        @endforelse
    </div>
    {{ $reports->links() }}
</x-layouts.admin>
