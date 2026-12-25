{{-- Server flash messages and Livewire "toast" events share one live region. --}}
<div role="status" aria-live="polite" class="pointer-events-none fixed inset-x-0 bottom-24 z-[60] flex justify-center px-4 lg:bottom-8"
     x-data x-init="@if (session('status')) $store.toast.show(@js(session('status'))) @endif">
    <div x-show="$store.toast.visible" x-transition.opacity x-cloak
         class="flex items-center gap-2 rounded-full bg-[var(--text)] px-4 py-2.5 text-[13px] font-semibold text-[var(--bg-elevated)] shadow-xl">
        <x-icon name="check" :size="15" :stroke="3" />
        <span x-text="$store.toast.text"></span>
    </div>
</div>
