@extends('layouts.app')
@section('title', 'Arsip Surat Tugas')
@section('page-title', 'Arsip Surat Tugas')
@section('content')
<section class="aw-panel overflow-hidden">
    <div class="px-5 py-4">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <h1 class="font-bold text-sm">Surat tugas ({{ $hasil->total() }})</h1>
        <a href="{{ route('riwayat-penugasan.index') }}" class="btn-tertiary">Riwayat Penugasan</a>
    </div>
    @include('arsip.filter', ['alamat' => route('arsip.surat')])
    </div>
    <div class="overflow-x-auto">
        <table class="aw-table">
            <thead>
                <tr>
                    <th>Surat tugas</th>
                    <th>Jadwal dan lokasi</th>
                    <th>Perangkat pertandingan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($hasil as $surat)
                    <tr>
                        <td class="min-w-44">
                            <div class="font-semibold text-[#172B21]">{{ $surat->nama_pertandingan }}</div>
                            <div class="mt-1 text-xs text-slate-500">{{ $surat->nomor_surat ?? 'Belum bernomor' }}</div>
                            <div class="mt-1 text-xs text-slate-500">
                                Dibuat oleh {{ $surat->pembuat->name }} pada {{ $surat->tanggal_pembuatan->locale('id')->translatedFormat('d M Y') }}
                                @if($surat->tanggal_terbit)
                                    · Terbit {{ $surat->tanggal_terbit->locale('id')->translatedFormat('d M Y') }}
                                @endif
                            </div>
                        </td>
                        <td class="min-w-40">
                            @include('surat_tugas.jadwal')
                            <div class="mt-1 text-xs text-slate-500">{{ $surat->tempat_penugasan }}</div>
                        </td>
                        <td>
                            <details>
                                <summary class="cursor-pointer font-semibold">Perangkat pertandingan ({{ $surat->penugasan->count() }})</summary>
                                <ul class="mt-2 space-y-1">
                                    @foreach($surat->penugasan as $item)
                                        <li>{{ $item->wasit->user->name }} · {{ $item->peran_wasit }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        </td>
                        <td><x-status-badge :status="$surat->status_surat" /></td>
                        <td>
                            <div class="flex flex-wrap items-center gap-2 min-w-36 text-xs">
                                @include('arsip.aksi')
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state title="Tidak ada surat yang sesuai." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-footer :paginator="$hasil" />
</section>
@endsection
