@props(['title' => 'Admin'])
@php
    $user = auth()->user();
    $nav = [
        ['Dashboard', 'admin.dashboard', null, 'chart'],
        ['Users', 'admin.users.index', 'users.view', 'users'],
        ['Employer verification', 'admin.employers.index', 'employers.verify', 'shield'],
        ['Job listings', 'admin.jobs.index', 'jobs.moderate', 'briefcase'],
        ['Posts', 'admin.posts.index', 'posts.moderate', 'image'],
        ['Reports', 'admin.reports.index', 'reports.manage', 'flag'],
        ['Applications', 'admin.applications.index', 'applications.view', 'inbox'],
        ['Verifier records', 'admin.verification-records.index', 'verification.manage', 'check'],
        ['Licensed agencies', 'admin.agencies.index', 'directory.manage', 'building'],
        ['Job centres', 'admin.centres.index', 'directory.manage', 'pin'],
        ['Govt vacancies', 'admin.govt-vacancies.index', 'govt.manage', 'bank'],
        ['Categories', 'admin.categories.index', 'content.manage', 'grid'],
        ['Featured slides', 'admin.slides.index', 'content.manage', 'sparkle'],
        ['Staff', 'admin.staff.index', 'staff.manage', 'user'],
        ['Roles', 'admin.roles.index', 'staff.manage', 'lock'],
        ['Settings', 'admin.settings.edit', 'settings.manage', 'settings'],
        ['Audit log', 'admin.audit.index', 'audit.view', 'list'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · MD Job India Admin</title>
    <link rel="icon" href="{{ asset('logo.svg') }}" type="image/svg+xml">
    <script>try{if(localStorage.getItem('mdjob-theme')==='dark'){document.documentElement.classList.add('dark')}}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased page-bg">
<div class="flex min-h-dvh" x-data="{ nav: false }">
    @auth
        <aside class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full overflow-y-auto border-r surface p-3 transition lg:static lg:translate-x-0" x-bind:class="nav && '!translate-x-0'">
            <a href="{{ route('admin.dashboard') }}" class="mb-4 flex items-center gap-2 px-2 py-1">
                <x-logo :size="28" />
                <span class="text-[14px] font-extrabold">MD Job India <span class="muted font-semibold">Admin</span></span>
            </a>
            <nav class="space-y-0.5 text-[13px]">
                @foreach ($nav as [$label, $route, $perm, $icon])
                    @if (! $perm || $user->can($perm))
                        @php $active = request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.').'.*') || request()->routeIs($route); @endphp
                        <a href="{{ route($route) }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ $active ? 'bg-brand-600 text-white' : 'hover:bg-black/5 dark:hover:bg-white/10' }}">
                            <x-icon :name="$icon" :size="16" /> {{ $label }}
                        </a>
                    @endif
                @endforeach
            </nav>
        </aside>
    @endauth
    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-30 flex items-center gap-3 border-b surface px-4 py-2.5">
            @auth
                <button type="button" class="rounded-lg p-1.5 lg:hidden" x-on:click="nav = ! nav" aria-label="Menu"><x-icon name="menu" :size="20" /></button>
            @endauth
            <h1 class="truncate text-[15px] font-bold">{{ $title }}</h1>
            <div class="ml-auto flex items-center gap-2 text-[12.5px]">
                <button type="button" x-data x-on:click="$store.theme.toggle()" class="rounded-lg border px-2 py-1" aria-label="Toggle theme"><x-icon name="moon" :size="15" /></button>
                @auth
                    <span class="muted hidden sm:inline">{{ $user->name }} · {{ $user->roles->pluck('name')->implode(', ') }}</span>
                    <a href="{{ route('admin.password.edit') }}" class="rounded-lg border px-2.5 py-1 font-semibold">Password</a>
                    <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="rounded-lg border px-2.5 py-1 font-semibold">Sign out</button></form>
                @endauth
            </div>
        </header>
        <main class="mx-auto max-w-6xl space-y-4 p-4">
            @if (session('status'))
                <x-alert tone="success" icon="check">{{ session('status') }}</x-alert>
            @endif
            @if ($errors->any())
                <x-alert tone="danger">
                    <ul class="list-disc pl-4">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </x-alert>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
