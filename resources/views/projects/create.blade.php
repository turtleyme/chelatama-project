@extends('layouts.app')

@section('title', 'Tambah Proyek')

@section('content')
@php
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $inputClass = 'mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none transition placeholder:text-zinc-300 focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]';
    $labelClass = 'block text-xs font-semibold text-[#2f3848]';
@endphp

<div class="space-y-6">
    <form action="{{ route('projects.store') }}" method="POST" enctype="multipart/form-data" class="space-y-7">
        @csrf

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-2xl font-semibold tracking-normal text-[#2f3848]">Add new project</h1>
            <div class="flex gap-3">
                <a href="{{ route('projects.index') }}" class="inline-flex items-center rounded-xl border border-zinc-200 bg-white px-5 py-3 text-sm font-semibold text-zinc-500 shadow-sm transition hover:text-[#2f3848]">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center rounded-xl bg-[#5f78dd] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                    Simpan
                </button>
            </div>
        </div>

        <section class="rounded-[24px] bg-white p-6 shadow-sm lg:p-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[130px_1fr]">
                <div>
                    <label class="{{ $labelClass }}">Project Marker</label>
                    <div class="mt-2 grid aspect-square place-items-center rounded-xl border border-zinc-200 bg-[#f7f9fe] text-[#9aa5b5]">
                        <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 19V5" />
                            <path d="M4 19h16" />
                            <path d="m7 15 4-4 3 3 5-7" />
                        </svg>
                    </div>
                    <button type="button" id="detect-location-card" class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#5f78dd] px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2v3"/><path d="M12 19v3"/><path d="M2 12h3"/><path d="M19 12h3"/><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/></svg>
                        Deteksi
                    </button>
                    <p class="mt-2 text-center text-[11px] leading-5 text-zinc-400">Ambil titik lokasi proyek secara real-time</p>
                </div>

                <div class="grid grid-cols-1 gap-x-5 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
                    <div>
                        <label for="no_penawaran" class="{{ $labelClass }}">No Penawaran</label>
                        <input id="no_penawaran" name="no_penawaran" value="{{ old('no_penawaran') }}" placeholder="No penawaran" autofocus class="{{ $inputClass }}">
                        <x-input-error :messages="$errors->get('no_penawaran')" class="mt-2" />
                    </div>

                    <div>
                        <label for="client_name" class="{{ $labelClass }}">Nama Client <span class="text-rose-500">*</span></label>
                        <input id="client_name" name="client_name" value="{{ old('client_name') }}" list="client-options" placeholder="Nama client" required class="{{ $inputClass }}">
                        <datalist id="client-options">
                            @foreach($clients as $client)
                                <option value="{{ $client->name }}"></option>
                            @endforeach
                        </datalist>
                        <x-input-error :messages="$errors->get('client_name')" class="mt-2" />
                    </div>

                    <div>
                        <label for="project_manager_id" class="{{ $labelClass }}">Project Manager <span class="text-rose-500">*</span></label>
                        <select id="project_manager_id" name="project_manager_id" required class="{{ $inputClass }}">
                            <option value="">Please Select</option>
                            @foreach($managers as $pm)
                                <option value="{{ $pm->id }}" @selected(old('project_manager_id') == $pm->id)>{{ $pm->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('project_manager_id')" class="mt-2" />
                    </div>

                    <div>
                        <label for="batch" class="{{ $labelClass }}">Batch <span class="text-rose-500">*</span></label>
                        <input type="hidden" name="auto_batch" id="auto_batch_value" value="{{ old('auto_batch', '1') }}">
                        <input id="batch" type="number" name="batch" value="{{ old('batch', 1) }}" min="1" required class="{{ $inputClass }}">
                        <label class="mt-2 flex items-center gap-2 text-xs font-medium text-zinc-500">
                            <input id="auto_batch_toggle" type="checkbox" @checked(old('auto_batch', '1') === '1') class="rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
                            Auto lanjut batch client
                        </label>
                        <p id="batch-help" class="mt-1 text-xs text-zinc-400">Client baru akan dimulai dari Batch 1.</p>
                        <x-input-error :messages="$errors->get('batch')" class="mt-2" />
                    </div>

                    <div>
                        <label for="bulan" class="{{ $labelClass }}">Bulan</label>
                        <select id="bulan" name="bulan" class="{{ $inputClass }}">
                            <option value="">Please Select</option>
                            @foreach($months as $month)
                                <option value="{{ $month }}" @selected(old('bulan') === $month)>{{ $month }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="tahun" class="{{ $labelClass }}">Tahun Proyek</label>
                        <input id="tahun" type="number" name="tahun" value="{{ old('tahun', now()->year) }}" min="2025" max="2100" class="{{ $inputClass }}">
                        <x-input-error :messages="$errors->get('tahun')" class="mt-2" />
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
                                                <input type="checkbox" name="work_type_ids[]" value="{{ $type->id }}" @checked(in_array($type->id, old('work_type_ids', []))) class="rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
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

                        <div class="mt-4 rounded-2xl border border-dashed border-[#b8c6ff] bg-[#f7f9ff] p-4">
                            <p class="text-sm font-semibold text-[#2f3848]">Tambah jenis pekerjaan baru</p>
                            <p class="mt-1 text-xs text-zinc-400">Isi jika jenis yang dibutuhkan belum tersedia. Jenis baru akan otomatis dipilih untuk proyek ini.</p>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="new_work_type_name" class="text-xs font-semibold text-zinc-500">Nama Jenis</label>
                                    <input id="new_work_type_name" name="new_work_type_name" value="{{ old('new_work_type_name') }}" placeholder="Contoh: Kanopi Kaca" class="mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none placeholder:text-zinc-300 focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]">
                                    <x-input-error :messages="$errors->get('new_work_type_name')" class="mt-2" />
                                </div>
                                <div>
                                    <label for="new_work_type_category" class="text-xs font-semibold text-zinc-500">Kategori (opsional)</label>
                                    <input id="new_work_type_category" name="new_work_type_category" value="{{ old('new_work_type_category') }}" placeholder="Contoh: Kaca" class="mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none placeholder:text-zinc-300 focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]">
                                    <x-input-error :messages="$errors->get('new_work_type_category')" class="mt-2" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label for="lokasi" class="{{ $labelClass }}">Lokasi</label>
                        <div class="mt-2 flex gap-3">
                            <input id="lokasi" name="lokasi" value="{{ old('lokasi') }}" placeholder="Alamat atau koordinat lokasi proyek" class="block w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none transition placeholder:text-zinc-300 focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]">
                            <button type="button" id="detect-location" class="shrink-0 rounded-xl bg-black px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#2f3848]">Deteksi</button>
                        </div>
                        <input type="hidden" id="location_latitude" name="location_latitude" value="{{ old('location_latitude') }}">
                        <input type="hidden" id="location_longitude" name="location_longitude" value="{{ old('location_longitude') }}">
                        <p id="location-status" class="mt-2 text-xs text-zinc-400"></p>
                    </div>

                    <div>
                        <label for="qty" class="{{ $labelClass }}">Qty</label>
                        <input id="qty" type="number" name="qty" value="{{ old('qty', 0) }}" min="0" class="{{ $inputClass }}">
                    </div>
                </div>
            </div>
        </section>

        <section class="rounded-[24px] bg-white p-6 shadow-sm lg:p-8">
            <div class="mb-6 flex flex-col gap-1">
                <h2 class="text-sm font-semibold text-[#2f3848]">Project Value & Payment Plan</h2>
                <p class="text-xs text-zinc-400">DP awal bisa langsung dicatat di sini. Progress dan pelunasan tetap bisa ditambahkan dari menu Pembayaran.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="start_date" class="{{ $labelClass }}">Tanggal DP <span class="text-rose-500">*</span></label>
                    <input id="start_date" type="date" name="start_date" min="2025-01-01" value="{{ old('start_date') }}" required class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                </div>

                <div>
                    <label for="end_date" class="{{ $labelClass }}">Tanggal Pelunasan</label>
                    <input id="end_date" type="date" name="end_date" min="2025-01-01" value="{{ old('end_date') }}" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                </div>

                <div>
                    <label for="payment_type" class="{{ $labelClass }}">Jenis Pembayaran <span class="text-rose-500">*</span></label>
                    <select id="payment_type" name="payment_type" required class="{{ $inputClass }}">
                        <option value="lunas" @selected(old('payment_type', 'lunas') === 'lunas')>Lunas</option>
                        <option value="cicil" @selected(old('payment_type') === 'cicil')>Cicil</option>
                    </select>
                </div>

                <div>
                    <label for="total_project" class="{{ $labelClass }}">Total Proyek</label>
                    <input id="total_project" type="number" name="total_project" value="{{ old('total_project', 0) }}" min="0" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('total_project')" class="mt-2" />
                </div>

                <div>
                    <label for="dp_amount" class="{{ $labelClass }}">Nominal DP</label>
                    <input id="dp_amount" type="number" name="dp_amount" value="{{ old('dp_amount') }}" min="1" placeholder="Isi jika DP sudah masuk" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('dp_amount')" class="mt-2" />
                </div>

                <div>
                    <label for="dp_payment_account_id" class="{{ $labelClass }}">Rekening DP</label>
                    <select id="dp_payment_account_id" name="dp_payment_account_id" class="{{ $inputClass }}">
                        <option value="">Pilih rekening</option>
                        @foreach($paymentAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('dp_payment_account_id') == $account->id)>{{ $account->displayName() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('dp_payment_account_id')" class="mt-2" />
                </div>

                <div>
                    <label for="dp_destination" class="{{ $labelClass }}">DP Masuk Ke</label>
                    <select id="dp_destination" name="dp_destination" class="{{ $inputClass }}">
                        <option value="">Pilih</option>
                        @foreach(['BCA', 'BNI', 'BRI', 'Mandiri', 'Cash', 'Lainnya'] as $destination)
                            <option value="{{ $destination }}" @selected(old('dp_destination') === $destination)>{{ $destination }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('dp_destination')" class="mt-2" />
                </div>

                <div>
                    <label for="dp_proof" class="{{ $labelClass }}">Bukti DP</label>
                    <input id="dp_proof" type="file" name="dp_proof" accept=".jpg,.jpeg,.png,.pdf" class="mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-[#2f3848]">
                    <x-input-error :messages="$errors->get('dp_proof')" class="mt-2" />
                </div>

                <div class="md:col-span-2 xl:col-span-4">
                    <label for="dp_note" class="{{ $labelClass }}">Catatan DP</label>
                    <input id="dp_note" name="dp_note" value="{{ old('dp_note') }}" placeholder="Catatan pembayaran DP" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('dp_note')" class="mt-2" />
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-[20px] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-zinc-400">Total Proyek</p>
                <p class="mt-3 text-2xl font-semibold text-[#2f3848]">Rp <span id="sum-total">0</span></p>
            </div>
            <div class="rounded-[20px] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-zinc-400">Total Masuk</p>
                <p class="mt-3 text-2xl font-semibold text-[#42ad66]">Rp <span id="sum-paid">0</span></p>
            </div>
            <div class="rounded-[20px] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-zinc-400">Outstanding</p>
                <p class="mt-3 text-2xl font-semibold text-[#ef5f8f]">Rp <span id="sum-outstanding">0</span></p>
            </div>
        </section>
    </form>
</div>

<script>
const clientBatchMap = @json($clientBatchMap);
const clientNameInput = document.getElementById('client_name');
const batchInput = document.getElementById('batch');
const autoBatchToggle = document.getElementById('auto_batch_toggle');
const autoBatchValue = document.getElementById('auto_batch_value');
const batchHelp = document.getElementById('batch-help');
const totalProject = document.getElementById('total_project');
const sumTotal = document.getElementById('sum-total');
const sumPaid = document.getElementById('sum-paid');
const sumOutstanding = document.getElementById('sum-outstanding');

function nextBatchForClientName() {
    const clientName = (clientNameInput?.value || '').trim().toLowerCase();

    return clientBatchMap[clientName] || 1;
}

function syncAutoBatch() {
    if (!batchInput || !autoBatchToggle || !autoBatchValue) return;

    const isAuto = autoBatchToggle.checked;
    autoBatchValue.value = isAuto ? '1' : '0';
    batchInput.readOnly = isAuto;
    batchInput.classList.toggle('bg-[#f7f9fe]', isAuto);

    if (isAuto) {
        const nextBatch = nextBatchForClientName();
        batchInput.value = nextBatch;
        batchHelp.innerText = nextBatch > 1
            ? `Client ini sudah punya batch sebelumnya. Proyek baru akan masuk Batch ${nextBatch}.`
            : 'Client baru akan dimulai dari Batch 1.';
    } else {
        batchHelp.innerText = 'Auto batch dimatikan, kamu bisa isi batch secara manual.';
    }
}

clientNameInput?.addEventListener('input', syncAutoBatch);
autoBatchToggle?.addEventListener('change', syncAutoBatch);
syncAutoBatch();

function calc() {
    const total = Number(totalProject.value) || 0;

    sumTotal.innerText = total.toLocaleString('id-ID');
    sumPaid.innerText = '0';
    sumOutstanding.innerText = total.toLocaleString('id-ID');
}

totalProject?.addEventListener('input', calc);
calc();

function detectLocation() {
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
}

document.getElementById('detect-location')?.addEventListener('click', detectLocation);
document.getElementById('detect-location-card')?.addEventListener('click', detectLocation);
</script>
@endsection
