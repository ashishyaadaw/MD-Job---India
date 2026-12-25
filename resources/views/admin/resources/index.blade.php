<x-layouts.admin :title="$title">
    <div class="flex flex-wrap items-center gap-2">
        @if ($searchable)
            <form method="GET" class="flex gap-2">
                <input name="q" value="{{ $q }}" placeholder="Search…" class="input !py-1.5 text-[13px]">
                <x-button type="submit" variant="outline" class="!py-1.5">Search</x-button>
            </form>
        @endif
        <x-button :href="route($prefix.'.create')" class="ml-auto !py-1.5"><x-icon name="plus" :size="15" /> New</x-button>
    </div>
    <div class="overflow-x-auto rounded-2xl border surface">
        <table class="w-full text-left text-[13px]">
            <thead class="muted border-b text-[11px] uppercase tracking-wide">
                <tr>
                    @foreach (array_keys($columns) as $label)<th class="px-3 py-2.5 font-bold">{{ $label }}</th>@endforeach
                    <th class="px-3 py-2.5"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $record)
                    <tr class="border-b last:border-0">
                        {{-- Renderers escape their own output with e(); only fixed markup is added. --}}
                        @foreach ($columns as $render)<td class="px-3 py-2.5">{!! $render($record) !!}</td>@endforeach
                        <td class="whitespace-nowrap px-3 py-2.5 text-right">
                            <a href="{{ route($prefix.'.edit', $record->getKey()) }}" class="font-semibold text-brand-600 dark:text-brand-300">Edit</a>
                            @if ($deletable)
                                <form method="POST" action="{{ route($prefix.'.destroy', $record->getKey()) }}" class="inline" onsubmit="return confirm('Delete this record?')">
                                    @csrf @method('DELETE')
                                    <button class="ml-2 font-semibold text-red-600">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + 1 }}" class="muted px-3 py-8 text-center">No records.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $records->links() }}
</x-layouts.admin>
