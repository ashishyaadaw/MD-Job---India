<x-layouts.admin title="Dashboard">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($queues as [$label, $count, $route, $params])
            <a href="{{ route($route, $params) }}" class="rounded-2xl border surface p-4 transition hover:border-brand-400">
                <p class="muted text-[11px] font-bold uppercase">{{ $label }}</p>
                <p class="mt-1 text-[26px] font-black {{ $count ? 'text-saffron-600' : '' }}">{{ number_format($count) }}</p>
            </a>
        @endforeach
    </div>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($totals as $label => $count)
            <div class="rounded-2xl border surface p-4">
                <p class="muted text-[11px] font-bold uppercase">{{ $label }}</p>
                <p class="mt-1 text-[22px] font-black">{{ number_format($count) }}</p>
            </div>
        @endforeach
    </div>
</x-layouts.admin>
