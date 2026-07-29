@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $paidPercent = $totalProjectValue > 0 ? min(100, round(($totalPaid / $totalProjectValue) * 100)) : 0;
    $outstandingTotal = max(0, $totalProjectValue - $totalPaid);
    $cards = [
        [
            'title' => 'Nilai Proyek',
            'value' => 'Rp ' . number_format($totalProjectValue, 0, ',', '.'),
            'icon' => 'wallet',
            'color' => 'text-[#ef5f8f]',
            'bg' => 'bg-[#fff0f5]',
        ],
        [
            'title' => 'Terbayar',
            'value' => 'Rp ' . number_format($totalPaid, 0, ',', '.'),
            'icon' => 'receipt',
            'color' => 'text-[#6688d8]',
            'bg' => 'bg-[#eef3ff]',
        ],
        [
            'title' => 'Outstanding',
            'value' => 'Rp ' . number_format($outstandingTotal, 0, ',', '.'),
            'icon' => 'calendar',
            'color' => 'text-[#f4c84f]',
            'bg' => 'bg-[#fff8dc]',
        ],
        [
            'title' => 'Project Aktif',
            'value' => number_format($activeProjects),
            'icon' => 'chart',
            'color' => 'text-[#63c784]',
            'bg' => 'bg-[#edfff3]',
        ],
    ];
@endphp

