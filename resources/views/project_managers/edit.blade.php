@extends('layouts.app')

@section('title', 'Edit Project Manager')
@section('eyebrow', 'People')
@section('page_title', 'Edit Project Manager')

@section('content')
<div class="mx-auto max-w-5xl">
    <div class="grid overflow-hidden rounded-[28px] bg-white shadow-sm lg:grid-cols-[240px_1fr]">
        <aside class="border-b border-zinc-100 bg-[#fbfcff] p-5 lg:border-b-0 lg:border-r">
            <a href="{{ route('project-managers.index') }}" class="mb-6 inline-flex items-center gap-2 text-xs font-semibold text-zinc-400 transition hover:text-[#5f78dd]">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                Back
            </a>

            <nav class="space-y-2 text-xs font-semibold">
                <a href="#profile" class="flex items-center gap-3 rounded-full border border-[#5f78dd] bg-white px-4 py-2.5 text-[#2f3848]">
                    <svg class="h-4 w-4 text-[#5f78dd]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    Edit profile
                </a>
                <a href="#contact" class="flex items-center gap-3 rounded-full px-4 py-2.5 text-zinc-500 transition hover:bg-[#eef3ff] hover:text-[#5f78dd]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v16H4z"/><path d="m4 7 8 6 8-6"/></svg>
                    Contact
                </a>
                <a href="#projects" class="flex items-center gap-3 rounded-full px-4 py-2.5 text-zinc-500 transition hover:bg-[#eef3ff] hover:text-[#5f78dd]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H10l2 2h6.5A2.5 2.5 0 0 1 21 9.5v7A2.5 2.5 0 0 1 18.5 19h-13A2.5 2.5 0 0 1 3 16.5z"/></svg>
                    Projects
                </a>
                <a href="#danger" class="mt-8 flex items-center gap-3 rounded-full px-4 py-2.5 text-rose-500 transition hover:bg-rose-50">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
                    Delete
                </a>
            </nav>
        </aside>

        <section class="p-6 sm:p-8">
            <div class="mb-8">
                <p class="text-sm font-medium text-zinc-400">Project Manager</p>
                <h1 class="mt-2 text-2xl font-semibold text-[#2f3848]">Edit Project Manager</h1>
                <p class="mt-2 max-w-xl text-sm leading-6 text-zinc-500">Perbarui data {{ $projectManager->name }} agar informasi tim tetap rapi.</p>
            </div>

            <form method="POST" action="{{ route('project-managers.update', $projectManager) }}" class="space-y-7">
                @csrf
                @method('PUT')

                @include('project_managers._form', ['projectManager' => $projectManager])

                <div id="projects" class="scroll-mt-6 rounded-2xl border border-zinc-100 p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-[#2f3848]">Assigned projects</p>
                            <p class="mt-2 text-sm leading-6 text-zinc-500">Centang proyek yang ingin dipasang ke {{ $projectManager->name }}.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="w-fit rounded-full bg-[#eef3ff] px-4 py-2 text-sm font-semibold text-[#5f78dd]">{{ $projectManager->projects()->count() }} project</span>
                            <label class="inline-flex w-fit items-center gap-2 rounded-full bg-[#eef3ff] px-4 py-2 text-xs font-semibold text-[#5f78dd]">
                                <input id="select-all-projects" type="checkbox" class="rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
                                Select all
                            </label>
                        </div>
                    </div>

                    <div class="mt-5 max-h-80 space-y-3 overflow-y-auto pr-1">
                        @forelse($projects as $project)
                            @php
                                $projectName = $project->client?->name ?? $project->project_name ?? 'Proyek';
                                $checkedProjects = old('project_ids');
                                $isChecked = is_array($checkedProjects)
                                    ? in_array($project->id, $checkedProjects)
                                    : (int) $project->project_manager_id === (int) $projectManager->id;
                            @endphp
                            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-zinc-100 bg-white p-4 transition hover:border-[#b8c6ff] hover:bg-[#fbfcff]">
                                <input type="checkbox" name="project_ids[]" value="{{ $project->id }}" @checked($isChecked) class="project-checkbox mt-1 rounded border-zinc-300 text-[#5f78dd] focus:ring-[#5f78dd]">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-[#2f3848]">{{ $projectName }}</span>
                                    <span class="mt-1 block text-xs text-zinc-400">{{ $project->jenis_pekerjaan ?? 'Jenis pekerjaan belum diisi' }} · Manager saat ini: {{ $project->projectManager->name ?? '-' }}</span>
                                </span>
                                <span class="shrink-0 rounded-full bg-[#f7f9fe] px-3 py-1 text-[11px] font-semibold text-zinc-500">Batch {{ $project->batch ?? 1 }}</span>
                            </label>
                        @empty
                            <div class="rounded-2xl bg-[#f7f9fe] p-5 text-center text-sm text-zinc-500">
                                Belum ada proyek untuk dipilih.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="rounded-xl bg-[#5f78dd] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#4b66c7]">
                        Update Project Manager
                    </button>
                    <a href="{{ route('project-managers.index') }}" class="rounded-xl bg-zinc-100 px-5 py-3 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-200">
                        Batal
                    </a>
                </div>
            </form>

            <div id="danger" class="mt-8 scroll-mt-6 rounded-2xl border border-rose-100 bg-rose-50 p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-rose-700">Delete project manager</p>
                        <p class="mt-2 text-sm leading-6 text-rose-600">Hapus data ini jika sudah tidak digunakan. Pastikan project terkait sudah dicek terlebih dahulu.</p>
                    </div>
                    <form method="POST" action="{{ route('project-managers.destroy', $projectManager) }}" onsubmit="return confirm('Hapus project manager ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-xl bg-rose-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700">
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const selectAllProjects = document.getElementById('select-all-projects');
const projectCheckboxes = [...document.querySelectorAll('.project-checkbox')];

function syncSelectAllProjects() {
    if (!selectAllProjects || projectCheckboxes.length === 0) return;

    const checkedCount = projectCheckboxes.filter((checkbox) => checkbox.checked).length;
    selectAllProjects.checked = checkedCount === projectCheckboxes.length;
    selectAllProjects.indeterminate = checkedCount > 0 && checkedCount < projectCheckboxes.length;
}

selectAllProjects?.addEventListener('change', () => {
    projectCheckboxes.forEach((checkbox) => {
        checkbox.checked = selectAllProjects.checked;
    });
    syncSelectAllProjects();
});

projectCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', syncSelectAllProjects));
syncSelectAllProjects();
</script>
@endsection
