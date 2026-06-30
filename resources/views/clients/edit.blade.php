@extends('layouts.app')

@section('title', 'Edit Client')
@section('eyebrow', 'Master Data')
@section('page_title', 'Edit Client')

@section('content')
<div class="max-w-xl mx-auto">
    <form action="{{ route('clients.update', $client) }}" method="POST" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm">
        @csrf
        @method('PUT')

        <div>
            <label class="text-sm font-medium text-zinc-700">Tipe Client</label>
            <select name="type" id="type" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                <option value="individual" @selected(old('type', $client->type) === 'individual')>Perorangan</option>
                <option value="company" @selected(old('type', $client->type) === 'company')>Perusahaan</option>
            </select>
        </div>

        <div>
            <label class="text-sm font-medium text-zinc-700">Nama Client</label>
            <input name="name" value="{{ old('name', $client->name) }}" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500" required>
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div id="companyField">
            <label class="text-sm font-medium text-zinc-700">Nama Perusahaan</label>
            <input name="company_name" value="{{ old('company_name', $client->company_name) }}" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        </div>

        <div>
            <label class="text-sm font-medium text-zinc-700">No. HP</label>
            <input name="phone" value="{{ old('phone', $client->phone) }}" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        </div>

        <div>
            <label class="text-sm font-medium text-zinc-700">Email</label>
            <input type="email" name="email" value="{{ old('email', $client->email) }}" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label class="text-sm font-medium text-zinc-700">Alamat</label>
            <textarea name="address" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('address', $client->address) }}</textarea>
        </div>

        <div>
            <label class="text-sm font-medium text-zinc-700">Catatan</label>
            <textarea name="notes" class="mt-1 w-full rounded-md border-zinc-300 text-zinc-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('notes', $client->notes) }}</textarea>
        </div>

        <div class="flex gap-2">
            <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Update</button>
            <a href="{{ route('clients.index') }}" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm text-zinc-700 hover:bg-zinc-50">Batal</a>
        </div>
    </form>
</div>

<script>
const type = document.getElementById('type');
const companyField = document.getElementById('companyField');
function toggleCompanyField() {
    companyField.classList.toggle('hidden', type.value !== 'company');
}
type.addEventListener('change', toggleCompanyField);
toggleCompanyField();
</script>
@endsection
