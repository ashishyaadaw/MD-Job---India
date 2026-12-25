@props(['show' => false])
@if ($show)
    <x-badge tone="demo" title="{{ __('ui.demoRecordNote') }}">{{ __('ui.sample') }}</x-badge>
@endif