<div class="space-y-6">
    @if($progressReminders->isNotEmpty())
        <section class="rounded-[24px] border border-amber-200 bg-amber-50 p-6 shadow-sm" role="alert">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Reminder</p>
                    <h2 class="mt-1 text-lg font-semibold text-amber-950">{{ $progressReminders->count() }} proyek On Progress lebih dari 1 bulan</h2>
                    <p class="mt-1 text-sm text-amber-800">Periksa progres proyek berikut dan perbarui status atau tanggal penyelesaiannya.</p>
                </div>
                <a href="{{ route('projects.index', ['status' => 'on-progress']) }}" class="inline-flex h-10 shrink-0 items-center justify-center rounded-xl bg-amber-700 px-4 text-sm font-semibold text-white transition hover:bg-amber-800">
                    Lihat proyek
                </a>
            </div>

            <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach($progressReminders->take(6) as $project)
                    <a href="{{ route('projects.show', $project) }}" class="rounded-2xl border border-amber-200 bg-white/80 p-4 transition hover:bg-white">
                        <div class="flex items-start justify-between gap-3">
                            <p class="font-semibold text-[#2f3848]">{{ $project->client->name ?? $project->project_name }}</p>
                            <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-800">{{ $project->progress_days }} hari</span>
                        </div>
                        <p class="mt-2 text-xs text-zinc-500">Mulai {{ $project->start_date->translatedFormat('d M Y') }} · {{ $project->projectManager->name ?? 'PM belum ditentukan' }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_330px]">
        <section class="rounded-[24px] bg-white p-6 shadow-sm md:p-8">
            <div class="grid items-center gap-6 md:grid-cols-[1fr_260px]">
                <div>
                    <p class="text-sm font-medium text-zinc-400">Dashboard</p>
                    <h1 class="mt-8 text-4xl font-semibold tracking-normal text-[#2f3848] sm:text-5xl">
                        Hi, {{ Auth::user()->name }}!
                    </h1>
                    <p class="mt-4 text-sm text-zinc-500">Apa yang ingin dipantau hari ini?</p>

                    <div class="mt-7 grid max-w-md grid-cols-1 gap-3 text-xs font-medium text-zinc-500 sm:grid-cols-2">
                        <a href="{{ route('projects.index') }}" class="flex items-center gap-2 hover:text-[#5f78dd]">
                            <span class="grid h-6 w-6 place-items-center rounded-full bg-[#eef3ff] text-[#5f78dd]">1</span>
                            Manage Projects
                        </a>
                        <a href="{{ route('payments.index') }}" class="flex items-center gap-2 hover:text-[#5f78dd]">
                            <span class="grid h-6 w-6 place-items-center rounded-full bg-[#fff0f5] text-[#ef5f8f]">2</span>
                            Manage Payments
                        </a>
                        <a href="{{ route('clients.index') }}" class="flex items-center gap-2 hover:text-[#5f78dd]">
                            <span class="grid h-6 w-6 place-items-center rounded-full bg-[#fff8dc] text-[#d5a900]">3</span>
                            Manage Clients
                        </a>
                        <a href="{{ route('project-managers.index') }}" class="flex items-center gap-2 hover:text-[#5f78dd]">
                            <span class="grid h-6 w-6 place-items-center rounded-full bg-[#edfff3] text-[#42ad66]">4</span>
                            Project Managers
                        </a>
                    </div>
                </div>

                <div class="hidden justify-center md:flex">
                    <div class="relative h-52 w-52">
                        <div class="absolute inset-x-8 bottom-0 h-28 rounded-[36px] bg-[#eef3ff]"></div>
                        <div class="absolute left-1/2 top-8 h-28 w-28 -translate-x-1/2 rounded-full bg-white shadow-lg"></div>
                        <div class="absolute left-[78px] top-[82px] h-3 w-3 rounded-full bg-[#2f3848]"></div>
                        <div class="absolute right-[78px] top-[82px] h-3 w-3 rounded-full bg-[#2f3848]"></div>
                        <div class="absolute left-[92px] top-[104px] h-2 w-8 rounded-full bg-[#ef9a9a]"></div>
                        <div class="absolute left-10 top-24 h-12 w-12 rounded-2xl bg-[#5f78dd] shadow-md"></div>
                        <div class="absolute right-8 top-14 h-8 w-8 rounded-full bg-[#ffd75f]"></div>
                        <div class="absolute left-8 top-10 h-8 w-8 rounded-full bg-[#ff8fab]"></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="rounded-[24px] bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-[#2f3848]">Notifications</h2>
                <a href="{{ route('payments.index') }}" class="text-xs font-semibold text-[#5f78dd]">See all</a>
            </div>

            <div class="mt-5 space-y-4">
                @forelse($recentPayments->take(3) as $payment)
                    <div class="flex items-center gap-3 rounded-2xl bg-[#f7f9fe] p-3">
                        <div class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl {{ $loop->first ? 'bg-[#fff8dc] text-[#d5a900]' : 'bg-[#eef3ff] text-[#5f78dd]' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 7h16" />
                                <path d="M4 12h12" />
                                <path d="M4 17h8" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-[#2f3848]">{{ strtoupper($payment->payment_stage ?? 'progress') }} masuk</p>
                            <p class="mt-1 text-[11px] text-zinc-400">Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl bg-[#f7f9fe] p-5 text-center text-xs text-zinc-400">Belum ada pembayaran.</div>
                @endforelse
            </div>
        </section>
    </div>

    <section class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($cards as $card)
            <div class="rounded-[22px] bg-white p-6 shadow-sm">
                <div class="flex items-start justify-between">
                    <div class="grid h-12 w-12 place-items-center rounded-2xl {{ $card['bg'] }} {{ $card['color'] }}">
                        @switch($card['icon'])
                            @case('receipt')
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v16l-3-2-3 2-3-2-3 2-3-2V5a2 2 0 0 1 2-2z"/><path d="M8 8h8"/><path d="M8 12h8"/></svg>
                                @break
                            @case('calendar')
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/><path d="M5 4h14a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/></svg>
                                @break
                            @case('chart')
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5"/><path d="M4 19h16"/><path d="m7 15 4-4 3 3 5-7"/></svg>
                                @break
                            @default
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h12"/><path d="M16 13h4"/></svg>
                        @endswitch
                    </div>
                    <span class="text-zinc-300">:</span>
                </div>
                <p class="mt-6 text-sm leading-5 text-zinc-500">{{ $card['title'] }}</p>
                <p class="mt-3 text-2xl font-semibold text-[#2f3848]">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </section>

    <section class="grid grid-cols-1 gap-5 lg:grid-cols-[1fr_330px]">
        <div class="rounded-[24px] bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-[#2f3848]">Proyek Terbaru</h2>
                <a href="{{ route('projects.index') }}" class="text-xs font-semibold text-[#5f78dd]">See all</a>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-3 md:grid-cols-2">
                @forelse($recentProjects->take(4) as $project)
                    <div class="rounded-2xl bg-[#f7f9fe] p-4">
                        <div class="flex items-center justify-between gap-3">
                            <p class="truncate text-sm font-semibold text-[#2f3848]">{{ $project->client->name ?? $project->project_name }}</p>
                            <span class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-[#5f78dd]">{{ $project->status }}</span>
                        </div>
                        <p class="mt-2 text-xs text-zinc-400">Batch {{ $project->batch ?? 1 }}</p>
                    </div>
                @empty
                    <div class="rounded-2xl bg-[#f7f9fe] p-5 text-center text-xs text-zinc-400 md:col-span-2">Belum ada proyek.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-[24px] bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-[#2f3848]">Progress</h2>
                <span class="text-xs font-semibold text-[#5f78dd]">{{ $paidPercent }}%</span>
            </div>

            <div class="mt-7">
                <div class="h-3 rounded-full bg-[#eef3ff]">
                    <div class="h-3 rounded-full bg-[#5f78dd]" style="width: {{ $paidPercent }}%"></div>
                </div>
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-2xl bg-[#f7f9fe] p-4">
                        <p class="text-xs text-zinc-400">Total</p>
                        <p class="mt-2 text-xl font-semibold text-[#2f3848]">{{ number_format($projectCount) }}</p>
                    </div>
                    <div class="rounded-2xl bg-[#f7f9fe] p-4">
                        <p class="text-xs text-zinc-400">Selesai</p>
                        <p class="mt-2 text-xl font-semibold text-[#2f3848]">{{ number_format($completedProjects) }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
