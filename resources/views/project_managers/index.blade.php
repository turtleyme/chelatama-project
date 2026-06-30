@extends('layouts.app')

@section('title', 'Project Manager')

@section('content')
@php
    $colors = [
        ['ring' => 'ring-[#5f78dd]', 'dot' => 'bg-[#5f78dd]', 'bar' => 'bg-[#5f78dd]', 'soft' => 'bg-[#eef3ff]', 'text' => 'text-[#5f78dd]'],
        ['ring' => 'ring-[#63c784]', 'dot' => 'bg-[#63c784]', 'bar' => 'bg-[#63c784]', 'soft' => 'bg-[#edfff3]', 'text' => 'text-[#42ad66]'],
        ['ring' => 'ring-[#ef5f8f]', 'dot' => 'bg-[#ef5f8f]', 'bar' => 'bg-[#ef5f8f]', 'soft' => 'bg-[#fff0f5]', 'text' => 'text-[#ef5f8f]'],
        ['ring' => 'ring-[#f4c84f]', 'dot' => 'bg-[#f4c84f]', 'bar' => 'bg-[#f4c84f]', 'soft' => 'bg-[#fff8dc]', 'text' => 'text-[#d5a900]'],
    ];
    $featured = $managers->sortByDesc('projects_count')->first();
    $maxProject = max(1, $managers->max('projects_count') ?? 1);
    $queryWithoutTab = request()->except('tab');
    $queryWithoutFilters = request()->except(['team', 'sort']);
    $queryWithoutView = request()->except('view');
    $teamLoadPercent = $totalProjects > 0 ? round(($activeProjects / $totalProjects) * 100) : 0;
    $canCreateManager = auth()->user()->hasPermission('project_managers.create');
    $canUpdateManager = auth()->user()->hasPermission('project_managers.update');
    $canDeleteManager = auth()->user()->hasPermission('project_managers.delete');
    $canExportManager = auth()->user()->hasPermission('project_managers.export');
@endphp

