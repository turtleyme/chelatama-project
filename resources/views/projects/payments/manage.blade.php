@extends('layouts.app')

@section('title', 'Kelola Pembayaran')

@section('content')
<h2 class="text-lg font-semibold mb-4">
    Proyek: {{ $project->no_penawaran }}
</h2>

@if(session('success'))
    <div class="mb-3 text-green-400">
        {{ session('success') }}
    </div>
@endif

<form method="POST"
      action="{{ route('projects.payments.store', $project->id) }}"
      class="mb-6 space-y-3">
    @csrf

    <input name="payment_stage" placeholder="DP / Progress / Pelunasan">
    <input name="payment_method" placeholder="Transfer / Cash">
    <input type="date" name="payment_date">
    <input type="number" name="amount" placeholder="Nominal">
    <textarea name="notes" placeholder="Catatan"></textarea>

    <button type="submit">Simpan Pembayaran</button>
</form>

<h3>Riwayat Pembayaran</h3>

<ul>
@foreach($payments as $payment)
    <li>
        {{ $payment->payment_date }} -
        {{ $payment->payment_stage }} -
        Rp {{ number_format($payment->amount) }}
    </li>
@endforeach
</ul>
@endsection
