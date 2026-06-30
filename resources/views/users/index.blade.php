@extends('layouts.app')

@section('title', 'Hak Akses User')
@section('eyebrow', 'Administrator')
@section('page_title', 'Hak Akses User')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-zinc-500">Kelola akun login, aktor, dan izin aksi untuk setiap user.</p>
            <div class="mt-3 flex flex-wrap gap-2 text-xs font-medium">
                @foreach($roles as $key => $label)
                    <span class="rounded-full bg-white px-3 py-1 text-zinc-600 shadow-sm ring-1 ring-zinc-200">{{ $label }}</span>
                @endforeach
            </div>
        </div>
        <a href="{{ route('users.create') }}" class="inline-flex items-center justify-center rounded-lg bg-[#5f78dd] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#405aa8]">Tambah User</a>
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">{{ session('error') }}</div>
    @endif

    <form method="GET" class="grid gap-3 rounded-lg border border-zinc-200 bg-white p-4 shadow-sm md:grid-cols-[1fr_220px_auto]">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau email"
               class="rounded-lg border-zinc-300 text-sm shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
        <select name="role" class="rounded-lg border-zinc-300 text-sm shadow-sm focus:border-[#5f78dd] focus:ring-[#5f78dd]">
            <option value="">Semua role</option>
            @foreach($roles as $key => $label)
                <option value="{{ $key }}" @selected($selectedRole === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-zinc-900 px-5 py-2 text-sm font-semibold text-white hover:bg-zinc-800">Filter</button>
    </form>

    <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                <tr>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Hak Akses</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse($users as $user)
                    <tr class="hover:bg-zinc-50">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-zinc-950">{{ $user->name }}</div>
                            <div class="text-xs text-zinc-500">{{ $user->email }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-[#eef3ff] px-3 py-1 text-xs font-semibold text-[#5f78dd]">{{ $user->roleLabel() }}</span>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">
                            {{ $user->isRole(\App\Models\User::ROLE_ADMIN) ? 'Semua akses' : count($user->permissions ?? []) . ' izin aktif' }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('users.edit', $user) }}" class="font-medium text-sky-700 hover:text-sky-600">Edit</a>
                            @if(! auth()->user()->is($user))
                                <form action="{{ route('users.destroy', $user) }}" method="POST" class="ml-3 inline" onsubmit="return confirm('Hapus user ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="font-medium text-rose-600 hover:text-rose-700">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-10 text-center text-zinc-500">Belum ada user yang cocok dengan filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
</div>
@endsection
