@extends('layouts.app')

@section('title', 'Edit Proyek')
@section('eyebrow', 'Proyek')
@section('page_title', 'Edit Proyek')

@section('content')
@php
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $inputClass = 'mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none transition placeholder:text-zinc-300 focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]';
    $labelClass = 'block text-xs font-semibold text-[#2f3848]';
    $selectedWorkTypes = old('work_type_ids', $project->workTypes->pluck('id')->all());
    $returnTo = old('return_to', request('return_to'));
    $returnUrl = match ($returnTo) {
        'payments' => route('payments.index', ['project_id' => $project->id]),
        'project_payments' => route('projects.payments.index', $project),
        default => route('projects.index'),
    };
@endphp

<div class="space-y-6">
    <form action="{{ route('projects.update', $project) }}" method="POST" class="space-y-7">
        @csrf
        @method('PUT')
        @if(in_array($returnTo, ['payments', 'project_payments'], true))
            <input type="hidden" name="return_to" value="{{ $returnTo }}">
        @endif

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-normal text-[#2f3848]">{{ $project->client->name ?? $project->project_name }}</h1>
                <p class="mt-1 text-sm text-zinc-500">Batch {{ $project->batch ?? 1 }} - {{ $project->no_penawaran ?? 'Tanpa nomor penawaran' }}</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ $returnUrl }}" class="inline-flex items-center rounded-xl border border-zinc-200 bg-white px-5 py-3 text-sm font-semibold text-zinc-500 shadow-sm transition hover:text-[#2f3848]">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center rounded-xl bg-[#5f78dd] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                    Update Proyek
                </button>
            </div>
        </div>

        <section class="rounded-[24px] bg-white p-6 shadow-sm lg:p-8">
            <div class="mb-6">
                <h2 class="text-sm font-semibold text-[#2f3848]">Informasi Proyek</h2>
                <p class="mt-1 text-xs text-zinc-400">Data utama client, manager, batch, lokasi, dan jenis pekerjaan.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                <div>
                    <label for="no_penawaran" class="{{ $labelClass }}">No Penawaran</label>
                    <input id="no_penawaran" name="no_penawaran" value="{{ old('no_penawaran', $project->no_penawaran) }}" class="{{ $inputClass }}">
                </div>

                <div>
                    <label for="client_name" class="{{ $labelClass }}">Nama Client <span class="text-rose-500">*</span></label>
                    <input id="client_name" name="client_name" value="{{ old('client_name', $project->client->name ?? $project->project_name) }}" required class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('client_name')" class="mt-2" />
                </div>

                <div>
                    <label for="project_manager_id" class="{{ $labelClass }}">Project Manager <span class="text-rose-500">*</span></label>
                    <select id="project_manager_id" name="project_manager_id" required class="{{ $inputClass }}">
                        @foreach($managers as $pm)
                            <option value="{{ $pm->id }}" @selected(old('project_manager_id', $project->project_manager_id) == $pm->id)>{{ $pm->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="batch" class="{{ $labelClass }}">Batch <span class="text-rose-500">*</span></label>
                    <input id="batch" type="number" name="batch" value="{{ old('batch', $project->batch ?? 1) }}" min="1" required class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('batch')" class="mt-2" />
                </div>

                <div>
                    <label for="bulan" class="{{ $labelClass }}">Bulan</label>
                    <select id="bulan" name="bulan" class="{{ $inputClass }}">
                        <option value="">Please Select</option>
                        @foreach($months as $month)
                            <option value="{{ $month }}" @selected(old('bulan', $project->bulan) === $month)>{{ $month }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tahun" class="{{ $labelClass }}">Tahun Proyek</label>
                    <input id="tahun" type="number" name="tahun" value="{{ old('tahun', $project->tahun ?? $project->start_date?->format('Y') ?? now()->year) }}" min="2025" max="2100" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('tahun')" class="mt-2" />
                </div>

                <div>
                    <label for="qty" class="{{ $labelClass }}">Qty</label>
                    <input id="qty" type="number" name="qty" value="{{ old('qty', $project->qty) }}" min="0" class="{{ $inputClass }}">
                </div>

                <div class="md:col-span-2 xl:col-span-3">
                    <label for="lokasi" class="{{ $labelClass }}">Lokasi</label>
                    <div class="mt-2 flex gap-3">
                        <input id="lokasi" name="lokasi" value="{{ old('lokasi', $project->lokasi) }}" class="block w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none transition placeholder:text-zinc-300 focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]">
                        <button type="button" id="detect-location" class="shrink-0 rounded-xl bg-black px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#2f3848]">Deteksi</button>
                    </div>
                    <input type="hidden" id="location_latitude" name="location_latitude" value="{{ old('location_latitude', $project->location_latitude) }}">
                    <input type="hidden" id="location_longitude" name="location_longitude" value="{{ old('location_longitude', $project->location_longitude) }}">
                    <p id="location-status" class="mt-2 text-xs text-zinc-400">
                        @if($project->location_latitude && $project->location_longitude)
                            <a class="font-semibold text-[#5f78dd] hover:underline" target="_blank" href="https://www.google.com/maps?q={{ $project->location_latitude }},{{ $project->location_longitude }}">Lihat titik lokasi</a>
                        @endif
                    </p>
                </div>

                <div class="md:col-span-2 xl:col-span-3">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <label class="{{ $labelClass }}">Jenis Pekerjaan</label>
                        <a href="{{ route('work-types.index') }}" class="text-xs font-semibold text-[#5f78dd] hover:text-[#4b66c7]">Kelola jenis</a>
                    </div>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @forelse($workTypes->groupBy(fn ($type) => $type->category ?: 'Umum') as $category => $types)
                            <div class="rounded-2xl border border-zinc-100 bg-[#fbfcff] p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-400">{{ $category }}</p>
                                <div class="mt-3 space-y-2">
                                    @foreach($types as $type)
                                        <label class="flex items-center gap-2 text-sm font-medium text-[#2f3848]">
                                            <input type="checkbox" name="work_type_ids[]" value="{{ $type->id }}" @checked(in_array($type->id, $selectedWorkTypes)) class="rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
                                            <span>
                                                {{ $type->name }}
                                                @if($type->unit)
                                                    <span class="text-xs text-zinc-400">({{ $type->unit }})</span>
                                                @endif
                                                @if($type->note)
                                                    <span class="block text-xs font-normal leading-5 text-zinc-400">{{ $type->note }}</span>
                                                @endif
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <div class="rounded-2xl border border-dashed border-zinc-200 p-4 text-sm text-zinc-500">
                                Belum ada jenis pekerjaan. Tambahkan dari menu Jenis Pekerjaan.
                            </div>
                        @endforelse
                    </div>
                    <x-input-error :messages="$errors->get('work_type_ids')" class="mt-2" />
                </div>
            </div>
        </section>

        <section class="rounded-[24px] bg-white p-6 shadow-sm lg:p-8">
            <div class="mb-6">
                <h2 class="text-sm font-semibold text-[#2f3848]">Nilai & Pembayaran</h2>
                <p class="mt-1 text-xs text-zinc-400">Tanggal DP, pelunasan, jenis pembayaran, dan nilai proyek.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="start_date" class="{{ $labelClass }}">Tanggal DP <span class="text-rose-500">*</span></label>
                    <input id="start_date" type="date" name="start_date" min="2025-01-01" value="{{ old('start_date', optional($project->start_date)->format('Y-m-d') ?? $project->start_date) }}" required class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                </div>

                <div>
                    <label for="end_date" class="{{ $labelClass }}">Tanggal Pelunasan</label>
                    <input id="end_date" type="date" name="end_date" min="2025-01-01" value="{{ old('end_date', optional($project->end_date)->format('Y-m-d') ?? $project->end_date) }}" class="{{ $inputClass }}">
                </div>

                <div>
                    <label for="payment_type" class="{{ $labelClass }}">Jenis Pembayaran <span class="text-rose-500">*</span></label>
                    <select id="payment_type" name="payment_type" required class="{{ $inputClass }}">
                        <option value="lunas" @selected(old('payment_type', $project->payment_type) === 'lunas')>Lunas</option>
                        <option value="cicil" @selected(old('payment_type', $project->payment_type) === 'cicil')>Cicil</option>
                    </select>
                </div>

                <div>
                    <label for="total_project" class="{{ $labelClass }}">Total Proyek</label>
                    <input id="total_project" type="number" name="total_project" value="{{ old('total_project', $project->total_project) }}" min="0" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('total_project')" class="mt-2" />
                </div>

                <div class="md:col-span-2 xl:col-span-4">
                    <label for="update_note" class="{{ $labelClass }}">Catatan Update</label>
                    <textarea id="update_note" name="update_note" rows="4" class="mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none transition placeholder:text-zinc-300 focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]" placeholder="Contoh: tambahan pekerjaan dari client, revisi scope, atau perubahan nilai proyek">{{ old('update_note') }}</textarea>
                </div>
            </div>
        </section>
    </form>
</div>

<script>
document.getElementById('detect-location')?.addEventListener('click', () => {
    const status = document.getElementById('location-status');

    if (!navigator.geolocation) {
        status.innerText = 'Browser tidak mendukung deteksi lokasi.';
        return;
    }

    status.innerText = 'Mengambil lokasi...';

    navigator.geolocation.getCurrentPosition((position) => {
        const latitude = position.coords.latitude.toFixed(7);
        const longitude = position.coords.longitude.toFixed(7);

        document.getElementById('location_latitude').value = latitude;
        document.getElementById('location_longitude').value = longitude;
        document.getElementById('lokasi').value = `${latitude}, ${longitude}`;
        status.innerHTML = `<a class="font-semibold text-[#5f78dd] hover:underline" target="_blank" href="https://www.google.com/maps?q=${latitude},${longitude}">Lihat titik lokasi</a>`;
    }, () => {
        status.innerText = 'Tidak bisa mengambil lokasi. Pastikan izin lokasi diaktifkan.';
    });
});
</script>
@endsection
