@extends('layouts.app')

@section('title', 'Modal Proyek')
@section('eyebrow', 'Proyek')
@section('page_title', 'Modal Bulanan')

@section('content')
@php
    $canCreate = auth()->user()->hasPermission('projects.create');
    $canUpdate = auth()->user()->hasPermission('projects.update');
    $canDelete = auth()->user()->hasPermission('projects.delete');
    $sortOptions = [
        'period_desc' => 'Periode Terbaru',
        'period_asc' => 'Periode Terlama',
        'pm' => 'Project Manager',
        'amount_high' => 'Modal Tertinggi',
        'amount_low' => 'Modal Terendah',
        'updated' => 'Terakhir Diubah',
    ];
@endphp

<div class="space-y-6">
    @if(session('success'))
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="rounded-2xl border border-rose-100 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-700">{{ session('error') }}</div>
    @endif

    <section class="rounded-[24px] bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-sm font-medium text-zinc-400">Rekap modal per bulan</p>
                <h2 class="mt-2 text-xl font-semibold text-[#2f3848]">Modal Bulanan per Project Manager</h2>
                <p class="mt-3 max-w-3xl text-sm leading-6 text-zinc-500">
                    Catat modal dari rekap bulanan, misalnya Januari 2026 - Pak Amin - Rp sekian. Data ini tidak perlu ditempel ke proyek satu per satu.
                </p>
            </div>
            <div class="rounded-2xl bg-[#eef3ff] p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#5f78dd]">Total modal sesuai filter</p>
                <p class="mt-3 text-2xl font-semibold text-[#2f3848]">Rp {{ number_format($totalCapital, 0, ',', '.') }}</p>
                <p class="mt-2 text-xs leading-5 text-zinc-500">{{ number_format($capitalCount) }} catatan modal</p>
            </div>
        </div>
    </section>

    @if($canCreate)
        <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <div class="mb-5">
                <h2 class="text-sm font-semibold text-[#2f3848]">Input Modal Bulanan</h2>
            </div>

            <form method="POST" action="{{ route('project-capitals.store') }}" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
                @csrf
                <div>
                    <label for="project_manager_id_input" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Project Manager</label>
                    <select id="project_manager_id_input" name="project_manager_id" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                        <option value="">Pilih PM</option>
                        @foreach($projectManagers as $manager)
                            <option value="{{ $manager->id }}" @selected(old('project_manager_id') == $manager->id)>{{ $manager->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('project_manager_id')" class="mt-2" />
                </div>

                <div>
                    <label for="bulan_input" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Bulan</label>
                    <select id="bulan_input" name="bulan" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                        <option value="">Pilih bulan</option>
                        @foreach($months as $month)
                            <option value="{{ $month }}" @selected(old('bulan') === $month)>{{ $month }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('bulan')" class="mt-2" />
                </div>

                <div>
                    <label for="tahun_input" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Tahun</label>
                    <input id="tahun_input" type="number" name="tahun" value="{{ old('tahun', now()->year) }}" min="2025" max="2100" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <x-input-error :messages="$errors->get('tahun')" class="mt-2" />
                </div>

                <div>
                    <label for="amount_input" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nominal Modal</label>
                    <input id="amount_input" type="number" name="amount" value="{{ old('amount') }}" min="0" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                </div>

                <div class="flex items-end">
                    <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-xl bg-[#5f78dd] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                        Simpan Modal
                    </button>
                </div>

                <div class="md:col-span-2 xl:col-span-5">
                    <label for="note_input" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Catatan</label>
                    <input id="note_input" name="note" value="{{ old('note') }}" placeholder="Opsional" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                </div>
            </form>
        </section>
    @endif

    <form method="GET" action="{{ route('project-capitals.index') }}" class="rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-[1fr_1fr_1fr_1fr_auto]">
            <div>
                <label for="project_manager_id" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Project Manager</label>
                <select id="project_manager_id" name="project_manager_id" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Semua PM</option>
                    @foreach($projectManagers as $manager)
                        <option value="{{ $manager->id }}" @selected((string) ($filters['project_manager_id'] ?? '') === (string) $manager->id)>{{ $manager->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="bulan" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Bulan</label>
                <select id="bulan" name="bulan" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Semua Bulan</option>
                    @foreach($months as $month)
                        <option value="{{ $month }}" @selected(($filters['bulan'] ?? null) === $month)>{{ $month }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="tahun" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Tahun</label>
                <select id="tahun" name="tahun" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Semua Tahun</option>
                    @foreach($yearOptions as $year)
                        <option value="{{ $year }}" @selected((string) ($filters['tahun'] ?? '') === (string) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="sort" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Sort</label>
                <select id="sort" name="sort" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    @foreach($sortOptions as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'period_desc') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button class="inline-flex h-12 items-center rounded-xl bg-[#5f78dd] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">Filter</button>
                @if(request()->hasAny(['project_manager_id', 'bulan', 'tahun', 'sort']))
                    <a href="{{ route('project-capitals.index') }}" class="inline-flex h-12 items-center rounded-xl bg-zinc-100 px-4 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-200">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm">
        <div class="border-b border-zinc-200 px-5 py-4">
            <span class="text-sm text-zinc-600">Total: {{ $capitals->total() }} catatan modal</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-[960px] w-full text-sm">
                <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                    <tr>
                        <th class="px-5 py-3">Periode</th>
                        <th class="px-5 py-3">Project Manager</th>
                        <th class="px-5 py-3 text-right">Modal</th>
                        <th class="px-5 py-3">Catatan</th>
                        <th class="px-5 py-3">Update</th>
                        <th class="px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($capitals as $capital)
                        <tr class="hover:bg-zinc-50">
                            <td class="px-5 py-4 font-semibold text-[#2f3848]">{{ $capital->bulan }} {{ $capital->tahun }}</td>
                            <td class="px-5 py-4 text-zinc-600">{{ $capital->projectManager->name ?? '-' }}</td>
                            <td class="px-5 py-4 text-right font-semibold text-[#2f3848]">Rp {{ number_format($capital->amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-4 text-zinc-600">{{ $capital->note ?: '-' }}</td>
                            <td class="px-5 py-4 text-zinc-500">{{ $capital->updated_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex justify-center gap-2">
                                    @if($canUpdate)
                                        <details class="relative">
                                            <summary class="inline-flex h-9 cursor-pointer list-none items-center rounded-xl bg-[#eef3ff] px-3 text-xs font-semibold text-[#5f78dd] transition hover:bg-[#dfe7ff]">Edit</summary>
                                            <form method="POST" action="{{ route('project-capitals.update', $capital) }}" class="absolute right-0 z-20 mt-2 w-80 rounded-2xl border border-zinc-100 bg-white p-4 text-left shadow-xl">
                                                @csrf
                                                @method('PUT')
                                                <select name="project_manager_id" required class="block w-full rounded-xl border-zinc-200 py-2.5 text-sm text-[#2f3848]">
                                                    @foreach($projectManagers as $manager)
                                                        <option value="{{ $manager->id }}" @selected($capital->project_manager_id === $manager->id)>{{ $manager->name }}</option>
                                                    @endforeach
                                                </select>
                                                <select name="bulan" required class="mt-2 block w-full rounded-xl border-zinc-200 py-2.5 text-sm text-[#2f3848]">
                                                    @foreach($months as $month)
                                                        <option value="{{ $month }}" @selected($capital->bulan === $month)>{{ $month }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="number" name="tahun" value="{{ $capital->tahun }}" min="2025" max="2100" required class="mt-2 block w-full rounded-xl border-zinc-200 py-2.5 text-sm text-[#2f3848]">
                                                <input type="number" name="amount" value="{{ (float) $capital->amount }}" min="0" required class="mt-2 block w-full rounded-xl border-zinc-200 py-2.5 text-sm text-[#2f3848]">
                                                <input name="note" value="{{ $capital->note }}" placeholder="Catatan" class="mt-2 block w-full rounded-xl border-zinc-200 py-2.5 text-sm text-[#2f3848]">
                                                <button class="mt-3 w-full rounded-xl bg-[#5f78dd] px-4 py-2.5 text-sm font-semibold text-white">Update</button>
                                            </form>
                                        </details>
                                    @endif

                                    @if($canDelete)
                                        <form method="POST" action="{{ route('project-capitals.destroy', $capital) }}" onsubmit="return confirm('Hapus modal bulanan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="inline-flex h-9 items-center rounded-xl bg-rose-50 px-3 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-14 text-center text-zinc-500">Belum ada modal bulanan yang sesuai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($capitals->hasPages())
            <div class="border-t border-zinc-200 px-5 py-4">{{ $capitals->links() }}</div>
        @endif
    </div>
</div>
@endsection
