@extends('layouts.app')

@section('title', 'Proyek Project Manager')
@section('eyebrow', 'Project Manager')
@section('page_title', $projectManager->name)

@section('content')
@php
    $queryFilters = array_filter($filters ?? [], fn ($value) => filled($value));
    $sortOptions = [
        'client' => 'Client A-Z',
        'no_penawaran' => 'No Penawaran',
        'newest' => 'Terbaru Dibuat',
        'oldest' => 'Terlama Dibuat',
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
    @if(session('error'))
        <div class="rounded-2xl border border-rose-100 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-700">{{ session('error') }}</div>
    @endif

    <section class="rounded-[24px] bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <a href="{{ route('project-managers.index') }}" class="text-sm font-semibold text-[#5f78dd]">Kembali ke Project Manager</a>
                <h1 class="mt-3 text-2xl font-semibold text-[#2f3848]">{{ $projectManager->name }}</h1>
                <p class="mt-2 text-sm text-zinc-500">{{ $projectManager->email ?: 'Email belum diisi' }}{{ $projectManager->phone ? ' · ' . $projectManager->phone : '' }}</p>
            </div>

            @if(auth()->user()->hasPermission('project_managers.export'))
                <div class="flex flex-wrap gap-3">
                    @if($projectManager->phone)
                        <a href="{{ route('project-managers.whatsapp', [$projectManager, ...$queryFilters]) }}" target="_blank" rel="noopener" class="rounded-xl bg-green-50 px-5 py-3 text-sm font-semibold text-green-700 transition hover:bg-green-100">
                            Kirim WhatsApp
                        </a>
                    @else
                        <span class="rounded-xl bg-zinc-100 px-5 py-3 text-sm font-semibold text-zinc-400">
                            Nomor WA belum ada
                        </span>
                    @endif
                    <a href="{{ route('project-managers.excel', [$projectManager, ...$queryFilters]) }}" class="rounded-xl bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">
                        Download Excel
                    </a>
                    <a href="{{ route('project-managers.pdf', [$projectManager, ...$queryFilters]) }}" class="rounded-xl bg-rose-50 px-5 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                        Download PDF
                    </a>
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('project-managers.show', $projectManager) }}" class="mt-6 grid gap-3 md:grid-cols-2 xl:grid-cols-[1fr_1fr_1fr_1fr_auto]">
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
                <label for="start_month" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Dari Periode</label>
                <input id="start_month" type="month" name="start_month" min="2025-01" value="{{ $filters['start_month'] ?? '' }}" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
            </div>
            <div>
                <label for="end_month" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Sampai Periode</label>
                <input id="end_month" type="month" name="end_month" min="2025-01" value="{{ $filters['end_month'] ?? '' }}" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
            </div>
            <div>
                <label for="sort" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Sort By</label>
                <select id="sort" name="sort" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    @foreach($sortOptions as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'client') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-3">
                <button type="submit" class="rounded-xl bg-[#5f78dd] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                    Tampilkan
                </button>
                <a href="{{ route('project-managers.show', $projectManager) }}" class="rounded-xl bg-zinc-100 px-5 py-3 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-200">
                    Reset
                </a>
            </div>
        </form>
    </section>

    <section class="grid grid-cols-1 gap-4 md:grid-cols-4">
        @foreach([
            ['label' => 'Total Proyek', 'value' => number_format($projectCount), 'color' => 'text-[#5f78dd]', 'bg' => 'bg-[#eef3ff]'],
            ['label' => 'Total Proyek Sebelum Pembayaran', 'value' => 'Rp ' . number_format($totalProjectValue, 0, ',', '.'), 'color' => 'text-[#2f3848]', 'bg' => 'bg-white'],
            ['label' => 'Pembayaran Masuk', 'value' => 'Rp ' . number_format($totalPaid, 0, ',', '.'), 'color' => 'text-emerald-700', 'bg' => 'bg-emerald-50'],
            ['label' => 'Outstanding', 'value' => 'Rp ' . number_format($totalOutstanding, 0, ',', '.'), 'color' => 'text-rose-700', 'bg' => 'bg-rose-50'],
        ] as $card)
            <div class="rounded-[20px] {{ $card['bg'] }} p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-400">{{ $card['label'] }}</p>
                <p class="mt-3 text-xl font-semibold {{ $card['color'] }}">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </section>

    <section class="overflow-hidden rounded-[24px] bg-white shadow-sm">
        <div class="border-b border-zinc-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-[#2f3848]">Daftar Client dan Proyek</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-[1040px] w-full text-sm">
                <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                    <tr>
                        <th class="sticky left-0 z-10 bg-zinc-50 px-4 py-3">Client</th>
                        <th class="px-4 py-3">No Penawaran</th>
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
                            <td class="sticky left-0 bg-white px-4 py-3 font-medium text-[#2f3848]">
                                <a href="{{ route('projects.show', $project) }}" class="transition hover:text-[#5f78dd]">
                                    {{ $project->client->name ?? $project->project_name }}
                                </a>
                                <p class="mt-1 text-xs font-normal text-zinc-400">#{{ $loop->iteration }}</p>
                            </td>
                            <td class="px-4 py-3 text-zinc-600">{{ $project->no_penawaran ?? '-' }}</td>
                            <td class="px-4 py-3 text-zinc-600">{{ $project->workTypes->pluck('name')->filter()->implode(', ') ?: ($project->jenis_pekerjaan ?? '-') }}</td>
                            <td class="px-4 py-3 text-center text-zinc-600">Batch {{ $project->batch ?? 1 }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($project->total_project ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-emerald-700">Rp {{ number_format($project->total_paid, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-rose-700">Rp {{ number_format($project->outstanding_balance, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-center">{{ $project->status === 'on-progress' ? 'On Progress' : ucfirst($project->status) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-zinc-500">Belum ada proyek untuk project manager ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
