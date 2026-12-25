@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
    <meta name="theme-color" content="#c81e24">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · '.__('ui.appName') : __('ui.appName').' — '.__('ui.tagline') }}</title>
    <meta name="description" content="{{ $description ?? __('ui.tagline') }}">
    <link rel="icon" href="{{ asset('logo.svg') }}" type="image/svg+xml">
    {{-- Theme is a harmless local preference; apply it before paint to avoid a flash. --}}
    <script>try{if(localStorage.getItem('mdjob-theme')==='dark'){document.documentElement.classList.add('dark')}}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="antialiased">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[70] focus:rounded-xl focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

<div x-data="{ drawer: false }" x-on:keydown.escape.window="drawer = false" class="mx-auto flex min-h-dvh max-w-[1240px] gap-6 px-0 lg:px-5">
    @include('partials.side-rail')

    <main id="main" class="relative min-h-dvh w-full flex-1 border-x page-bg lg:max-w-[620px]">
        @include('partials.top-bar')

        @if ($shell['hasDemo'])
            <div class="border-b border-violet-500/25 bg-violet-500/8 px-4 py-2 text-[11.5px] leading-snug text-violet-800 dark:text-violet-200" role="note">
                {{ __('ui.demoBanner') }}
            </div>
        @endif

        @if ($errors->has('account'))
            <div class="px-4 pt-3"><x-alert tone="danger">{{ $errors->first('account') }}</x-alert></div>
        @endif

        <div class="pb-28 lg:pb-8">
            {{ $slot }}
        </div>

        @include('partials.bottom-tabs')
    </main>

    @include('partials.right-rail')
    @include('partials.drawer')
</div>

@include('partials.toast')
@livewireScriptConfig
</body>
</html>
