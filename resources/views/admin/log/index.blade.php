@extends('layouts.app')
@section('title', 'Log Aktivitas')

@section('content')
<h1 class="text-2xl font-bold mb-4">Log Aktivitas</h1>

<div class="bg-white rounded shadow overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-gray-200 text-left">
        <tr>
            <th class="p-3">Waktu</th>
            <th class="p-3">Pengguna</th>
            <th class="p-3">Aksi</th>
            <th class="p-3">Objek</th>
            <th class="p-3">Sekolah</th>
            <th class="p-3">Perubahan</th>
        </tr>
    </thead>
    <tbody>
    @forelse ($logs as $l)
        <tr class="border-t align-top">
            <td class="p-3 whitespace-nowrap">{{ $l->created_at->format('d/m/Y H:i') }}</td>
            <td class="p-3">{{ $l->user?->name ?? 'Sistem' }}</td>
            <td class="p-3">{{ ucfirst($l->aksi) }}</td>
            <td class="p-3">{{ $l->objek }}</td>
            <td class="p-3">{{ $l->nama_sekolah ?? '-' }}</td>
            <td class="p-3 text-xs">
                @foreach ($l->perubahan ?? [] as $kolom => $nilai)
                    <div>
                        <span class="font-mono">{{ $kolom }}</span>:
                        {{ $nilai['lama'] ?? '-' }} &rarr; {{ $nilai['baru'] ?? '-' }}
                    </div>
                @endforeach
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="p-4 text-center">Belum ada aktivitas.</td></tr>
    @endforelse
    </tbody>
</table>
</div>

<div class="mt-4">{{ $logs->links() }}</div>
@endsection