<div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_280px]">
    <div class="space-y-6">
        @if(session('success'))
            <div class="rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif

        <section class="rounded-[24px] bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-normal text-[#2f3848]">People</h1>
                    <div class="mt-5 flex gap-6 border-b border-zinc-100 text-sm font-semibold">
                        <a href="{{ route('project-managers.index', array_merge($queryWithoutTab, ['tab' => 'all'])) }}"
                           class="{{ $tab === 'all' ? 'border-b-2 border-[#5f78dd] text-[#2f3848]' : 'text-zinc-400 hover:text-[#5f78dd]' }} pb-3 transition">
                            All
                        </a>
                        <a href="{{ route('project-managers.index', array_merge($queryWithoutTab, ['tab' => 'project-team'])) }}"
                           class="{{ $tab === 'project-team' ? 'border-b-2 border-[#5f78dd] text-[#2f3848]' : 'text-zinc-400 hover:text-[#5f78dd]' }} pb-3 transition">
                            Project Team
                        </a>
                    </div>
                </div>

                <div class="flex w-full flex-col gap-3 sm:flex-row lg:w-auto">
                    <form method="GET" action="{{ route('project-managers.index') }}" class="flex w-full items-center rounded-xl bg-[#f1f3f8] px-4 py-3 lg:w-72">
                        <input name="search" value="{{ $search }}" type="search" placeholder="Search by name" class="w-full border-0 bg-transparent p-0 text-sm text-[#2f3848] placeholder:text-zinc-400 focus:ring-0">
                        <button type="submit" class="text-zinc-400" aria-label="Cari project manager">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3-3"/></svg>
                        </button>
                    </form>

                    @if($canCreateManager)
                        <a href="{{ route('project-managers.create') }}" class="inline-flex items-center justify-center rounded-xl bg-[#5f78dd] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                            Add Project Manager
                        </a>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('project-managers.index') }}" class="mt-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <input type="hidden" name="search" value="{{ $search }}">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="flex flex-wrap items-center gap-3">
                    <label class="relative inline-flex min-w-[150px] items-center">
                        <span class="sr-only">Filter team</span>
                        <select name="team" onchange="this.form.submit()" class="h-11 w-full appearance-none rounded-xl border border-zinc-200 bg-white pl-4 pr-10 text-sm font-semibold text-[#2f3848] shadow-sm transition focus:border-[#5f78dd] focus:ring-4 focus:ring-[#eef3ff]">
                            <option value="all" @selected($team === 'all')>All Team</option>
                            <option value="with-projects" @selected($team === 'with-projects')>With Projects</option>
                            <option value="without-projects" @selected($team === 'without-projects')>Without Projects</option>
                        </select>
                        <svg class="pointer-events-none absolute right-4 h-4 w-4 text-zinc-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </label>

                    <label class="relative inline-flex min-w-[150px] items-center">
                        <span class="sr-only">Sort position</span>
                        <select name="sort" onchange="this.form.submit()" class="h-11 w-full appearance-none rounded-xl border border-zinc-200 bg-white pl-4 pr-10 text-sm font-semibold text-[#2f3848] shadow-sm transition focus:border-[#5f78dd] focus:ring-4 focus:ring-[#eef3ff]">
                            <option value="latest" @selected($sort === 'latest')>Latest</option>
                            <option value="name" @selected($sort === 'name')>Name</option>
                            <option value="projects" @selected($sort === 'projects')>Most Projects</option>
                        </select>
                        <svg class="pointer-events-none absolute right-4 h-4 w-4 text-zinc-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </label>

                    <a href="{{ route('project-managers.index', $queryWithoutFilters) }}" class="inline-flex h-11 items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 text-sm font-semibold text-zinc-500 shadow-sm transition hover:border-[#5f78dd] hover:text-[#5f78dd]">
                        Reset
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 7h10"/><path d="M7 12h6"/><path d="M7 17h10"/></svg>
                    </a>
                </div>

                <div class="flex items-center gap-3 text-xs font-semibold text-zinc-500">
                    <span>Sort by:</span>
                    <span class="text-[#2f3848]">{{ $sort === 'projects' ? 'Most Projects' : ucfirst($sort) }}</span>
                    <div class="flex rounded-xl bg-[#eef0f6] p-1 text-zinc-400">
                        <a href="{{ route('project-managers.index', array_merge($queryWithoutView, ['view' => 'grid'])) }}"
                           title="Grid view"
                           aria-label="Grid view"
                           class="grid h-8 w-8 place-items-center rounded-lg transition {{ $view === 'grid' ? 'bg-white text-[#2f3848] shadow-sm' : 'hover:text-[#5f78dd]' }}">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h6v6H4z"/><path d="M14 4h6v6h-6z"/><path d="M4 14h6v6H4z"/><path d="M14 14h6v6h-6z"/></svg>
                        </a>
                        <a href="{{ route('project-managers.index', array_merge($queryWithoutView, ['view' => 'list'])) }}"
                           title="List view"
                           aria-label="List view"
                           class="grid h-8 w-8 place-items-center rounded-lg transition {{ $view === 'list' ? 'bg-white text-[#2f3848] shadow-sm' : 'hover:text-[#5f78dd]' }}">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/></svg>
                        </a>
                    </div>
                </div>
            </form>
        </section>

        <section class="{{ $view === 'list' ? 'grid grid-cols-1 gap-4' : 'grid grid-cols-1 gap-5 md:grid-cols-2 2xl:grid-cols-3' }}">
            @forelse($managers as $manager)
                @php
                    $theme = $colors[$loop->index % count($colors)];
                    $percent = min(100, max(18, round(($manager->projects_count / $maxProject) * 100)));
                    $initials = collect(explode(' ', $manager->name))->filter()->take(2)->map(fn ($part) => strtoupper(substr($part, 0, 1)))->join('');
                @endphp

                <article class="overflow-hidden rounded-[18px] bg-white shadow-sm ring-1 ring-zinc-100 {{ $view === 'list' ? 'md:flex md:items-center md:justify-between' : '' }}">
                    <div class="relative flex {{ $view === 'list' ? 'flex-row items-center gap-5 px-5 py-5 md:flex-1' : 'flex-col items-center px-5 pb-5 pt-7' }}">
                        <div class="absolute right-4 top-4 flex items-center gap-1">
                            @if($manager->phone && $canExportManager)
                                <a href="{{ route('project-managers.whatsapp', $manager) }}" target="_blank" rel="noopener" class="grid h-8 w-8 place-items-center rounded-full text-zinc-400 transition hover:bg-green-50 hover:text-green-600" title="Kirim WhatsApp" aria-label="Kirim WhatsApp ke {{ $manager->name }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-12.34 7.36L3 20l1.2-5.5A8.38 8.38 0 1 1 21 11.5Z"/><path d="M8.5 8.5c.5 3 2.5 5 5 6"/><path d="M8.5 8.5 10 7l1.5 2-1 1"/><path d="m13.5 14.5 1-1 2 1.5-1.5 1.5"/></svg>
                                </a>
                            @endif
                            <a href="{{ route('project-managers.show', $manager) }}" class="grid h-8 w-8 place-items-center rounded-full text-zinc-400 transition hover:bg-emerald-50 hover:text-emerald-600" title="Lihat proyek" aria-label="Lihat proyek {{ $manager->name }}">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h18"/><path d="M6 7v13h12V7"/><path d="M9 4h6l1 3H8z"/></svg>
                            </a>
                            @if($canUpdateManager)
                                <a href="{{ route('project-managers.edit', $manager) }}" class="grid h-8 w-8 place-items-center rounded-full text-zinc-400 transition hover:bg-[#eef3ff] hover:text-[#5f78dd]" title="Edit" aria-label="Edit {{ $manager->name }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                </a>
                            @endif
                            @if($canDeleteManager)
                                <form method="POST" action="{{ route('project-managers.destroy', $manager) }}" onsubmit="return confirm('Hapus project manager ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="grid h-8 w-8 place-items-center rounded-full text-zinc-400 transition hover:bg-rose-50 hover:text-rose-600" title="Hapus" aria-label="Hapus {{ $manager->name }}">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5"/><path d="M14 11v5"/></svg>
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="relative shrink-0">
                            <div class="grid h-20 w-20 place-items-center rounded-full bg-[#eef0f6] text-lg font-semibold text-[#5f78dd] ring-4 {{ $theme['ring'] }}">
                                {{ $initials ?: 'PM' }}
                            </div>
                            <span class="absolute right-1 top-1 h-3.5 w-3.5 rounded-full border-2 border-white {{ $theme['dot'] }}"></span>
                        </div>

                        <div class="{{ $view === 'list' ? 'min-w-0 flex-1 pr-10' : 'w-full text-center' }}">
                            <h2 class="{{ $view === 'list' ? '' : 'mt-5' }} text-sm font-semibold text-[#2f3848]">{{ $manager->name }}</h2>
                            <p class="mt-2 max-w-full truncate text-xs text-zinc-400">{{ $manager->email ?: 'Belum ada email' }}</p>

                            <div class="mt-5 flex w-full items-center gap-3">
                                <svg class="h-4 w-4 shrink-0 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                <div class="flex flex-1 gap-1">
                                    <span class="h-1 rounded-full {{ $theme['bar'] }}" style="width: {{ max(20, $percent * .45) }}%"></span>
                                    <span class="h-1 rounded-full bg-[#dbe6ff]" style="width: {{ max(12, $percent * .25) }}%"></span>
                                    <span class="h-1 rounded-full bg-[#b8ddea]" style="width: {{ max(8, $percent * .15) }}%"></span>
                                </div>
                                <span class="text-[11px] font-semibold text-[#2f3848]">{{ $percent }}%</span>
                            </div>
                        </div>
                    </div>

                    <div class="{{ $view === 'list' ? 'border-t px-5 py-4 text-left md:w-60 md:border-l md:border-t-0' : 'border-t px-5 py-4 text-center' }} border-zinc-100">
                        <a href="{{ route('project-managers.show', $manager) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#eef3ff] px-4 py-2 text-xs font-semibold text-[#5f78dd] transition hover:bg-[#dfe7ff]">
                            {{ number_format($manager->projects_count) }} proyek
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                        </a>
                        <p class="mt-2 text-[11px] text-zinc-400">{{ $manager->phone ?: 'Nomor HP belum diisi' }}</p>
                    </div>
                </article>
            @empty
                <div class="rounded-[24px] bg-white p-10 text-center text-sm text-zinc-500 md:col-span-2 2xl:col-span-3">
                    Belum ada project manager.
                </div>
            @endforelse
        </section>
    </div>

    <aside class="space-y-6">
        <section class="rounded-[24px] bg-white p-6 shadow-sm">
            <p class="text-xs font-semibold text-zinc-400">select</p>
            <h2 class="mt-1 text-lg font-semibold text-[#2f3848]">Project Team</h2>
        </section>

        <section class="rounded-[24px] bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-[#2f3848]">Team Load</h3>
                <a href="{{ route('projects.index', ['status' => 'on-progress']) }}" title="Lihat proyek aktif" aria-label="Lihat proyek aktif" class="grid h-9 w-9 place-items-center rounded-xl text-zinc-400 transition hover:bg-[#eef3ff] hover:text-[#5f78dd]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5"/><path d="M4 19h16"/><path d="m7 15 4-4 3 3 5-7"/></svg>
                </a>
            </div>

            <div class="mt-7 grid place-items-center">
                <a href="{{ route('projects.index', ['status' => 'on-progress']) }}" class="grid h-32 w-32 place-items-center rounded-full transition hover:scale-[1.02]" style="background: conic-gradient(#5f78dd {{ $teamLoadPercent }}%, #e8ecfb 0);">
                    <div class="grid h-24 w-24 place-items-center rounded-full bg-white">
                        <div class="text-center">
                            <p class="text-[10px] font-semibold text-zinc-400">LOAD</p>
                            <p class="text-2xl font-semibold text-[#2f3848]">{{ $teamLoadPercent }}%</p>
                        </div>
                    </div>
                </a>
            </div>

            <div class="mt-6 grid grid-cols-3 gap-2 text-center">
                <a href="{{ route('projects.index', ['status' => 'on-progress']) }}" class="rounded-2xl bg-[#eef3ff] px-2 py-3 transition hover:bg-[#dfe7ff]">
                    <p class="text-lg font-semibold text-[#5f78dd]">{{ number_format($activeProjects) }}</p>
                    <p class="mt-1 text-[10px] font-semibold uppercase text-zinc-400">Aktif</p>
                </a>
                <a href="{{ route('projects.index', ['status' => 'selesai']) }}" class="rounded-2xl bg-[#edfff3] px-2 py-3 transition hover:bg-[#dff8e8]">
                    <p class="text-lg font-semibold text-[#42ad66]">{{ number_format($completedProjects) }}</p>
                    <p class="mt-1 text-[10px] font-semibold uppercase text-zinc-400">Selesai</p>
                </a>
                <a href="{{ route('projects.index', ['status' => 'planning']) }}" class="rounded-2xl bg-[#fff8dc] px-2 py-3 transition hover:bg-[#fff2ba]">
                    <p class="text-lg font-semibold text-[#d5a900]">{{ number_format($planningProjects) }}</p>
                    <p class="mt-1 text-[10px] font-semibold uppercase text-zinc-400">Plan</p>
                </a>
            </div>
        </section>

        <section class="rounded-[24px] bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-[#2f3848]">Projects</h3>
            <div class="mt-5 grid grid-cols-2 gap-4">
                <div class="rounded-2xl bg-[#f7f9fe] p-4">
                    <p class="text-[10px] font-semibold uppercase text-zinc-400">Total PM</p>
                    <p class="mt-2 text-2xl font-semibold text-[#2f3848]">{{ number_format($totalManagers) }}</p>
                </div>
                <div class="rounded-2xl bg-[#f7f9fe] p-4">
                    <p class="text-[10px] font-semibold uppercase text-zinc-400">Projects</p>
                    <p class="mt-2 text-2xl font-semibold text-[#2f3848]">{{ number_format($totalAssignedProjects) }}</p>
                </div>
                <div class="rounded-2xl bg-[#f7f9fe] p-4">
                    <p class="text-[10px] font-semibold uppercase text-zinc-400">Top PM</p>
                    <p class="mt-2 text-2xl font-semibold text-[#2f3848]">{{ $featured?->projects_count ?? 0 }}</p>
                </div>
                <div class="rounded-2xl bg-[#f7f9fe] p-4">
                    <p class="text-[10px] font-semibold uppercase text-zinc-400">Waiting</p>
                    <p class="mt-2 text-2xl font-semibold text-[#2f3848]">{{ max(0, $totalManagers - $managers->where('projects_count', '>', 0)->count()) }}</p>
                </div>
            </div>
        </section>

        <section class="rounded-[24px] bg-white p-5 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="grid h-12 w-12 place-items-center rounded-2xl bg-[#5f78dd] text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"/></svg>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase text-zinc-400">Internal messages</p>
                    <p class="mt-1 text-sm font-semibold text-[#2f3848]">{{ $featured?->name ?? 'Project Team' }}</p>
                </div>
            </div>
        </section>
    </aside>
</div>
@endsection
