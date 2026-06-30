@extends('layouts.app')

@section('title', 'Manajemen Pembayaran')
@section('eyebrow', 'Keuangan')
@section('page_title', 'Manajemen Pembayaran')

@section('content')
@php
    $canCreatePayment = auth()->user()->hasPermission('payments.create');
    $paymentFilters = ['search', 'project_manager_id', 'jenis_pekerjaan', 'payment_status', 'start_month', 'end_month'];
@endphp

<div class="max-w-6xl mx-auto space-y-6">
    @if(session('success'))
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
    @endif

    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm text-zinc-500">Tambah pembayaran langsung dari halaman ini atau pilih proyek untuk melihat detail.</p>
            <p class="mt-1 text-xs text-zinc-400">Gunakan search dan filter untuk mempercepat pencarian data pembayaran.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('payments.pdf', request()->only($paymentFilters)) }}" class="inline-flex h-10 items-center rounded-xl bg-rose-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700">
                Cetak PDF
            </a>
            <a href="{{ route('payments.csv', request()->only($paymentFilters)) }}" class="inline-flex h-10 items-center rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                Export CSV
            </a>
        </div>
    </div>

    @if($canCreatePayment)
    <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-[#2f3848]">Rekening Pembayaran</h2>
                <p class="mt-1 text-xs text-zinc-400">Tambahkan rekening tujuan agar input pembayaran dan DP cukup pilih dari dropdown.</p>
            </div>
            <span class="w-fit rounded-full bg-[#eef3ff] px-4 py-2 text-xs font-semibold text-[#5f78dd]">{{ $allPaymentAccounts->count() }} rekening</span>
        </div>

        <form method="POST" action="{{ route('payment-accounts.store') }}" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
            @csrf
            <div>
                <label for="account_label" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Label</label>
                <input id="account_label" name="label" value="{{ old('label') }}" placeholder="BCA Utama" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
            </div>
            <div>
                <label for="account_destination" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Bank/Tujuan</label>
                <select id="account_destination" name="payment_destination" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    @foreach(['BCA', 'BNI', 'BRI', 'Mandiri', 'Cash', 'Lainnya'] as $destination)
                        <option value="{{ $destination }}" @selected(old('payment_destination') === $destination)>{{ $destination }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="master_account_name" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Atas Nama</label>
                <input id="master_account_name" name="account_name" value="{{ old('account_name') }}" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
            </div>
            <div>
                <label for="master_account_number" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">No/Rekening</label>
                <input id="master_account_number" name="account_number" value="{{ old('account_number') }}" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
            </div>
            <div class="flex items-end gap-3">
                <label class="mb-3 flex items-center gap-2 text-xs font-semibold text-zinc-500">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
                    Aktif
                </label>
                <button type="submit" class="mb-1 inline-flex h-11 items-center rounded-xl bg-[#5f78dd] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                    Tambah
                </button>
            </div>
        </form>

        @if($allPaymentAccounts->isNotEmpty())
            <div class="mt-5 overflow-x-auto rounded-xl border border-zinc-100">
                <table class="min-w-[820px] w-full text-sm">
                    <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                        <tr>
                            <th class="px-4 py-3">Label</th>
                            <th class="px-4 py-3">Bank/Tujuan</th>
                            <th class="px-4 py-3">Atas Nama</th>
                            <th class="px-4 py-3">No/Rekening</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach($allPaymentAccounts as $account)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-[#2f3848]">{{ $account->label }}</td>
                                <td class="px-4 py-3 text-zinc-600">{{ $account->payment_destination }}</td>
                                <td class="px-4 py-3 text-zinc-600">{{ $account->account_name }}</td>
                                <td class="px-4 py-3 text-zinc-600">{{ $account->account_number }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $account->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-500' }}">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-center gap-2">
                                        <details class="relative">
                                            <summary class="grid h-9 w-9 cursor-pointer list-none place-items-center rounded-lg text-sky-700 hover:bg-sky-50">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            </summary>
                                            <form method="POST" action="{{ route('payment-accounts.update', $account) }}" class="absolute right-0 z-20 mt-2 w-80 rounded-2xl border border-zinc-100 bg-white p-4 shadow-xl">
                                                @csrf
                                                @method('PUT')
                                                <input name="label" value="{{ $account->label }}" required class="mt-2 block w-full rounded-xl border-zinc-200 py-2.5 text-sm text-[#2f3848]">
                                                <select name="payment_destination" required class="mt-2 block w-full rounded-xl border-zinc-200 py-2.5 text-sm text-[#2f3848]">
                                                    @foreach(['BCA', 'BNI', 'BRI', 'Mandiri', 'Cash', 'Lainnya'] as $destination)
                                                        <option value="{{ $destination }}" @selected($account->payment_destination === $destination)>{{ $destination }}</option>
                                                    @endforeach
                                                </select>
                                                <input name="account_name" value="{{ $account->account_name }}" required class="mt-2 block w-full rounded-xl border-zinc-200 py-2.5 text-sm text-[#2f3848]">
                                                <input name="account_number" value="{{ $account->account_number }}" required class="mt-2 block w-full rounded-xl border-zinc-200 py-2.5 text-sm text-[#2f3848]">
                                                <label class="mt-3 flex items-center gap-2 text-xs font-semibold text-zinc-500">
                                                    <input type="checkbox" name="is_active" value="1" @checked($account->is_active) class="rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
                                                    Aktif
                                                </label>
                                                <button class="mt-3 w-full rounded-xl bg-[#5f78dd] px-4 py-2.5 text-sm font-semibold text-white">Update</button>
                                            </form>
                                        </details>
                                        <form method="POST" action="{{ route('payment-accounts.destroy', $account) }}" onsubmit="return confirm('Hapus rekening pembayaran ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="grid h-9 w-9 place-items-center rounded-lg text-rose-600 hover:bg-rose-50">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5"/><path d="M14 11v5"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-[#2f3848]">Tambah Pembayaran</h2>
                <p class="mt-1 text-xs text-zinc-400">Setelah disimpan, proyek yang sama tetap terpilih untuk input pembayaran berikutnya.</p>
            </div>
            @if($selectedProject)
                <div class="rounded-full bg-[#eef3ff] px-4 py-2 text-xs font-semibold text-[#5f78dd]">
                    Terpilih: {{ $selectedProject->client->name ?? $selectedProject->project_name }} - Batch {{ $selectedProject->batch ?? 1 }}
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('payments.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            @csrf

            <div class="md:col-span-2">
                <label for="quick_project_id" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Proyek</label>
                <select id="quick_project_id" name="project_id" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Pilih proyek</option>
                    @foreach($projectOptions as $projectOption)
                        <option value="{{ $projectOption->id }}" @selected((string) old('project_id', request('project_id')) === (string) $projectOption->id)>
                            {{ $projectOption->client->name ?? $projectOption->project_name }} - Batch {{ $projectOption->batch ?? 1 }} - {{ $projectOption->no_penawaran ?? 'Tanpa No Penawaran' }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('project_id')" class="mt-2" />
            </div>

            <div>
                <label for="payment_stage" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Jenis</label>
                <select id="payment_stage" name="payment_stage" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="dp" @selected(old('payment_stage') === 'dp')>DP</option>
                    <option value="progress" @selected(old('payment_stage', 'progress') === 'progress')>Progress</option>
                    <option value="pelunasan" @selected(old('payment_stage') === 'pelunasan')>Pelunasan</option>
                </select>
                <x-input-error :messages="$errors->get('payment_stage')" class="mt-2" />
            </div>

            <div>
                <label for="amount" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nominal</label>
                <input id="amount" type="number" name="amount" value="{{ old('amount') }}" min="1" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <x-input-error :messages="$errors->get('amount')" class="mt-2" />
            </div>

            <div>
                <label for="payment_date" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Tanggal</label>
                <input id="payment_date" type="date" name="payment_date" min="2025-01-01" value="{{ old('payment_date', now()->format('Y-m-d')) }}" required class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <x-input-error :messages="$errors->get('payment_date')" class="mt-2" />
            </div>

            <div>
                <label for="payment_account_id" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Rekening Pembayaran</label>
                <select id="payment_account_id" name="payment_account_id" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Pilih rekening</option>
                    @foreach($paymentAccounts as $account)
                        <option value="{{ $account->id }}" @selected(old('payment_account_id') == $account->id)>{{ $account->displayName() }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('payment_account_id')" class="mt-2" />
                <x-input-error :messages="$errors->get('payment_destination')" class="mt-2" />
            </div>

            <div>
                <label for="payment_destination" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Bank/Tujuan Manual</label>
                <select id="payment_destination" name="payment_destination" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Pilih</option>
                    @foreach(['BCA', 'BNI', 'BRI', 'Mandiri', 'Cash', 'Lainnya'] as $destination)
                        <option value="{{ $destination }}" @selected(old('payment_destination') === $destination)>{{ $destination }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="account_name" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Atas Nama Manual</label>
                <input id="account_name" name="account_name" value="{{ old('account_name') }}" placeholder="Opsional jika tidak pilih rekening" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <x-input-error :messages="$errors->get('account_name')" class="mt-2" />
            </div>

            <div>
                <label for="account_number" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">No/Rekening Manual</label>
                <input id="account_number" name="account_number" value="{{ old('account_number') }}" placeholder="Opsional jika tidak pilih rekening" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                <x-input-error :messages="$errors->get('account_number')" class="mt-2" />
            </div>

            <div>
                <label for="note" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Catatan</label>
                <input id="note" name="note" value="{{ old('note') }}" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
            </div>

            <div>
                <label for="proof" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Bukti Transfer</label>
                <input id="proof" type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-[#2f3848]">
                <x-input-error :messages="$errors->get('proof')" class="mt-2" />
            </div>

            <div class="flex items-end">
                <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-xl bg-[#5f78dd] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                    Simpan Pembayaran
                </button>
            </div>
        </form>
    </section>
    @endif

    <form method="GET" action="{{ route('payments.index') }}" class="rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[1.2fr_1fr_1fr_1fr_1fr_1fr_auto]">
            <div>
                <label for="search" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Search</label>
                <div class="relative mt-2">
                    <input
                        id="search"
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari client, proyek, no penawaran..."
                        class="block w-full rounded-xl border-zinc-200 py-3 pl-10 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]"
                    >
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                </div>
            </div>

            <div>
                <label for="project_manager_id" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Project Manager</label>
                <select id="project_manager_id" name="project_manager_id" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Semua Manager</option>
                    @foreach($projectManagers as $manager)
                        <option value="{{ $manager->id }}" @selected((string) request('project_manager_id') === (string) $manager->id)>{{ $manager->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="jenis_pekerjaan" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Jenis Pekerjaan</label>
                <select id="jenis_pekerjaan" name="jenis_pekerjaan" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Semua Jenis</option>
                    @foreach($jobTypes as $jobType)
                        <option value="{{ $jobType }}" @selected(request('jenis_pekerjaan') === $jobType)>{{ $jobType }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="payment_status" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Status Pembayaran</label>
                <select id="payment_status" name="payment_status" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <option value="">Semua Status</option>
                    <option value="outstanding" @selected(request('payment_status') === 'outstanding')>Outstanding</option>
                    <option value="unpaid" @selected(request('payment_status') === 'unpaid')>Unpaid</option>
                    <option value="on-progress" @selected(request('payment_status') === 'on-progress')>On Progress</option>
                    <option value="done" @selected(request('payment_status') === 'done')>Done</option>
                </select>
            </div>

            <div>
                <label for="start_month" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Dari Periode</label>
                <input id="start_month" type="month" name="start_month" min="2025-01" value="{{ request('start_month') }}" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
            </div>

            <div>
                <label for="end_month" class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Sampai Periode</label>
                <input id="end_month" type="month" name="end_month" min="2025-01" value="{{ request('end_month') }}" class="mt-2 block w-full rounded-xl border-zinc-200 py-3 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="inline-flex h-12 items-center rounded-xl bg-[#5f78dd] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                    Filter
                </button>
                @if(request()->hasAny($paymentFilters))
                    <a href="{{ route('payments.index') }}" class="inline-flex h-12 items-center rounded-xl bg-zinc-100 px-4 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-200">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 bg-white shadow-sm">
        <table class="min-w-[1120px] w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                <tr>
                    <th class="px-4 py-3">Nama Client</th>
                    <th class="px-4 py-3">Project Manager</th>
                    <th class="px-4 py-3">Jenis Pekerjaan</th>
                    <th class="px-4 py-3 text-center">Batch</th>
                    <th class="px-4 py-3 text-right">Total Proyek</th>
                    <th class="px-4 py-3 text-right">Terbayar</th>
                    <th class="px-4 py-3 text-right">Outstanding</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse($projects as $project)
                    @php
                        $statusLabel = match ($project->status) {
                            'selesai' => 'Done',
                            'on-progress' => 'On Progress',
                            default => 'Unpaid',
                        };

                        $statusClass = match ($project->status) {
                            'selesai' => 'bg-emerald-50 text-emerald-700',
                            'on-progress' => 'bg-sky-50 text-sky-700',
                            default => 'bg-amber-50 text-amber-700',
                        };
                    @endphp
                    <tr class="hover:bg-zinc-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-zinc-950">{{ $project->client->name ?? $project->project_name }}</div>
                            <div class="text-xs text-zinc-500">{{ $project->no_penawaran ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">{{ $project->projectManager->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ $project->jenis_pekerjaan ?? '-' }}</td>
                        <td class="px-4 py-3 text-center text-zinc-600">Batch {{ $project->batch ?? 1 }}</td>
                        <td class="px-4 py-3 text-right">Rp {{ number_format($project->total_project ?? 0, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right text-emerald-700">Rp {{ number_format($project->total_paid, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right text-rose-700">Rp {{ number_format($project->outstanding_balance, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClass }}">{{ $statusLabel }}</span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center gap-3">
                                @if($canCreatePayment)
                                    <a href="{{ route('payments.index', ['project_id' => $project->id]) }}" class="font-medium text-[#5f78dd] hover:text-[#4b66c7]">Tambah</a>
                                @endif
                                <a href="{{ route('projects.payments.index', $project) }}" class="font-medium text-emerald-700 hover:text-emerald-600">Detail</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-10 text-center text-zinc-500">Tidak ada data proyek yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $projects->links() }}
</div>
@endsection
