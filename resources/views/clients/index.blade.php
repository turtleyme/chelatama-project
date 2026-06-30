@extends('layouts.app')

@section('title', 'Data Client')
@section('eyebrow', 'Master Data')
@section('page_title', 'Data Client')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-zinc-500">Daftar customer proyek.</p>
        @if(auth()->user()->hasPermission('clients.create'))
            <a href="{{ route('clients.create') }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Tambah Client</a>
        @endif
    </div>

    <form method="GET" class="flex gap-2">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama / perusahaan / telp"
               class="w-72 rounded-lg border-zinc-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
        <button class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-semibold text-white hover:bg-zinc-800">Cari</button>
    </form>

    <div class="overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Tipe</th>
                    <th class="px-4 py-3">Kontak</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($clients as $client)
                    <tr class="hover:bg-zinc-50">
                        <td class="px-4 py-3 font-medium text-zinc-950">
                            {{ $client->name }}
                            @if($client->company_name)
                                <div class="text-xs text-zinc-500">{{ $client->company_name }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $client->type === 'individual' ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ ucfirst($client->type) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-zinc-600">{{ $client->phone ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            @if(auth()->user()->hasPermission('clients.update'))
                                <a href="{{ route('clients.edit', $client) }}" class="text-sky-700 hover:text-sky-600">Edit</a>
                            @endif
                            @if(auth()->user()->hasPermission('clients.delete'))
                                <form action="{{ route('clients.destroy', $client) }}" method="POST" class="ml-3 inline" onsubmit="return confirm('Hapus client ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600 hover:text-rose-700">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-10 text-center text-zinc-500">Belum ada data client</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $clients->links() }}
</div>
@endsection
