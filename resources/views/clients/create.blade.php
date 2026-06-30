@extends('layouts.app')

@section('title', 'Tambah Client')
@section('eyebrow', 'Master Data')
@section('page_title', 'Tambah Client')

@section('content')
<div class="max-w-xl mx-auto">
    <form action="{{ route('clients.store') }}" method="POST" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm">
        @csrf

        <div>
            <label class="text-sm font-medium text-zinc-700">Tipe Client</label>
            <select name="type" id="type" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                <option value="individual">Perorangan</option>
                <option value="company">Perusahaan</option>
            </select>
        </div>

        <div>
            <label class="text-sm font-medium text-zinc-700">Nama Client</label>
            <input name="name" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500" required>
        </div>

        <div id="companyField" class="hidden">
            <label class="text-sm font-medium text-zinc-700">Nama Perusahaan</label>
            <input name="company_name" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        </div>

        <div>
            <label class="text-sm font-medium text-zinc-700">No. HP</label>
            <input name="phone" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        </div>

        <div>
            <label class="text-sm font-medium text-zinc-700">Alamat</label>
            <textarea name="address" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
        </div>

        <div class="flex gap-2">
            <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Simpan</button>
            <a href="{{ route('clients.index') }}" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm text-zinc-700 hover:bg-zinc-50">Batal</a>
        </div>
    </form>
</div>

<script>
document.getElementById('type').addEventListener('change', function () {
    document.getElementById('companyField').classList.toggle('hidden', this.value !== 'company');
});
</script>
@endsection
