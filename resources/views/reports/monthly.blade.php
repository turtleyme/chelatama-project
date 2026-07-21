@extends('layouts.app')

@section('title', 'Laporan Bulanan')
@section('eyebrow', 'Laporan')
@section('page_title', 'Laporan Bulanan')

@section('content')
@php
    $queryFilters = array_filter($filters ?? [], fn ($value) => filled($value));
    unset($queryFilters['month']);
    $periodLabel = $startDate->isSameMonth($endDate)
        ? $startDate->translatedFormat('F Y')
        : $startDate->translatedFormat('F Y') . ' - ' . $endDate->translatedFormat('F Y');
    $sortOptions = [
        'client' => 'Client A-Z',
        'no_penawaran' => 'No Penawaran',
        'newest' => 'Terbaru Dibuat',
        'oldest' => 'Terlama Dibuat',
        'project_manager' => 'Project Manager',
        'jenis_pekerjaan' => 'Jenis Pekerjaan',
        'batch' => 'Batch',
        'status' => 'Status',
        'total_high' => 'Nilai Proyek Tertinggi',
        'total_low' => 'Nilai Proyek Terendah',
        'paid_high' => 'Terbayar Tertinggi',
        'paid_low' => 'Terbayar Terendah',
        'outstanding_high' => 'Outstanding Tertinggi',
        'outstanding_low' => 'Outstanding Terendah',
    ];
@endphp

