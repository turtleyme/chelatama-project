@extends('layouts.app')

@section('title', 'Jenis Pekerjaan')
@section('eyebrow', 'Master Data')
@section('page_title', 'Jenis Pekerjaan')

@section('content')
@php
    $inputClass = 'mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-[#2f3848] shadow-sm outline-none transition placeholder:text-zinc-300 focus:border-[#b8c6ff] focus:ring-4 focus:ring-[#eef3ff]';
    $sortOptions = [
        'name' => 'Nama A-Z',
        'unit' => 'Satuan A-Z',
        'note' => 'Catatan A-Z',
        'projects_high' => 'Dipakai Terbanyak',
        'projects_low' => 'Dipakai Tersedikit',
        'newest' => 'Terbaru',
        'oldest' => 'Terlama',
    ];
@endphp

<div class="space-y-6">
    @if(session('success'))
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
    @endif

    <section class="overflow-hidden rounded-[24px] bg-white shadow-sm">
        <div class="border-b border-zinc-100 bg-[#fbfcff] px-6 py-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-[#2f3848]">Tambah Jenis Pekerjaan</h2>
                    <p class="mt-1 text-sm text-zinc-500">Kelola kategori dan pilihan jenis pekerjaan yang akan muncul sebagai checkbox di form proyek.</p>
                </div>
                <span class="w-fit rounded-full bg-[#eef3ff] px-4 py-2 text-xs font-semibold text-[#5f78dd]">Master Data</span>
            </div>
        </div>

        <form method="POST" action="{{ route('work-types.store') }}" class="grid grid-cols-1 gap-6 p-6 lg:grid-cols-[1fr_320px]">
            @csrf
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wide text-zinc-400">Nama Jenis</label>
                    <input id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Instalasi CCTV" required class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <label for="category" class="block text-xs font-semibold uppercase tracking-wide text-zinc-400">Kategori</label>
                    <input id="category" name="category" value="{{ old('category') }}" placeholder="Contoh: Elektrikal" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('category')" class="mt-2" />
                </div>
                <div>
                    <label for="unit" class="block text-xs font-semibold uppercase tracking-wide text-zinc-400">Satuan Qty</label>
                    <input id="unit" name="unit" value="{{ old('unit') }}" placeholder="m2, titik, unit" class="{{ $inputClass }}">
                    <x-input-error :messages="$errors->get('unit')" class="mt-2" />
                </div>
            </div>

            <div class="rounded-2xl border border-zinc-100 bg-[#f7f9fe] p-4">
                <label for="note" class="block text-xs font-semibold uppercase tracking-wide text-zinc-400">Catatan</label>
                <textarea id="note" name="note" rows="5" placeholder="Catatan tambahan untuk jenis pekerjaan ini" class="{{ $inputClass }}">{{ old('note') }}</textarea>
                <x-input-error :messages="$errors->get('note')" class="mt-2" />
                <div class="mt-4 flex justify-end">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-[#5f78dd] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                        Tambah Jenis
                    </button>
                </div>
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-[24px] bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-zinc-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-sm text-zinc-600">Total: {{ $workTypes->count() }} jenis</span>
                <span id="selected-work-types-label" class="rounded-full bg-[#eef3ff] px-3 py-1 text-xs font-semibold text-[#5f78dd]">0 dipilih</span>
                <form id="bulk-category-form" method="POST" action="{{ route('work-types.bulk-category') }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <input name="category" list="category-options" placeholder="Pindah ke kategori..." class="h-9 w-52 rounded-xl border-zinc-200 text-xs font-medium text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                    <datalist id="category-options">
                        @foreach($categories as $category)
                            <option value="{{ $category }}"></option>
                        @endforeach
                    </datalist>
                    <button id="bulk-category-button" type="submit" disabled class="inline-flex h-9 items-center rounded-xl bg-[#eef3ff] px-4 text-xs font-semibold text-[#9aa7df] transition enabled:text-[#5f78dd] enabled:hover:bg-[#dfe7ff] disabled:cursor-not-allowed">
                        Ubah Kategori
                    </button>
                </form>
                <form id="bulk-delete-form" method="POST" action="{{ route('work-types.bulk-destroy') }}" onsubmit="return confirm('Hapus jenis pekerjaan yang dipilih?')">
                    @csrf
                    @method('DELETE')
                    <button id="bulk-delete-button" type="submit" disabled class="inline-flex h-9 items-center rounded-xl bg-rose-50 px-4 text-xs font-semibold text-rose-300 transition enabled:text-rose-700 enabled:hover:bg-rose-100 disabled:cursor-not-allowed">
                        Hapus Terpilih
                    </button>
                </form>
            </div>
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[220px] flex-1 rounded-xl bg-[#f1f3f8] px-4 py-3">
                    <input name="search" value="{{ $search }}" type="search" placeholder="Cari jenis, kategori, satuan..." class="w-full border-0 bg-transparent p-0 text-sm text-[#2f3848] placeholder:text-zinc-400 focus:ring-0">
                </div>
                <div class="min-w-[190px]">
                    <label for="sort" class="sr-only">Sort By</label>
                    <select id="sort" name="sort" class="block h-12 w-full rounded-xl border-zinc-200 text-sm text-[#2f3848] shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
                        @foreach($sortOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($sort ?? 'name') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="inline-flex h-12 items-center rounded-xl bg-[#5f78dd] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'sort']))
                    <a href="{{ route('work-types.index') }}" class="inline-flex h-12 items-center rounded-xl bg-zinc-100 px-4 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-200">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="space-y-5 p-5">
            <label class="flex w-fit items-center gap-2 rounded-xl bg-[#f7f9fe] px-4 py-2 text-xs font-semibold text-zinc-500">
                <input id="select-all-work-types" type="checkbox" class="rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
                Pilih semua yang tampil
            </label>

            @forelse($groupedWorkTypes as $category => $categoryWorkTypes)
                <div class="overflow-hidden rounded-2xl border border-zinc-100">
                    <div class="flex flex-col gap-2 bg-[#fbfcff] px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-sm font-semibold text-[#2f3848]">{{ $category }}</h3>
                            <p class="mt-1 text-xs text-zinc-400">{{ $categoryWorkTypes->count() }} jenis pekerjaan</p>
                        </div>
                        <label class="flex w-fit items-center gap-2 rounded-xl bg-white px-3 py-2 text-xs font-semibold text-zinc-500 shadow-sm">
                            <input type="checkbox" class="category-checkbox rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
                            Pilih kategori ini
                        </label>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-sm">
                            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                                <tr>
                                    <th class="px-5 py-3"></th>
                                    <th class="px-5 py-3">Nama</th>
                                    <th class="px-5 py-3">Satuan</th>
                                    <th class="px-5 py-3">Catatan</th>
                                    <th class="px-5 py-3 text-center">Dipakai</th>
                                    <th class="px-5 py-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                @foreach($categoryWorkTypes as $workType)
                                    <tr>
                                        <td class="px-5 py-3">
                                            <input type="checkbox" value="{{ $workType->id }}" class="work-type-checkbox rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
                                        </td>
                                        <td class="px-5 py-3 font-semibold text-[#2f3848]">{{ $workType->name }}</td>
                                        <td class="px-5 py-3 text-zinc-600">{{ $workType->unit ?: '-' }}</td>
                                        <td class="px-5 py-3 text-zinc-600">{{ $workType->note ?: '-' }}</td>
                                        <td class="px-5 py-3 text-center text-zinc-600">{{ $workType->projects_count }} proyek</td>
                                        <td class="px-5 py-3">
                                            <div class="flex items-center justify-center gap-2">
                                                <details class="relative">
                                                    <summary class="grid h-9 w-9 cursor-pointer list-none place-items-center rounded-lg text-sky-700 hover:bg-sky-50">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                                    </summary>
                                                    <form method="POST" action="{{ route('work-types.update', $workType) }}" class="absolute right-0 z-20 mt-2 w-80 rounded-2xl border border-zinc-100 bg-white p-4 shadow-xl">
                                                        @csrf
                                                        @method('PUT')
                                                        <input name="name" value="{{ $workType->name }}" required class="{{ $inputClass }}">
                                                        <input name="category" value="{{ $workType->category }}" placeholder="Kategori" class="{{ $inputClass }}">
                                                        <input name="unit" value="{{ $workType->unit }}" placeholder="Satuan qty" class="{{ $inputClass }}">
                                                        <textarea name="note" rows="3" placeholder="Catatan" class="{{ $inputClass }}">{{ $workType->note }}</textarea>
                                                        <button class="mt-3 w-full rounded-xl bg-[#5f78dd] px-4 py-2.5 text-sm font-semibold text-white">Update</button>
                                                    </form>
                                                </details>
                                                <form method="POST" action="{{ route('work-types.destroy', $workType) }}" onsubmit="return confirm('Hapus jenis pekerjaan ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="grid h-9 w-9 place-items-center rounded-lg text-rose-600 hover:bg-rose-50">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5"/><path d="M14 11v5"/></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-zinc-200 px-5 py-12 text-center text-zinc-500">Belum ada jenis pekerjaan.</div>
            @endforelse
        </div>
    </section>
</div>

<script>
const selectAllWorkTypes = document.getElementById('select-all-work-types');
const workTypeCheckboxes = [...document.querySelectorAll('.work-type-checkbox')];
const categoryCheckboxes = [...document.querySelectorAll('.category-checkbox')];
const selectedWorkTypesLabel = document.getElementById('selected-work-types-label');
const bulkCategoryForm = document.getElementById('bulk-category-form');
const bulkCategoryButton = document.getElementById('bulk-category-button');
const bulkDeleteForm = document.getElementById('bulk-delete-form');
const bulkDeleteButton = document.getElementById('bulk-delete-button');

function selectedWorkTypeIds() {
    return workTypeCheckboxes
        .filter((checkbox) => checkbox.checked)
        .map((checkbox) => checkbox.value);
}

function syncCategoryCheckboxes() {
    categoryCheckboxes.forEach((categoryCheckbox) => {
        const table = categoryCheckbox.closest('.rounded-2xl')?.querySelector('table');
        const categoryItems = table ? [...table.querySelectorAll('.work-type-checkbox')] : [];
        const checkedCount = categoryItems.filter((checkbox) => checkbox.checked).length;

        categoryCheckbox.checked = checkedCount > 0 && checkedCount === categoryItems.length;
        categoryCheckbox.indeterminate = checkedCount > 0 && checkedCount < categoryItems.length;
    });
}

function syncBulkWorkTypes() {
    const checkedCount = selectedWorkTypeIds().length;

    if (selectedWorkTypesLabel) {
        selectedWorkTypesLabel.innerText = `${checkedCount} dipilih`;
    }

    if (bulkCategoryButton) {
        bulkCategoryButton.disabled = checkedCount === 0;
        bulkCategoryButton.innerText = checkedCount > 0 ? `Ubah Kategori (${checkedCount})` : 'Ubah Kategori';
    }

    if (bulkDeleteButton) {
        bulkDeleteButton.disabled = checkedCount === 0;
        bulkDeleteButton.innerText = checkedCount > 0 ? `Hapus Terpilih (${checkedCount})` : 'Hapus Terpilih';
    }

    if (selectAllWorkTypes) {
        selectAllWorkTypes.checked = checkedCount > 0 && checkedCount === workTypeCheckboxes.length;
        selectAllWorkTypes.indeterminate = checkedCount > 0 && checkedCount < workTypeCheckboxes.length;
    }

    syncCategoryCheckboxes();
}

function syncSelectedIdsToForm(form) {
    form.querySelectorAll('input[name="work_type_ids[]"]').forEach((input) => input.remove());

    selectedWorkTypeIds().forEach((id) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'work_type_ids[]';
        input.value = id;
        form.appendChild(input);
    });
}

selectAllWorkTypes?.addEventListener('change', () => {
    workTypeCheckboxes.forEach((checkbox) => {
        checkbox.checked = selectAllWorkTypes.checked;
    });
    syncBulkWorkTypes();
});

categoryCheckboxes.forEach((categoryCheckbox) => {
    categoryCheckbox.addEventListener('change', () => {
        const table = categoryCheckbox.closest('.rounded-2xl')?.querySelector('table');
        const categoryItems = table ? [...table.querySelectorAll('.work-type-checkbox')] : [];

        categoryItems.forEach((checkbox) => {
            checkbox.checked = categoryCheckbox.checked;
        });

        syncBulkWorkTypes();
    });
});

bulkCategoryForm?.addEventListener('submit', (event) => {
    if (selectedWorkTypeIds().length === 0) {
        event.preventDefault();
        return;
    }

    syncSelectedIdsToForm(bulkCategoryForm);
});

bulkDeleteForm?.addEventListener('submit', (event) => {
    if (selectedWorkTypeIds().length === 0) {
        event.preventDefault();
        return;
    }

    syncSelectedIdsToForm(bulkDeleteForm);
});

workTypeCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', syncBulkWorkTypes));
syncBulkWorkTypes();
</script>
@endsection
