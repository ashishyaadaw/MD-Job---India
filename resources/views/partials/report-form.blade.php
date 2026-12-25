{{-- Report a listing or post. Requires sign-in; handled by ReportController with rate limiting. --}}
@auth
    <details class="group rounded-2xl border px-3.5 py-2.5">
        <summary class="flex items-center gap-2 text-[12.5px] font-semibold muted">
            <x-icon name="flag" :size="14" /> {{ __('ui.report') }}
        </summary>
        <form method="POST" action="{{ route('reports.store') }}" class="mt-3 space-y-3">
            @csrf
            <input type="hidden" name="type" value="{{ $type }}">
            <input type="hidden" name="id" value="{{ $id }}">
            <x-field :label="__('ui.reportReason')" name="reason" for="report-reason-{{ $type }}-{{ $id }}">
                <select id="report-reason-{{ $type }}-{{ $id }}" name="reason" required class="input">
                    @foreach (\App\Models\Report::REASONS as $reason)
                        <option value="{{ $reason }}">{{ __('ui.reason_'.$reason) }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field :label="__('ui.reportDetails')" name="details" for="report-details-{{ $type }}-{{ $id }}">
                <textarea id="report-details-{{ $type }}-{{ $id }}" name="details" rows="2" maxlength="1000" class="input"></textarea>
            </x-field>
            <x-button type="submit" variant="outline">{{ __('ui.submit') }}</x-button>
        </form>
    </details>
@endauth