<div class="space-y-6">
    <section class="rounded-[24px] bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-5">
            <div>
                <p class="text-sm font-medium text-zinc-400">Periode laporan</p>
                <h1 class="mt-2 text-2xl font-semibold text-[#2f3848]">{{ $periodLabel }}</h1>
                <p class="mt-2 text-sm text-zinc-500">Data laporan mengikuti bulan/tahun proyek untuk periode {{ $startDate->format('d/m/Y') }} - {{ $endDate->format('d/m/Y') }}.</p>
            </div>

            <form method="GET" action="{{ route('reports.monthly') }}" class="grid gap-3 md:grid-cols-2 xl:grid-cols-7">
                <div>
                    <label for="start_month" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Dari Bulan</label>
                    <input id="start_month" type="month" name="start_month" min="2025-01" value="{{ $filters['start_month'] ?? $month }}" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                </div>
                <div>
                    <label for="end_month" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Sampai Bulan</label>
                    <input id="end_month" type="month" name="end_month" min="2025-01" value="{{ $filters['end_month'] ?? $month }}" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                </div>
                <div>
                    <label for="project_manager_id_1" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Project Manager 1</label>
                    <select id="project_manager_id_1" name="project_manager_ids[]" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                        <option value="">Pilih PM</option>
                        @foreach($projectManagers as $manager)
                            <option value="{{ $manager->id }}" @selected(($filters['project_manager_ids'][0] ?? null) == $manager->id)>{{ $manager->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="project_manager_id_2" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Project Manager 2</label>
                    <select id="project_manager_id_2" name="project_manager_ids[]" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                        <option value="">Tidak dipilih</option>
                        @foreach($projectManagers as $manager)
                            <option value="{{ $manager->id }}" @selected(($filters['project_manager_ids'][1] ?? null) == $manager->id)>{{ $manager->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="jenis_pekerjaan" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Jenis Pekerjaan</label>
                    <select id="jenis_pekerjaan" name="jenis_pekerjaan" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                        <option value="">Semua jenis</option>
                        @foreach($jobTypes as $jobType)
                            <option value="{{ $jobType }}" @selected(($filters['jenis_pekerjaan'] ?? null) === $jobType)>{{ $jobType }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Status</label>
                    <select id="status" name="status" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                        <option value="">Semua status</option>
                        <option value="planning" @selected(($filters['status'] ?? null) === 'planning')>Planning</option>
                        <option value="on-progress" @selected(($filters['status'] ?? null) === 'on-progress')>On Progress</option>
                        <option value="selesai" @selected(($filters['status'] ?? null) === 'selesai')>Done</option>
                    </select>
                </div>
                <div>
                    <label for="sort" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Sort By</label>
                    <select id="sort" name="sort" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                        @foreach($sortOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'client') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap gap-3 md:col-span-2 xl:col-span-7">
                    <button type="submit" class="rounded-xl bg-[#5f78dd] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                        Tampilkan
                    </button>
                    @if(auth()->user()->hasPermission('reports.export'))
                        <a href="{{ route('reports.monthly.csv', $queryFilters) }}" class="rounded-xl bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">
                            Download CSV
                        </a>
                        <a href="{{ route('reports.monthly.pdf', $queryFilters) }}" class="rounded-xl bg-rose-50 px-5 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                            Download PDF
                        </a>
                    @endif
                    <button type="button" onclick="window.print()" class="rounded-xl bg-zinc-100 px-5 py-3 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-200">
                        Cetak
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @foreach([
            ['label' => 'Total Proyek', 'value' => number_format($projectCount), 'color' => 'text-[#5f78dd]', 'bg' => 'bg-[#eef3ff]'],
            ['label' => 'Nilai Proyek', 'value' => 'Rp ' . number_format($totalProjectValue, 0, ',', '.'), 'color' => 'text-[#2f3848]', 'bg' => 'bg-white'],
            ['label' => 'Pembayaran Masuk', 'value' => 'Rp ' . number_format($totalPaid, 0, ',', '.'), 'color' => 'text-emerald-700', 'bg' => 'bg-emerald-50'],
            ['label' => 'Modal', 'value' => 'Rp ' . number_format($totalCapital, 0, ',', '.'), 'color' => 'text-amber-700', 'bg' => 'bg-amber-50'],
            ['label' => 'Laba', 'value' => 'Rp ' . number_format($totalProfit, 0, ',', '.'), 'color' => $totalProfit >= 0 ? 'text-sky-700' : 'text-rose-700', 'bg' => $totalProfit >= 0 ? 'bg-sky-50' : 'bg-rose-50'],
            ['label' => 'Outstanding', 'value' => 'Rp ' . number_format($totalOutstanding, 0, ',', '.'), 'color' => 'text-rose-700', 'bg' => 'bg-rose-50'],
        ] as $card)
            <div class="rounded-[20px] {{ $card['bg'] }} p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-400">{{ $card['label'] }}</p>
                <p class="mt-3 text-xl font-semibold {{ $card['color'] }}">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </section>

    <section class="overflow-hidden rounded-[24px] bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-zinc-100 px-5 py-4 md:flex-row md:items-center md:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-sm font-semibold text-[#2f3848]">
                    {{ $selectedManagers->isNotEmpty() ? 'Ringkasan ' . $selectedManagers->pluck('name')->implode(' & ') : 'Ringkasan per Project Manager' }}
                </h2>
                <span class="rounded-full bg-[#eef3ff] px-3 py-1 text-xs font-semibold text-[#5f78dd]">
                    Total Sebelum Pembayaran: Rp {{ number_format($totalProjectValue, 0, ',', '.') }}
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if($selectedManagers->isEmpty())
                    <span class="text-xs font-medium text-zinc-400">{{ number_format($managerSummaries->count()) }} PM</span>
                @endif
                @if($selectedManagers->isNotEmpty())
                    <a href="{{ route('reports.monthly', array_filter([...$filters, 'project_manager_ids' => []], fn ($value) => filled($value))) }}" class="text-sm font-semibold text-[#5f78dd]">
                        Lihat semua PM
                    </a>
                @endif
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-[760px] w-full text-sm">
                <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                    <tr>
                        <th class="px-4 py-3">Project Manager</th>
                        <th class="px-4 py-3 text-center">Jumlah Proyek</th>
                        <th class="px-4 py-3 text-right">Total Proyek Sebelum Pembayaran</th>
                        <th class="px-4 py-3 text-right">Pembayaran Masuk</th>
                        <th class="px-4 py-3 text-right">Modal</th>
                        <th class="px-4 py-3 text-right">Laba</th>
                        <th class="px-4 py-3 text-right">Outstanding</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($managerSummaries as $summary)
                        <tr>
                            <td class="px-4 py-3 font-medium text-[#2f3848]">
                                @if($summary['id'])
                                    <a href="{{ route('reports.monthly', array_filter([...$filters, 'project_manager_ids' => [$summary['id']]], fn ($value) => filled($value))) }}" class="transition hover:text-[#5f78dd]">
                                        {{ $summary['name'] }}
                                    </a>
                                @else
                                    {{ $summary['name'] }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center font-semibold text-[#5f78dd]">{{ number_format($summary['project_count']) }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($summary['total_project'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-emerald-700">Rp {{ number_format($summary['total_paid'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-amber-700">Rp {{ number_format($summary['total_capital'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right {{ $summary['total_profit'] >= 0 ? 'text-sky-700' : 'text-rose-700' }}">Rp {{ number_format($summary['total_profit'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-rose-700">Rp {{ number_format($summary['total_outstanding'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-zinc-500">Belum ada proyek untuk direkap pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-[24px] bg-white shadow-sm">
        <div class="border-b border-zinc-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-[#2f3848]">Daftar Proyek</h2>
        </div>
        <div class="monthly-project-table overflow-x-auto">
            <table class="w-full min-w-[1360px] table-fixed text-sm">
                <colgroup>
                    <col class="w-[220px]">
                    <col class="w-[180px]">
                    <col class="w-[210px]">
                    <col class="w-[150px]">
                    <col class="w-[180px]">
                    <col class="w-[80px]">
                    <col class="w-[145px]">
                    <col class="w-[145px]">
                    <col class="w-[145px]">
                    <col class="w-[110px]">
                </colgroup>
                <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                    <tr>
                        <th class="monthly-client sticky left-0 z-20 bg-zinc-50 px-4 py-3">Client</th>
                        <th class="monthly-quotation sticky left-[220px] z-20 bg-zinc-50 px-4 py-3">No Penawaran</th>
                        <th class="px-4 py-3">Proyek / Lokasi</th>
                        <th class="px-4 py-3">PM</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3 text-center">Batch</th>
                        <th class="px-4 py-3 text-right">Nilai</th>
                        <th class="px-4 py-3 text-right">Terbayar</th>
                        <th class="px-4 py-3 text-right">Outstanding</th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($projects as $project)
                        <tr>
                            <td class="monthly-client sticky left-0 z-10 bg-white px-4 py-3 align-top font-medium text-[#2f3848]">
                                <div class="min-w-[180px]">
                                    {{ $project->client->name ?? $project->project_name }}
                                    <p class="mt-1 text-xs font-normal text-zinc-400">#{{ $loop->iteration }}</p>
                                </div>
                            </td>
                            <td class="monthly-quotation sticky left-[220px] z-10 bg-white px-4 py-3 align-top">
                                <span class="inline-flex max-w-full break-all rounded-lg bg-[#eef3ff] px-2.5 py-1 text-xs font-semibold text-[#526bc7]">
                                    {{ $project->no_penawaran ?: 'Tanpa No. Penawaran' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 align-top text-zinc-600">
                                <p class="break-words font-medium text-[#2f3848]">{{ $project->project_name ?: '-' }}</p>
                                @if($project->lokasi)
                                    <p class="mt-1 break-words text-xs text-zinc-400">{{ $project->lokasi }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-top text-zinc-600">{{ $project->projectManager->name ?? '-' }}</td>
                            <td class="px-4 py-3 align-top text-zinc-600">
                                {{ $project->workTypes->pluck('name')->filter()->implode(', ') ?: ($project->jenis_pekerjaan ?? '-') }}
                            </td>
                            <td class="px-4 py-3 text-center text-zinc-600">Batch {{ $project->batch ?? 1 }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($project->total_project ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-emerald-700">Rp {{ number_format($project->total_paid, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-rose-700">Rp {{ number_format($project->outstanding_balance, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-center">{{ $project->status === 'on-progress' ? 'On Progress' : ucfirst($project->status) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-10 text-center text-zinc-500">Belum ada proyek pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>

<style>
@media print {
    @page {
        size: A4 landscape;
        margin: 10mm;
    }

    body {
        background: #fff !important;
    }

    aside,
    header,
    form,
    button,
    a[href] {
        display: none !important;
    }

    main,
    section,
    div {
        box-shadow: none !important;
    }

    .monthly-project-table {
        overflow: visible !important;
    }

    .monthly-project-table table {
        min-width: 0 !important;
        width: 100% !important;
        table-layout: fixed !important;
        font-size: 7px !important;
    }

    .monthly-project-table th,
    .monthly-project-table td {
        position: static !important;
        padding: 4px 3px !important;
        white-space: normal !important;
        overflow-wrap: anywhere !important;
        word-break: break-word !important;
        vertical-align: top !important;
    }

    .monthly-project-table col:nth-child(1) { width: 12%; }
    .monthly-project-table col:nth-child(2) { width: 13%; }
    .monthly-project-table col:nth-child(3) { width: 13%; }
    .monthly-project-table col:nth-child(4) { width: 10%; }
    .monthly-project-table col:nth-child(5) { width: 11%; }
    .monthly-project-table col:nth-child(6) { width: 5%; }
    .monthly-project-table col:nth-child(7),
    .monthly-project-table col:nth-child(8),
    .monthly-project-table col:nth-child(9) { width: 10%; }
    .monthly-project-table col:nth-child(10) { width: 6%; }
}
</style>
@endsection
