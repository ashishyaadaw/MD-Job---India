<div class="contents">
    @if ($variant === 'button')
        <button type="button" wire:click="toggle" wire:loading.attr="disabled" aria-pressed="{{ $saved ? 'true' : 'false' }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border surface px-4 py-2.5 text-[14px] font-semibold transition hover:border-brand-500 disabled:opacity-60">
            <x-icon :name="$saved ? 'bookmark-filled' : 'bookmark'" :size="16" class="{{ $saved ? 'text-brand-600 dark:text-brand-300' : '' }}" />
            {{ $saved ? __('ui.saved') : __('ui.save') }}
        </button>
    @else
        <button type="button" wire:click="toggle" wire:loading.attr="disabled" aria-label="{{ __('ui.save') }}" aria-pressed="{{ $saved ? 'true' : 'false' }}"
                class="-mr-1 rounded-full p-2 transition hover:bg-black/5 disabled:opacity-60 dark:hover:bg-white/10 {{ $saved ? 'text-brand-600 dark:text-brand-300' : 'muted' }}">
            <x-icon :name="$saved ? 'bookmark-filled' : 'bookmark'" :size="17" />
        </button>
    @endif
</div>
