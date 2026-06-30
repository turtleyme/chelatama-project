@extends('layouts.app')

@section('title', 'Edit Pembayaran')
@section('eyebrow', 'Keuangan')
@section('page_title', 'Edit Pembayaran')

@section('content')
@php
    $currentStage = old('payment_stage', $payment->payment_stage);
    $currentStage = $currentStage === 'cicilan' ? 'progress' : $currentStage;
    $project = $payment->project;
    $clientName = $project?->client?->name ?? $project?->project_name ?? 'Proyek';
    $inputClass = 'mt-2 block w-full rounded-2xl border-zinc-200 bg-white px-4 py-3 text-sm text-[#2f3848] shadow-sm transition focus:border-[#5f78dd] focus:ring-[#5f78dd]';
    $labelClass = 'text-xs font-semibold uppercase tracking-wide text-zinc-500';
@endphp

<div class="mx-auto max-w-6xl space-y-6">
    <div class="flex flex-col gap-4 rounded-[24px] bg-white p-6 shadow-sm lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-sm font-medium text-zinc-400">Update data pembayaran</p>
            <h1 class="mt-2 text-2xl font-semibold text-[#2f3848]">{{ $clientName }}</h1>
            <p class="mt-2 text-sm text-zinc-500">
                {{ $project?->no_penawaran ?? 'Tanpa nomor penawaran' }} · Batch {{ $project?->batch ?? 1 }}
            </p>
        </div>
        <a href="{{ route('projects.show', $project) }}" class="inline-flex h-11 items-center justify-center rounded-xl bg-zinc-100 px-4 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-200">
            Kembali
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
        <form action="{{ route('payments.update', $payment) }}" method="POST" enctype="multipart/form-data" class="rounded-[24px] bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="payment_stage" class="{{ $labelClass }}">Jenis pembayaran</label>
                    <select id="payment_stage" name="payment_stage" class="{{ $inputClass }}" required>
                        <option value="dp" @selected($currentStage === 'dp')>DP</option>
                        <option value="progress" @selected($currentStage === 'progress')>Progress</option>
                        <option value="pelunasan" @selected($currentStage === 'pelunasan')>Pelunasan</option>
                    </select>
                    <x-input-error :messages="$errors->get('payment_stage')" class="mt-2" />
                </div>

                <div>
                    <label for="payment_account_id" class="{{ $labelClass }}">Rekening pembayaran</label>
                    <select id="payment_account_id" name="payment_account_id" class="{{ $inputClass }}">
                        <option value="">Pilih rekening baru</option>
                        @foreach($paymentAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('payment_account_id') == $account->id)>{{ $account->displayName() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('payment_account_id')" class="mt-2" />
                </div>

                <div>
                    <label for="payment_destination" class="{{ $labelClass }}">Masuk ke</label>
                    <select id="payment_destination" name="payment_destination" class="{{ $inputClass }}" required>
                        @foreach(['BCA', 'BNI', 'BRI', 'Mandiri', 'Cash', 'Lainnya'] as $destination)
                            <option value="{{ $destination }}" @selected(old('payment_destination', $payment->payment_destination) === $destination)>{{ $destination }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('payment_destination')" class="mt-2" />
                </div>

                <div>
                    <label for="account_name" class="{{ $labelClass }}">Atas nama</label>
                    <input id="account_name" name="account_name" value="{{ old('account_name', $payment->account_name) }}" placeholder="Nama pemilik rekening" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('account_name')" class="mt-2" />
                </div>

                <div>
                    <label for="account_number" class="{{ $labelClass }}">No/Rekening tujuan</label>
                    <input id="account_number" name="account_number" value="{{ old('account_number', $payment->account_number) }}" placeholder="Nomor rekening / tujuan" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('account_number')" class="mt-2" />
                </div>

                <div>
                    <label for="amount" class="{{ $labelClass }}">Nominal</label>
                    <input id="amount" type="number" name="amount" value="{{ old('amount', $payment->amount) }}" min="1" class="{{ $inputClass }}" required>
                    <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                </div>

                <div>
                    <label for="payment_date" class="{{ $labelClass }}">Tanggal</label>
                    <input id="payment_date" type="date" name="payment_date" min="2025-01-01" value="{{ old('payment_date', $payment->payment_date?->format('Y-m-d')) }}" class="{{ $inputClass }}" required>
                    <x-input-error :messages="$errors->get('payment_date')" class="mt-2" />
                </div>

                <div class="md:col-span-2">
                    <label for="note" class="{{ $labelClass }}">Catatan</label>
                    <textarea id="note" name="note" rows="4" class="{{ $inputClass }}">{{ old('note', $payment->note) }}</textarea>
                    <x-input-error :messages="$errors->get('note')" class="mt-2" />
                </div>

                <div class="md:col-span-2">
                    <label for="proof" class="{{ $labelClass }}">Bukti transfer</label>
                    <div class="mt-2 rounded-2xl border border-dashed border-zinc-200 bg-zinc-50 p-4">
                        <input id="proof" type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="block w-full text-sm text-zinc-600 file:mr-4 file:rounded-xl file:border-0 file:bg-[#eef3ff] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[#5f78dd] hover:file:bg-[#dfe7ff]">
                        <p class="mt-2 text-xs text-zinc-400">Format JPG, PNG, atau PDF. Maksimal 4 MB.</p>
                        @if($payment->proof_path)
                            <a href="{{ asset('storage/'.$payment->proof_path) }}" target="_blank" class="mt-3 inline-flex h-9 items-center rounded-xl bg-white px-3 text-xs font-semibold text-[#5f78dd] shadow-sm transition hover:bg-[#eef3ff]">
                                Lihat bukti saat ini
                            </a>
                        @endif
                    </div>
                    <x-input-error :messages="$errors->get('proof')" class="mt-2" />
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex h-12 items-center justify-center rounded-xl bg-[#5f78dd] px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                    Update Pembayaran
                </button>
                <a href="{{ route('projects.show', $project) }}" class="inline-flex h-12 items-center justify-center rounded-xl bg-zinc-100 px-5 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-200">
                    Batal
                </a>
            </div>
        </form>

        <aside class="space-y-4">
            <div class="rounded-[24px] bg-[#eef3ff] p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#5f78dd]">Pembayaran ini</p>
                <p class="mt-3 text-2xl font-semibold text-[#2f3848]">Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                <p class="mt-2 text-sm text-zinc-500">{{ strtoupper($payment->payment_stage ?? 'progress') }} · {{ $payment->payment_date?->format('d M Y') }}</p>
            </div>

            <div class="rounded-[24px] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-400">Ringkasan proyek</p>
                <dl class="mt-4 space-y-4 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-zinc-500">Total proyek</dt>
                        <dd class="font-semibold text-[#2f3848]">Rp {{ number_format($project?->total_project ?? 0, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-zinc-500">Sudah dibayar</dt>
                        <dd class="font-semibold text-emerald-700">Rp {{ number_format($project?->total_paid ?? 0, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-zinc-500">Outstanding</dt>
                        <dd class="font-semibold text-rose-700">Rp {{ number_format($project?->outstanding_balance ?? 0, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>
        </aside>
    </div>
</div>
@endsection
