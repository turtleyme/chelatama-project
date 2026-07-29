@extends('layouts.app')

@section('title', 'Proyek')
@section('eyebrow', 'Manajemen')
@section('page_title', 'Daftar Proyek')

@section('content')
@php
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $monthNamesByNumber = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];
    $canCreateProject = auth()->user()->hasPermission('projects.create');
    $canUpdateProject = auth()->user()->hasPermission('projects.update');
    $canDeleteProject = auth()->user()->hasPermission('projects.delete');
    $canViewPayments = auth()->user()->hasPermission('payments.view');
    $sortLabels = [
        'latest' => 'Terbaru',
        'client' => 'Nama Client',
        'batch' => 'Batch',
        'bulan_asc' => 'Bulan Jan-Des',
        'bulan_desc' => 'Bulan Des-Jan',
        'total_high' => 'Total Tertinggi',
        'total_low' => 'Total Terendah',
        'status' => 'Status',
    ];
    $activeFilters = ['search', 'project_manager_id', 'jenis_pekerjaan', 'bulan', 'tahun', 'status', 'sort'];
@endphp

<div class="space-y-6">
    @if(session('success'))
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="rounded-2xl border border-rose-100 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-700">{{ session('error') }}</div>
    @endif

    @if($progressReminderCount > 0)
        <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-amber-800" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M12 9v4m0 4h.01" />
                <path d="M10.3 3.7 2.6 17a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 3.7a2 2 0 0 0-3.4 0Z" />
            </svg>
            <div>
                <p class="text-sm font-semibold">Reminder proyek berjalan terlalu lama</p>
                <p class="mt-1 text-xs leading-5">{{ $progressReminderCount }} proyek masih On Progress lebih dari 1 bulan. Baris terkait ditandai agar mudah ditindaklanjuti.</p>
            </div>
        </div>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-zinc-500">Monitoring proyek berdasarkan nama client, batch, dan project manager.</p>
    </div>

    @if($canCreateProject)
        <section id="import-project-csv" class="scroll-mt-6 rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
            <div class="grid gap-5 lg:grid-cols-[1.2fr_1fr] lg:items-start">
                <div>
                    <h2 class="text-sm font-semibold text-[#2f3848]">Import Proyek dari CSV</h2>
                    <p class="mt-1 text-xs leading-5 text-zinc-500">
                        Export data Google Sheet ke CSV, lalu upload di sini. Jenis pekerjaan dari CSV tidak otomatis ditambahkan ke master; tahun bisa dibaca dari kolom tanggal, kolom tahun, atau teks bulan seperti "Januari 2026".
                    </p>
                </div>

                <form action="{{ route('projects.import-csv') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-[1fr_120px]">
                        <div>
                            <label for="project_csv" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">File CSV</label>
                            <input id="project_csv" type="file" name="project_csv" accept=".csv,text/csv,text/plain" required class="mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-[#2f3848]">
                            <x-input-error :messages="$errors->get('project_csv')" class="mt-2" />
                        </div>
                        <div>
                            <label for="import_year" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Tahun CSV</label>
                            <input id="import_year" type="number" name="import_year" value="{{ old('import_year') }}" min="2025" max="2100" placeholder="Contoh: 2025" required class="mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-[#2f3848]">
                            <p class="mt-1 text-xs text-zinc-500">Wajib diisi sesuai tahun data CSV agar proyek tidak masuk ke tahun yang salah.</p>
                            <x-input-error :messages="$errors->get('import_year')" class="mt-2" />
                        </div>
                    </div>
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-emerald-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                        Upload & Import
                    </button>
                </form>
            </div>
        </section>

        <section id="project-form" class="scroll-mt-6 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        <div class="mb-5">
            <h2 class="text-sm font-semibold text-[#2f3848]">Tambah Proyek</h2>
            <p class="mt-1 text-xs text-zinc-400">Input proyek lengkap dari halaman ini, termasuk DP awal dan bukti pembayaran.</p>
        </div>

        <form action="{{ route('projects.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            @csrf

            <div>
                <label for="quick_no_penawaran" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">No Penawaran</label>
                <input id="quick_no_penawaran" name="no_penawaran" value="{{ old('no_penawaran') }}" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
            </div>

            <div>
                <label for="quick_client_name" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nama Client</label>
                <input id="quick_client_name" name="client_name" value="{{ old('client_name') }}" list="quick-client-options" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <datalist id="quick-client-options">
                    @foreach($clients as $client)
                        <option value="{{ $client->name }}"></option>
                    @endforeach
                </datalist>
                <x-input-error :messages="$errors->get('client_name')" class="mt-2" />
            </div>

            <div>
                <label for="quick_project_manager_id" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Project Manager</label>
                <select id="quick_project_manager_id" name="project_manager_id" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Pilih PM</option>
                    @foreach($managers as $manager)
                        <option value="{{ $manager->id }}" @selected(old('project_manager_id') == $manager->id)>{{ $manager->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('project_manager_id')" class="mt-2" />
            </div>

            <div>
                <label for="quick_batch" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Batch</label>
                <input type="hidden" name="auto_batch" id="quick_auto_batch_value" value="{{ old('auto_batch', '1') }}">
                <input id="quick_batch" type="number" name="batch" value="{{ old('batch', 1) }}" min="1" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <label class="mt-2 flex items-center gap-2 text-xs font-medium text-zinc-500">
                    <input id="quick_auto_batch_toggle" type="checkbox" @checked(old('auto_batch', '1') === '1') class="rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
                    Auto lanjut batch
                </label>
                <p id="quick_batch_help" class="mt-1 text-xs text-zinc-400">Client baru akan dimulai dari Batch 1.</p>
                <x-input-error :messages="$errors->get('batch')" class="mt-2" />
            </div>

            <div class="rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Bulan Proyek Otomatis</p>
                <p id="quick-project-period" class="mt-2 text-sm font-semibold text-[#2f3848]">Mengikuti tanggal DP</p>
                <p class="mt-1 text-xs text-zinc-500">Bulan dan tahun tidak perlu dipilih manual.</p>
            </div>

            <div>
                <label for="quick_qty" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Qty</label>
                <input id="quick_qty" type="number" name="qty" value="{{ old('qty', 0) }}" min="0" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
            </div>

            <div>
                <label for="quick_total_project" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Total Proyek</label>
                <input id="quick_total_project" type="number" name="total_project" value="{{ old('total_project', 0) }}" min="0" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <x-input-error :messages="$errors->get('total_project')" class="mt-2" />
            </div>

            <div>
                <label for="quick_payment_type" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Jenis Pembayaran</label>
                <select id="quick_payment_type" name="payment_type" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="lunas" @selected(old('payment_type', 'lunas') === 'lunas')>Lunas</option>
                    <option value="cicil" @selected(old('payment_type') === 'cicil')>Cicil</option>
                </select>
            </div>

            <div>
                <label for="quick_start_date" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Tanggal DP</label>
                <input id="quick_start_date" type="date" name="start_date" min="2025-01-01" value="{{ old('start_date', now()->format('Y-m-d')) }}" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
            </div>

            <div>
                <label for="quick_end_date" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Tanggal Pelunasan</label>
                <input id="quick_end_date" type="date" name="end_date" min="2025-01-01" value="{{ old('end_date') }}" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
            </div>

            <div>
                <label for="quick_dp_amount" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nominal DP</label>
                <input id="quick_dp_amount" type="number" name="dp_amount" value="{{ old('dp_amount') }}" min="1" placeholder="Opsional" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <x-input-error :messages="$errors->get('dp_amount')" class="mt-2" />
            </div>

            <div>
                <label for="quick_dp_payment_account_id" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Rekening DP</label>
                <select id="quick_dp_payment_account_id" name="dp_payment_account_id" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Pilih rekening</option>
                    @foreach($paymentAccounts as $account)
                        <option value="{{ $account->id }}" @selected(old('dp_payment_account_id') == $account->id)>{{ $account->displayName() }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('dp_payment_account_id')" class="mt-2" />
            </div>

            <div>
                <label for="quick_dp_proof" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Bukti DP</label>
                <input id="quick_dp_proof" type="file" name="dp_proof" accept=".jpg,.jpeg,.png,.pdf" class="mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-[#2f3848]">
                <x-input-error :messages="$errors->get('dp_proof')" class="mt-2" />
            </div>

            <div class="md:col-span-2">
                <label for="quick_lokasi" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Lokasi</label>
                <input id="quick_lokasi" name="lokasi" value="{{ old('lokasi') }}" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <input type="hidden" name="location_latitude" value="{{ old('location_latitude') }}">
                <input type="hidden" name="location_longitude" value="{{ old('location_longitude') }}">
            </div>

            <div class="md:col-span-2">
                <label for="quick_dp_note" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Catatan DP</label>
                <input id="quick_dp_note" name="dp_note" value="{{ old('dp_note') }}" placeholder="Catatan pembayaran DP" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <x-input-error :messages="$errors->get('dp_note')" class="mt-2" />
            </div>

            <div class="md:col-span-2 xl:col-span-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Jenis Pekerjaan</label>
                    @if(auth()->user()->hasPermission('work_types.manage'))
                        <a href="{{ route('work-types.index') }}" class="text-xs font-semibold text-[#5f78dd] hover:text-[#4b66c7]">Kelola jenis</a>
                    @endif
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
                            Belum ada jenis pekerjaan.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="md:col-span-2 xl:col-span-4">
                <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-[#5f78dd] px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                    Simpan Proyek
                </button>
            </div>
        </form>
        </section>
    @endif

    <form method="GET" action="{{ route('projects.index') }}" class="rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-end gap-4">
            <div class="min-w-[260px] flex-[2_1_320px]">
                <label for="search" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Search</label>
                <div class="relative mt-2">
                    <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Cari client, no penawaran, lokasi..."
                           class="block w-full rounded-xl border-zinc-200 py-3 pl-10 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                </div>
            </div>

            <div class="min-w-[190px] flex-1">
                <label for="project_manager_id" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Project Manager</label>
                <select id="project_manager_id" name="project_manager_id" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Semua Manager</option>
                    @foreach($projectManagers as $manager)
                        <option value="{{ $manager->id }}" @selected((string) request('project_manager_id') === (string) $manager->id)>{{ $manager->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-[180px] flex-1">
                <label for="jenis_pekerjaan" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Jenis Pekerjaan</label>
                <select id="jenis_pekerjaan" name="jenis_pekerjaan" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Semua Jenis</option>
                    @foreach($jobTypes as $jobType)
                        <option value="{{ $jobType }}" @selected(request('jenis_pekerjaan') === $jobType)>{{ $jobType }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-[150px] flex-1">
                <label for="bulan" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Bulan</label>
                <select id="bulan" name="bulan" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Semua Bulan</option>
                    @foreach($months as $month)
                        <option value="{{ $month }}" @selected(request('bulan') === $month)>{{ $month }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-[130px] flex-1">
                <label for="tahun" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Tahun</label>
                <select id="tahun" name="tahun" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Semua Tahun</option>
                    @foreach($yearOptions as $year)
                        <option value="{{ $year }}" @selected((string) request('tahun') === (string) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-[150px] flex-1">
                <label for="status" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Status</label>
                <select id="status" name="status" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Semua Status</option>
                    <option value="planning" @selected(request('status') === 'planning')>Planning</option>
                    <option value="on-progress" @selected(request('status') === 'on-progress')>On Progress</option>
                    <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                </select>
            </div>

            <div class="min-w-[160px] flex-1">
                <label for="sort" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Sort</label>
                <select id="sort" name="sort" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="latest" @selected(request('sort', 'latest') === 'latest')>Terbaru</option>
                    <option value="client" @selected(request('sort') === 'client')>Nama Client</option>
                    <option value="batch" @selected(request('sort') === 'batch')>Batch</option>
                    <option value="bulan_asc" @selected(request('sort') === 'bulan_asc')>Bulan Jan-Des</option>
                    <option value="bulan_desc" @selected(request('sort') === 'bulan_desc')>Bulan Des-Jan</option>
                    <option value="total_high" @selected(request('sort') === 'total_high')>Total Tertinggi</option>
                    <option value="total_low" @selected(request('sort') === 'total_low')>Total Terendah</option>
                    <option value="status" @selected(request('sort') === 'status')>Status</option>
                </select>
            </div>

            <div class="flex shrink-0 gap-2">
                <button type="submit" class="inline-flex h-12 items-center rounded-xl bg-[#5f78dd] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                    Filter
                </button>
                @if(request()->hasAny($activeFilters))
                    <a href="{{ route('projects.index') }}" class="inline-flex h-12 items-center rounded-xl bg-zinc-100 px-4 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-200">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <span class="text-sm text-zinc-600">Total: {{ $projects->total() }} proyek</span>
            <span class="text-xs font-semibold text-zinc-400">Sort: {{ $sortLabels[request('sort', 'latest')] ?? 'Terbaru' }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-[1080px] w-full text-sm">
                <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                    <tr>
                        <th class="px-5 py-3">No</th>
                        <th class="px-5 py-3">Nama Client</th>
                        <th class="px-5 py-3">Jenis Pekerjaan</th>
                        <th class="px-5 py-3">Bulan/Tahun</th>
                        <th class="px-5 py-3 text-center">Batch</th>
                        <th class="px-5 py-3">PM</th>
                        <th class="px-5 py-3 text-right">Total</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                @forelse ($projects as $index => $project)
                    <tr class="{{ $project->needs_progress_reminder ? 'bg-amber-50/60 hover:bg-amber-50' : 'hover:bg-zinc-50' }}">
                        <td class="px-5 py-3 text-zinc-500">{{ $projects->firstItem() + $index }}</td>
                        <td class="px-5 py-3 font-medium text-zinc-950">
                            {{ $project->client->name ?? $project->project_name }}
                            @if($project->needs_progress_reminder)
                                <div class="mt-1 inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                    Reminder: {{ $project->progress_days }} hari berjalan
                                </div>
                            @endif
                            @if($project->no_penawaran)
                                <div class="text-xs text-zinc-500">{{ $project->no_penawaran }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-zinc-600">{{ $project->jenis_pekerjaan ?? '-' }}</td>
                        <td class="px-5 py-3 text-zinc-600">
                            @if($project->bulan)
                                {{ $project->bulan }} {{ $project->tahun ?? $project->start_date?->format('Y') }}
                            @elseif($project->start_date)
                                {{ $monthNamesByNumber[(int) $project->start_date->format('n')] }} {{ $project->tahun ?? $project->start_date->format('Y') }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-5 py-3 text-center text-zinc-600">Batch {{ $project->batch ?? 1 }}</td>
                        <td class="px-5 py-3 text-zinc-600">{{ $project->projectManager->name ?? '-' }}</td>
                        <td class="px-5 py-3 text-right text-zinc-600">Rp {{ number_format($project->total_project ?? 0, 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-center">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $project->status === 'selesai' ? 'bg-emerald-50 text-emerald-700' : ($project->status === 'on-progress' ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700') }}">
                                {{ $project->status === 'on-progress' ? 'On Progress' : ucfirst($project->status) }}
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('projects.show', $project) }}"
                                   title="Detail"
                                   aria-label="Detail"
                                   class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-zinc-500 hover:bg-zinc-100 hover:text-zinc-950">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </a>

                                @if($canUpdateProject)
                                    <a href="{{ route('projects.edit', $project) }}"
                                       title="Edit"
                                       aria-label="Edit"
                                       class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-sky-700 hover:bg-sky-50 hover:text-sky-600">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 20h9" />
                                            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
                                        </svg>
                                    </a>
                                @endif

                                @if($canViewPayments)
                                    <a href="{{ route('projects.payments.index', $project) }}"
                                       title="Payment"
                                       aria-label="Payment"
                                       class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-emerald-700 hover:bg-emerald-50 hover:text-emerald-600">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect width="20" height="12" x="2" y="6" rx="2" />
                                            <circle cx="12" cy="12" r="2" />
                                            <path d="M6 12h.01M18 12h.01" />
                                        </svg>
                                    </a>
                                @endif

                                @if($canDeleteProject)
                                    <form action="{{ route('projects.destroy', $project) }}" method="POST" onsubmit="return confirm('Hapus proyek ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button title="Hapus"
                                                aria-label="Hapus"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-rose-600 hover:bg-rose-50 hover:text-rose-700">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18" />
                                                <path d="M8 6V4h8v2" />
                                                <path d="M19 6l-1 14H6L5 6" />
                                                <path d="M10 11v5" />
                                                <path d="M14 11v5" />
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-5 py-16 text-center text-zinc-500">Belum ada data proyek</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($projects->hasPages())
            <div class="border-t border-zinc-200 px-5 py-4">{{ $projects->links() }}</div>
        @endif
    </div>
</div>

<script>
const quickClientBatchMap = @json($clientBatchMap);
const quickClientName = document.getElementById('quick_client_name');
const quickBatch = document.getElementById('quick_batch');
const quickAutoBatchToggle = document.getElementById('quick_auto_batch_toggle');
const quickAutoBatchValue = document.getElementById('quick_auto_batch_value');
const quickBatchHelp = document.getElementById('quick_batch_help');

function syncQuickAutoBatch() {
    if (!quickClientName || !quickBatch || !quickAutoBatchToggle || !quickAutoBatchValue) return;

    const isAuto = quickAutoBatchToggle.checked;
    quickAutoBatchValue.value = isAuto ? '1' : '0';
    quickBatch.readOnly = isAuto;
    quickBatch.classList.toggle('bg-[#f7f9fe]', isAuto);

    if (!isAuto) {
        quickBatchHelp.innerText = 'Auto batch dimatikan, kamu bisa isi batch manual.';
        return;
    }

    const clientName = quickClientName.value.trim().toLowerCase();
    const nextBatch = quickClientBatchMap[clientName] || 1;
    quickBatch.value = nextBatch;
    quickBatchHelp.innerText = nextBatch > 1
        ? `Client ini sudah punya batch sebelumnya. Proyek baru akan masuk Batch ${nextBatch}.`
        : 'Client baru akan dimulai dari Batch 1.';
}

quickClientName?.addEventListener('input', syncQuickAutoBatch);
quickAutoBatchToggle?.addEventListener('change', syncQuickAutoBatch);
syncQuickAutoBatch();

const quickStartDate = document.getElementById('quick_start_date');
const quickProjectPeriod = document.getElementById('quick-project-period');
const projectMonthNames = @json($monthNamesByNumber);

function syncQuickProjectPeriod() {
    if (!quickStartDate?.value || !quickProjectPeriod) return;
    const [year, month] = quickStartDate.value.split('-').map(Number);
    quickProjectPeriod.innerText = `${projectMonthNames[month]} ${year}`;
}

quickStartDate?.addEventListener('change', syncQuickProjectPeriod);
syncQuickProjectPeriod();
</script>
@endsection
