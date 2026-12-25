<x-layouts.admin :title="'User #'.$user->id">
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-2 rounded-2xl border surface p-4 text-[13px] lg:col-span-2">
            <p class="text-[16px] font-bold">{{ $user->name }} @if ($user->is_demo)<span class="text-[12px] text-violet-600">[sample]</span>@endif</p>
            <p>Type: <b>{{ $user->account_type ?? 'not onboarded' }}</b> · Status: <b>{{ $user->status }}</b>@if ($user->suspension_reason) — {{ $user->suspension_reason }}@endif</p>
            <p>Phone: {{ $user->maskedPhone() ?? '—' }} @if ($user->phone_verified_at)(verified)@endif · Email: {{ $user->email ?? '—' }} @if ($user->email_verified_at)(verified)@endif</p>
            <p>Joined {{ fmt_datetime($user->created_at) }} · Last sign-in {{ $user->last_login_at ? fmt_datetime($user->last_login_at) : '—' }}</p>
            @if ($user->employerProfile)
                @php $p = $user->employerProfile; @endphp
                <div class="mt-3 rounded-xl border p-3">
                    <p class="font-semibold">{{ $p->organization_name->get('en') }} <span class="muted">/ {{ $p->organization_name->get('hi') }}</span></p>
                    <p>Verification: <b>{{ $p->verification_status }}</b> · Self-declared licence: {{ $p->licence_number ?: '—' }} · Staff-confirmed licence: {{ $p->verified_licence_number ?: '—' }}</p>
                    @can('employers.verify')
                        <form method="POST" action="{{ route('admin.employers.status', $p) }}" class="mt-2 flex flex-wrap gap-2">
                            @csrf
                            <select name="status" class="input !w-40 !py-1.5">@foreach (['unverified', 'verified', 'rejected'] as $s)<option @selected($p->verification_status === $s)>{{ $s }}</option>@endforeach</select>
                            <input name="verified_licence_number" placeholder="Confirmed licence no. (optional)" class="input !w-56 !py-1.5">
                            <input name="note" required placeholder="Reason (required)" class="input !w-56 !py-1.5">
                            <x-button type="submit" variant="outline" class="!py-1.5">Set status</x-button>
                        </form>
                    @endcan
                </div>
            @endif
            <dl class="mt-3 grid grid-cols-4 gap-2">@foreach ($stats as $k => $v)<div class="rounded-xl border p-2"><dt class="muted text-[11px]">{{ $k }}</dt><dd class="font-bold">{{ $v }}</dd></div>@endforeach</dl>
        </div>
        <div class="space-y-3">
            @can('users.manage')
                @if ($user->status === 'active' && $user->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="space-y-2 rounded-2xl border surface p-4">
                        @csrf
                        <p class="font-semibold">Suspend account</p>
                        <input name="reason" required maxlength="500" placeholder="Reason (recorded)" class="input">
                        <x-button type="submit" variant="danger">Suspend & sign out</x-button>
                    </form>
                @elseif ($user->status === 'suspended')
                    <form method="POST" action="{{ route('admin.users.reactivate', $user) }}" class="space-y-2 rounded-2xl border surface p-4">
                        @csrf
                        <p class="font-semibold">Reactivate account</p>
                        <input name="reason" required maxlength="500" placeholder="Reason (recorded)" class="input">
                        <x-button type="submit">Reactivate</x-button>
                    </form>
                @endif
            @endcan
            <div class="rounded-2xl border surface p-4 text-[12.5px]">
                <p class="font-semibold">Moderation history</p>
                @forelse ($decisions as $d)
                    <p class="mt-1">{{ fmt_datetime($d->created_at) }} — <b>{{ $d->decision }}</b> by {{ $d->moderator?->name }}: {{ $d->reason }}</p>
                @empty
                    <p class="muted mt-1">None.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.admin>
