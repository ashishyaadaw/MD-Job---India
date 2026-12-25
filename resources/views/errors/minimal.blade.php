<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ __('ui.appName') }}</title>
    <link rel="icon" href="{{ asset('logo.svg') }}" type="image/svg+xml">
    <script>try{if(localStorage.getItem('mdjob-theme')==='dark'){document.documentElement.classList.add('dark')}}catch(e){}</script>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="antialiased page-bg">
    <main class="mx-auto flex min-h-dvh max-w-md flex-col items-center justify-center px-6 text-center">
        <img src="{{ asset('logo.svg') }}" alt="" width="56" height="56">
        <p class="mt-6 text-[44px] font-black text-brand-600">@yield('code')</p>
        <h1 class="mt-1 text-[18px] font-extrabold">@yield('title')</h1>
        <p class="muted mt-2 text-[13.5px]">@yield('message')</p>
        <a href="{{ url('/') }}" class="mt-6 rounded-xl bg-brand-600 px-5 py-2.5 text-[14px] font-semibold text-white">{{ __('ui.goHome') }}</a>
    </main>
</body>
</html>
