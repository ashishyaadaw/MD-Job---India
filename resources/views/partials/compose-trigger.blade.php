{{--
    "Create post" entry point. Employers go straight to the composer; guests are
    asked to sign in (the intent is remembered server-side); signed-in seekers
    land on the Post page, which explains the employer-only rule.
--}}
@php
    $user = auth()->user();
    $variant = $variant ?? 'rail';
    $classes = match ($variant) {
        'fab' => 'grid h-14 w-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-600/30 transition active:scale-95',
        'hero' => 'mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-[13.5px] font-bold text-brand-800 transition hover:bg-white/90',
        'button' => 'inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-[14px] font-semibold text-white shadow-sm transition hover:bg-brand-700',
        default => 'mx-2 flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-[13.5px] font-bold text-white shadow-sm transition hover:bg-brand-700',
    };
    $iconSize = $variant === 'fab' ? 26 : 17;
    $label = $label ?? __('ui.createPost');
@endphp
@if (! $user)
    <form method="POST" action="{{ route('intent.store') }}">
        @csrf
        <input type="hidden" name="type" value="compose_post">
        <button type="submit" class="{{ $classes }}" aria-label="{{ __('ui.createPost') }}">
            <x-icon name="plus" :size="$iconSize" /> @if ($variant !== 'fab') {{ $label }} @endif
        </button>
    </form>
@elseif ($user->can('create', \App\Models\Post::class))
    <a href="{{ route('employer.posts.create') }}" class="{{ $classes }}" aria-label="{{ __('ui.createPost') }}">
        <x-icon name="plus" :size="$iconSize" /> @if ($variant !== 'fab') {{ $label }} @endif
    </a>
@else
    <a href="{{ route('post.index') }}" class="{{ $classes }}" aria-label="{{ __('ui.createPost') }}">
        <x-icon name="plus" :size="$iconSize" /> @if ($variant !== 'fab') {{ $label }} @endif
    </a>
@endif
