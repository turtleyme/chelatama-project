@extends('layouts.app')

@section('title', 'Pembayaran Proyek')
@section('eyebrow', 'Proyek')
@section('page_title', 'Detail Pembayaran')

@section('content')
@php
    $clientName = $project->client->name ?? $project->project_name;
    $workTypes = $project->workTypes->pluck('name')->filter()->implode(', ') ?: ($project->jenis_pekerjaan ?? '-');
    $hasProjectTotal = (float) ($project->total_project ?? 0) > 0;
    $paidPercent = $hasProjectTotal ? min(100, round(($project->total_paid / $project->total_project) * 100)) : null;
    $inputClass = 'mt-2 block w-full rounded-2xl border-zinc-200 bg-white px-4 py-3 text-sm text-[#2f3848] shadow-sm transition focus:border-[#5f78dd] focus:ring-[#5f78dd]';
    $labelClass = 'text-xs font-semibold uppercase tracking-wide text-zinc-500';
    $canCreatePayment = auth()->user()->hasPermission('payments.create');
    $canUpdatePayment = auth()->user()->hasPermission('payments.update');
    $canDeletePayment = auth()->user()->hasPermission('payments.delete');
    $canUpdateProject = auth()->user()->hasPermission('projects.update');
@endphp

<div class="mx-auto min-w-0 max-w-7xl space-y-6">
    <section class="rounded-[28px] bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-sm font-medium text-zinc-400">Detail pembayaran proyek</p>
                <h1 class="mt-2 text-2xl font-semibold text-[#2f3848]">{{ $clientName }}</h1>
                <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                    <span class="rounded-full bg-[#eef3ff] px-3 py-1 text-[#5f78dd]">Batch {{ $project->batch ?? 1 }}</span>
                    <span class="rounded-full bg-zinc-100 px-3 py-1 text-zinc-600">{{ $project->no_penawaran ?? 'Tanpa nomor penawaran' }}</span>
                    <span class="rounded-full bg-zinc-100 px-3 py-1 text-zinc-600">{{ $project->projectManager->name ?? 'Tanpa PM' }}</span>
                </div>
                <p class="mt-4 max-w-3xl text-sm leading-6 text-zinc-500">{{ $workTypes }}</p>
            </div>

            <div class="flex flex-wrap gap-3">
                @if(auth()->user()->hasPermission('payments.view'))
                    <a href="{{ route('payments.index', ['project_id' => $project->id]) }}" class="inline-flex h-11 items-center justify-center rounded-xl bg-[#eef3ff] px-4 text-sm font-semibold text-[#5f78dd] transition hover:bg-[#dfe7ff]">
                        Tambah dari Menu
                    </a>
                    <a href="{{ route('payments.index') }}" class="inline-flex h-11 items-center justify-center rounded-xl bg-zinc-100 px-4 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-200">
                        Kembali
                    </a>
                @endif
            </div>
        </div>

        <div class="mt-6 grid gap-4 md:grid-cols-4">
            <div class="rounded-2xl bg-[#eef3ff] p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#5f78dd]">Progress bayar</p>
                <p class="mt-2 text-2xl font-semibold text-[#2f3848]">{{ $paidPercent !== null ? $paidPercent.'%' : '-' }}</p>
                <div class="mt-4 h-2 rounded-full bg-white">
                    <div class="h-2 rounded-full bg-[#5f78dd]" style="width: {{ $paidPercent ?? 0 }}%"></div>
                </div>
            </div>
            <div class="rounded-2xl bg-white p-5 ring-1 ring-zinc-100">
                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-400">Total proyek</p>
                <p class="mt-3 text-lg font-semibold text-[#2f3848]">Rp {{ number_format($project->total_project ?? 0, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-emerald-50 p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Total dibayar</p>
                <p class="mt-3 text-lg font-semibold text-emerald-700">Rp {{ number_format($project->total_paid, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl bg-rose-50 p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-rose-600">Outstanding</p>
                <p class="mt-3 text-lg font-semibold text-rose-700">{{ $hasProjectTotal ? 'Rp '.number_format($project->outstanding_balance, 0, ',', '.') : '-' }}</p>
            </div>
        </div>

        @if(! $hasProjectTotal && $project->total_paid > 0)
            <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
                Total proyek belum diisi, sehingga progress dan outstanding belum dapat dihitung.
                @if($canUpdateProject)
                    <a href="{{ route('projects.edit', ['project' => $project, 'return_to' => 'project_payments']) }}" class="font-semibold underline underline-offset-2">Isi total proyek sekarang</a>.
                @endif
            </div>
        @endif
    </section>

    @if(session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <section class="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,420px)_minmax(0,1fr)]">
        @if($canCreatePayment)
        <div class="min-w-0 rounded-[24px] bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-[#2f3848]">Tambah Pembayaran</h2>
                    <p class="mt-2 text-sm text-zinc-500">Input progress atau pelunasan untuk proyek yang sedang dibuka.</p>
                </div>
                @if($canUpdateProject)
                    <a href="{{ route('projects.edit', ['project' => $project, 'return_to' => 'project_payments']) }}" class="inline-flex h-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 px-4 text-sm font-semibold text-sky-700 ring-1 ring-sky-100 transition hover:bg-sky-100">
                        Edit Proyek
                    </a>
                @endif
            </div>

            <form action="{{ route('projects.payments.store', $project) }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="payment_stage" class="{{ $labelClass }}">Jenis</label>
                    <select id="payment_stage" name="payment_stage" class="{{ $inputClass }}" required>
                        <option value="dp" @selected(old('payment_stage') === 'dp')>DP</option>
                        <option value="progress" @selected(old('payment_stage', 'progress') === 'progress')>Progress</option>
                        <option value="pelunasan" @selected(old('payment_stage') === 'pelunasan')>Pelunasan</option>
                    </select>
                    <x-input-error :messages="$errors->get('payment_stage')" class="mt-2" />
                </div>

                <div>
                    <label for="amount" class="{{ $labelClass }}">Nominal</label>
                    <input id="amount" type="number" name="amount" value="{{ old('amount') }}" min="1" class="{{ $inputClass }}" required>
                    <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                </div>

                <div>
                    <label for="revised_total_project" class="{{ $labelClass }}">Revisi Total Proyek</label>
                    <input id="revised_total_project" type="number" name="revised_total_project" value="{{ old('revised_total_project') }}" min="0" placeholder="{{ (int) ($project->total_project ?? 0) }}" class="{{ $inputClass }}">
                    <p class="mt-1 text-xs text-zinc-400">Kosongkan jika total proyek tidak berubah. Saat diisi, outstanding langsung mengikuti total baru.</p>
                    <x-input-error :messages="$errors->get('revised_total_project')" class="mt-2" />
                </div>

                <div>
                    <label for="payment_date" class="{{ $labelClass }}">Tanggal</label>
                    <input id="payment_date" type="date" name="payment_date" min="2025-01-01" value="{{ old('payment_date', now()->format('Y-m-d')) }}" class="{{ $inputClass }}" required>
                    <x-input-error :messages="$errors->get('payment_date')" class="mt-2" />
                </div>

                <div>
                    <label for="payment_account_id" class="{{ $labelClass }}">Rekening pembayaran</label>
                    <select id="payment_account_id" name="payment_account_id" class="{{ $inputClass }}">
                        <option value="">Pilih rekening</option>
                        @foreach($paymentAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('payment_account_id') == $account->id)>{{ $account->displayName() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('payment_account_id')" class="mt-2" />
                </div>

                <div>
                    <label for="payment_destination" class="{{ $labelClass }}">Bank/tujuan manual</label>
                    <select id="payment_destination" name="payment_destination" class="{{ $inputClass }}">
                        <option value="">Pilih</option>
                        @foreach(['BCA', 'BNI', 'BRI', 'Mandiri', 'Cash', 'Lainnya'] as $destination)
                            <option value="{{ $destination }}" @selected(old('payment_destination') === $destination)>{{ $destination }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('payment_destination')" class="mt-2" />
                </div>

                <div>
                    <label for="account_name" class="{{ $labelClass }}">Atas nama manual</label>
                    <input id="account_name" name="account_name" value="{{ old('account_name') }}" placeholder="Opsional jika tidak pilih rekening" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('account_name')" class="mt-2" />
                </div>

                <div>
                    <label for="account_number" class="{{ $labelClass }}">No/Rekening manual</label>
                    <input id="account_number" name="account_number" value="{{ old('account_number') }}" placeholder="Opsional jika tidak pilih rekening" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('account_number')" class="mt-2" />
                </div>

                <div>
                    <label for="note" class="{{ $labelClass }}">Catatan</label>
                    <textarea id="note" name="note" rows="3" class="{{ $inputClass }}">{{ old('note') }}</textarea>
                    <x-input-error :messages="$errors->get('note')" class="mt-2" />
                </div>

                <div>
                    <label for="proof" class="{{ $labelClass }}">Bukti transfer</label>
                    <input id="proof" type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="mt-2 block w-full rounded-2xl border border-dashed border-zinc-200 bg-zinc-50 p-3 text-sm text-zinc-600 file:mr-4 file:rounded-xl file:border-0 file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[#5f78dd]">
                    <x-input-error :messages="$errors->get('proof')" class="mt-2" />
                </div>

                <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-xl bg-[#5f78dd] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                    Simpan Pembayaran
                </button>
            </form>
        </div>
        @endif

        <div class="min-w-0 space-y-6">
            <div class="overflow-hidden rounded-[24px] bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-[#2f3848]">Riwayat Pembayaran</h2>
                    <span class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-500">{{ $project->payments->count() }} transaksi</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-[1040px] w-full text-sm">
                        <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3">Masuk Ke</th>
                                <th class="px-4 py-3">Atas Nama</th>
                                <th class="px-4 py-3">Rekening</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                                <th class="px-4 py-3">Bukti</th>
                                <th class="px-4 py-3">Catatan</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            @forelse($project->payments as $payment)
                                <tr class="hover:bg-zinc-50/70">
                                    <td class="px-4 py-4 text-zinc-600">{{ $payment->payment_date?->format('d M Y') }}</td>
                                    <td class="px-4 py-4">
                                        <span class="rounded-full bg-[#eef3ff] px-3 py-1 text-xs font-semibold text-[#5f78dd]">{{ strtoupper($payment->payment_stage ?? 'progress') }}</span>
                                    </td>
                                    <td class="px-4 py-4 text-zinc-600">{{ $payment->payment_destination ?? '-' }}</td>
                                    <td class="px-4 py-4 text-zinc-600">{{ $payment->account_name ?? '-' }}</td>
                                    <td class="px-4 py-4 text-zinc-600">{{ $payment->account_number ?? '-' }}</td>
                                    <td class="px-4 py-4 text-right font-semibold text-[#2f3848]">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-4">
                                        @if($payment->proof_path)
                                            <a href="{{ asset('storage/'.$payment->proof_path) }}" target="_blank" class="font-semibold text-emerald-700 hover:text-emerald-600">Lihat</a>
                                        @else
                                            <span class="text-zinc-400">-</span>
                                        @endif
                                    </td>
                                    <td class="max-w-[220px] truncate px-4 py-4 text-zinc-600">{{ $payment->note ?? '-' }}</td>
                                    <td class="px-4 py-4 text-right">
                                        <div class="flex justify-end gap-2">
                                            @if($canUpdatePayment)
                                                <a href="{{ route('payments.edit', $payment) }}" class="inline-flex h-9 items-center rounded-xl bg-[#eef3ff] px-3 text-xs font-semibold text-[#5f78dd] transition hover:bg-[#dfe7ff]">Edit</a>
                                            @endif
                                            @if($canDeletePayment)
                                                <form action="{{ route('payments.destroy', $payment) }}" method="POST" onsubmit="return confirm('Hapus pembayaran ini?')">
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
                                    <td colspan="9" class="px-4 py-12 text-center text-zinc-500">Belum ada pembayaran.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-[24px] bg-white shadow-sm">
                <div class="border-b border-zinc-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-[#2f3848]">Riwayat Update Proyek</h2>
                </div>
                <div class="divide-y divide-zinc-100">
                    @forelse($project->logs as $log)
                        <div class="px-5 py-4 text-sm">
                            <p class="font-medium text-[#2f3848]">{{ $log->description }}</p>
                            <p class="mt-1 text-xs text-zinc-400">{{ $log->created_at->format('d M Y H:i') }}</p>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-sm text-zinc-500">Belum ada riwayat update proyek.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
