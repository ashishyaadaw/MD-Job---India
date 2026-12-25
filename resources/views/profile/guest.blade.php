<x-layouts.app :title="__('ui.profileTitle')">
    <div class="animate-fade-up px-4 py-6">
        <div class="rounded-3xl border surface p-6 text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand-500/10 text-brand-600 dark:text-brand-300"><x-icon name="user" :size="30" /></span>
            <h1 class="mt-3 text-[18px] font-extrabold">{{ __('ui.profileTitle') }}</h1>
            <p class="muted mt-1 text-[13px]">{{ __('ui.guestProfileDesc') }}</p>
            <x-button class="mt-4" full :href="route('login')">{{ __('ui.signIn') }}</x-button>
        </div>
    </div>
</x-layouts.app>
