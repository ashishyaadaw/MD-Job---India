<x-layouts.admin title="Posts">
    <div class="flex gap-1.5">
        @foreach (['pending', 'published', 'rejected', 'removed'] as $s)
            <x-chip :href="route('admin.posts.index', ['status' => $s])" :active="$status === $s">{{ ucfirst($s) }}</x-chip>
        @endforeach
    </div>
    <div class="overflow-x-auto rounded-2xl border surface">
        <table class="w-full text-left text-[13px]">
            <thead class="muted border-b text-[11px] uppercase"><tr><th class="px-3 py-2.5">#</th><th class="px-3 py-2.5">Role</th><th class="px-3 py-2.5">Employer</th><th class="px-3 py-2.5">Kind</th><th class="px-3 py-2.5">Created</th><th></th></tr></thead>
            <tbody>
                @forelse ($posts as $p)
                    <tr class="border-b last:border-0">
                        <td class="px-3 py-2.5">{{ $p->id }} @if ($p->is_demo)<span class="text-[11px] text-violet-600">[sample]</span>@endif</td>
                        <td class="px-3 py-2.5">{{ $p->role }}</td>
                        <td class="px-3 py-2.5">{{ $p->author?->employerProfile?->organization_name?->get('en') ?? $p->author?->name }}</td>
                        <td class="px-3 py-2.5">{{ $p->kind }}</td>
                        <td class="px-3 py-2.5">{{ fmt_datetime($p->created_at) }}</td>
                        <td class="px-3 py-2.5 text-right"><a href="{{ route('admin.posts.show', $p->id) }}" class="font-semibold text-brand-600 dark:text-brand-300">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted px-3 py-8 text-center">Nothing here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $posts->links() }}
</x-layouts.admin>
