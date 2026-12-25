<x-layouts.admin title="Audit log">
    <form method="GET" class="flex flex-wrap gap-2">
        <input name="action" value="{{ $action }}" placeholder="Action prefix (e.g. job., admin.login)" class="input !w-64 !py-1.5">
        <input name="actor" value="{{ $actor }}" placeholder="Actor user ID" class="input !w-36 !py-1.5">
        <x-button type="submit" variant="outline" class="!py-1.5">Filter</x-button>
    </form>
    <p class="muted text-[12px]">Append-only. Entries never contain passwords, codes, CV contents or private file paths.</p>
    <div class="overflow-x-auto rounded-2xl border surface">
        <table class="w-full text-left text-[12.5px]">
            <thead class="muted border-b text-[11px] uppercase"><tr><th class="px-3 py-2">When</th><th class="px-3 py-2">Actor</th><th class="px-3 py-2">Action</th><th class="px-3 py-2">Subject</th><th class="px-3 py-2">Details</th><th class="px-3 py-2">IP</th></tr></thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr class="border-b align-top last:border-0">
                        <td class="whitespace-nowrap px-3 py-2">{{ fmt_datetime($log->created_at) }}</td>
                        <td class="px-3 py-2">{{ $log->actor?->name ?? '—' }} @if ($log->actor_id)<span class="muted">#{{ $log->actor_id }}</span>@endif</td>
                        <td class="px-3 py-2 font-semibold">{{ $log->action }}</td>
                        <td class="px-3 py-2">{{ $log->subject_type }}{{ $log->subject_id ? '#'.$log->subject_id : '' }}</td>
                        <td class="max-w-md px-3 py-2"><code class="break-all text-[11.5px]">{{ $log->summary ? json_encode($log->summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '' }}</code></td>
                        <td class="px-3 py-2">{{ $log->ip_address }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</x-layouts.admin>
