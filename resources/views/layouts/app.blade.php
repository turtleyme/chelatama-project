<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Chelatama')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-hidden bg-[#cbd7ea] text-[#2f3848] antialiased">
    @php
        $currentUser = Auth::user();
        $canOpen = fn ($permissions) => is_null($permissions) || $currentUser?->hasPermission($permissions);
        $navGroups = [
            [
                'label' => 'Workspace',
                'icon' => 'grid',
                'items' => [
                    ['label' => 'Beranda', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard'), 'icon' => 'grid', 'permissions' => null],
                ],
            ],
            [
                'label' => 'Proyek',
                'icon' => 'folder',
                'items' => [
                    ['label' => 'Daftar Proyek', 'route' => 'projects.index', 'active' => request()->routeIs('projects.index', 'projects.show', 'projects.edit'), 'icon' => 'folder', 'permissions' => 'projects.view'],
                    ['label' => 'Tambah Proyek', 'route' => 'projects.create', 'active' => request()->routeIs('projects.create'), 'icon' => 'plus', 'permissions' => 'projects.create'],
                    ['label' => 'Modal Proyek', 'route' => 'project-capitals.index', 'active' => request()->routeIs('project-capitals.*'), 'icon' => 'coins', 'permissions' => 'projects.view'],
                ],
            ],
            [
                'label' => 'Payment',
                'icon' => 'wallet',
                'items' => [
                    ['label' => 'Pembayaran', 'route' => 'payments.index', 'active' => request()->routeIs('payments.*') || request()->routeIs('projects.payments.*'), 'icon' => 'wallet', 'permissions' => 'payments.view'],
                ],
            ],
            [
                'label' => 'Master Data',
                'icon' => 'database',
                'items' => [
                    ['label' => 'Client', 'route' => 'clients.index', 'active' => request()->routeIs('clients.*'), 'icon' => 'users', 'permissions' => 'clients.view'],
                    ['label' => 'Project Manager', 'route' => 'project-managers.index', 'active' => request()->routeIs('project-managers.*'), 'icon' => 'briefcase', 'permissions' => 'project_managers.view'],
                    ['label' => 'Jenis Pekerjaan', 'route' => 'work-types.index', 'active' => request()->routeIs('work-types.*'), 'icon' => 'tags', 'permissions' => 'work_types.manage'],
                ],
            ],
            [
                'label' => 'Laporan & Akses',
                'icon' => 'report',
                'items' => [
                    ['label' => 'Laporan Bulanan', 'route' => 'reports.monthly', 'active' => request()->routeIs('reports.*'), 'icon' => 'report', 'permissions' => 'reports.view'],
                    ['label' => 'Hak Akses', 'route' => 'users.index', 'active' => request()->routeIs('users.*'), 'icon' => 'shield', 'permissions' => 'users.manage'],
                ],
            ],
        ];

        $navGroups = collect($navGroups)
            ->map(function ($group) use ($canOpen) {
                $group['items'] = array_values(array_filter($group['items'], fn ($item) => $canOpen($item['permissions'])));
                $group['active'] = collect($group['items'])->contains(fn ($item) => $item['active']);

                return $group;
            })
            ->filter(fn ($group) => count($group['items']) > 0)
            ->values();
    @endphp

    <div class="min-h-screen p-3 sm:p-6 lg:p-10">
        <div x-data="{ sidebarMinimized: false }" class="mx-auto flex min-h-[calc(100vh-5rem)] w-full max-w-7xl overflow-hidden rounded-[28px] bg-[#f7f9fe] shadow-2xl">
            <aside class="hidden shrink-0 bg-white text-[#6f7b8d] transition-all duration-300 lg:flex lg:flex-col"
                   :class="sidebarMinimized ? 'w-20' : 'w-72'">
                <div class="px-5 py-6">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-[#eef3ff] text-lg font-bold text-[#5f78dd]">C</span>
                        <span x-show="! sidebarMinimized" x-transition class="min-w-0">
                            <span class="block text-sm font-semibold text-[#2f3848]">Chelatama</span>
                            <span class="block text-xs font-medium text-zinc-400">Project Workspace</span>
                        </span>
                    </a>
                    <button type="button"
                            @click="sidebarMinimized = ! sidebarMinimized"
                            class="mt-5 grid h-10 w-10 place-items-center rounded-xl bg-[#f7f9fe] text-zinc-500 transition hover:bg-[#eef3ff] hover:text-[#5f78dd]"
                            :class="sidebarMinimized ? 'mx-auto' : 'ml-auto'"
                            :title="sidebarMinimized ? 'Buka sidebar' : 'Minimize sidebar'"
                            :aria-label="sidebarMinimized ? 'Buka sidebar' : 'Minimize sidebar'">
                        <svg class="h-4 w-4 transition" :class="{ 'rotate-180': sidebarMinimized }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                </div>

                <nav class="flex-1 space-y-3 overflow-y-auto px-4 pb-5">
                    @foreach($navGroups as $group)
                        <div x-data="{ open: {{ $group['active'] ? 'true' : 'false' }} }" class="rounded-2xl border border-zinc-100 bg-[#fbfcff] p-2">
                            <button type="button"
                                    @click="sidebarMinimized ? sidebarMinimized = false : open = ! open"
                                    title="{{ $group['label'] }}"
                                    aria-label="{{ $group['label'] }}"
                                    class="flex w-full items-center rounded-xl px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide transition hover:bg-white hover:text-[#5f78dd]"
                                    :class="sidebarMinimized ? 'justify-center' : 'justify-between'">
                                <span class="flex items-center gap-2">
                                    @include('layouts.partials.nav-icon', ['icon' => $group['icon'], 'class' => 'h-4 w-4'])
                                    <span x-show="! sidebarMinimized" x-transition>{{ $group['label'] }}</span>
                                </span>
                                <svg x-show="! sidebarMinimized" class="h-4 w-4 transition" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>

                            <div x-show="open && ! sidebarMinimized" x-transition class="mt-1 space-y-1">
                                @foreach($group['items'] as $item)
                                    <a href="{{ route($item['route']) }}"
                                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $item['active'] ? 'bg-[#5f78dd] text-white shadow-sm shadow-blue-100' : 'text-[#6f7b8d] hover:bg-white hover:text-[#5f78dd]' }}">
                                        @include('layouts.partials.nav-icon', ['icon' => $item['icon'], 'class' => 'h-4 w-4'])
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>

                <div class="border-t border-zinc-100 p-4">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-2xl px-3 py-3 transition hover:bg-[#eef3ff] hover:text-[#5f78dd]">
                        <span class="grid h-10 w-10 place-items-center overflow-hidden rounded-full bg-[#5f78dd] text-sm font-semibold text-white">
                            @if(Auth::user()->profile_photo_path)
                                <img src="{{ asset('storage/'.Auth::user()->profile_photo_path) }}" alt="{{ Auth::user()->name }}" class="h-full w-full object-cover">
                            @else
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            @endif
                        </span>
                        <span x-show="! sidebarMinimized" x-transition class="min-w-0">
                            <span class="block truncate text-sm font-semibold text-[#2f3848]">{{ Auth::user()->name }}</span>
                            <span class="block truncate text-xs text-zinc-400">{{ Auth::user()->roleLabel() }}</span>
                        </span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="mt-2">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-3 rounded-2xl px-3 py-3 text-sm font-semibold text-zinc-500 transition hover:bg-rose-50 hover:text-rose-700"
                                :class="sidebarMinimized ? 'justify-center' : ''"
                                title="Logout"
                                aria-label="Logout">
                            @include('layouts.partials.nav-icon', ['icon' => 'logout', 'class' => 'h-4 w-4'])
                            <span x-show="! sidebarMinimized" x-transition>Logout</span>
                        </button>
                    </form>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="bg-[#f7f9fe] px-4 py-4 lg:px-8">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-xs font-medium text-zinc-400">@yield('eyebrow', 'Workspace')</p>
                            <h1 class="mt-1 text-xl font-semibold text-[#2f3848]">@yield('page_title', trim($__env->yieldContent('title', 'Chelatama Perkasa')))</h1>
                        </div>

                        <div class="flex items-center justify-between gap-4 sm:justify-end">
                            <div class="hidden items-center gap-2 text-xs font-medium text-zinc-500 md:flex">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/><path d="M5 4h14a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/></svg>
                                {{ now()->translatedFormat('d F Y') }}
                            </div>
                            <div class="grid h-10 w-10 place-items-center overflow-hidden rounded-full bg-[#5f78dd] text-sm font-semibold text-white">
                                @if(Auth::user()->profile_photo_path)
                                    <img src="{{ asset('storage/'.Auth::user()->profile_photo_path) }}" alt="{{ Auth::user()->name }}" class="h-full w-full object-cover">
                                @else
                                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                @endif
                            </div>
                            <div class="hidden sm:block">
                                <div class="text-sm font-semibold text-[#2f3848]">{{ Auth::user()->name }}</div>
                                <div class="text-xs text-zinc-500">{{ Auth::user()->roleLabel() }}</div>
                            </div>
                        </div>
                    </div>

                    <nav class="mt-4 flex gap-2 overflow-x-auto text-xs lg:hidden">
                        @foreach($navGroups as $group)
                            <div x-data="{ open: {{ $group['active'] ? 'true' : 'false' }} }" class="shrink-0">
                                <button type="button"
                                        @click="open = ! open"
                                        class="inline-flex h-10 items-center gap-2 rounded-xl px-3 font-semibold {{ $group['active'] ? 'bg-[#5f78dd] text-white' : 'bg-white text-zinc-600' }}">
                                    {{ $group['label'] }}
                                    <svg class="h-3.5 w-3.5 transition" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div x-show="open" class="mt-2 min-w-48 rounded-2xl bg-white p-2 shadow-lg ring-1 ring-zinc-100">
                                    @foreach($group['items'] as $item)
                                        <a href="{{ route($item['route']) }}" class="block rounded-xl px-3 py-2 font-medium {{ $item['active'] ? 'bg-[#eef3ff] text-[#5f78dd]' : 'text-zinc-600 hover:bg-zinc-50' }}">
                                            {{ $item['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </nav>
                </header>

                <main id="main-content" class="flex-1 px-4 py-5 lg:px-8">
                    @if(isset($header))
                        <div class="mb-6">{{ $header }}</div>
                    @endif

                    @if(isset($slot))
                        {{ $slot }}
                    @else
                        @yield('content')
                    @endif
                </main>
            </div>
        </div>
    </div>
</body>
</html>
