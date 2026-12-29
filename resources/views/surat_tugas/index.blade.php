@extends('layouts.app')
@section('title', 'Surat Penugasan')
@section('page-title', 'Surat Penugasan')
@section('content')
<section class="aw-panel overflow-hidden">
    <div class="px-5 py-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-bold text-sm">Surat penugasan ({{ $suratList->total() }})</h1>
        <a class="btn-primary" href="{{ route('surat-tugas.create') }}">Buat Surat Tugas</a>
    </div>
    <form action="{{ route('surat-tugas.index') }}" class="mt-4 flex flex-wrap items-center gap-2">
        <input type="search" name="q" class="aw-input flex-1 min-w-0" value="{{ $q }}" aria-label="Cari surat" placeholder="Nomor surat, pertandingan, lokasi, atau wasit">
        <button class="btn-secondary">Cari</button>
        @if($q !== '')
            <a class="text-sm underline" href="{{ route('surat-tugas.index') }}">Hapus filter</a>
        @endif
    </form>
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
                @forelse($suratList as $surat)
                    <tr>
                        <td class="min-w-44">
                            <div class="font-semibold text-[#172B21]">{{ $surat->nama_pertandingan }}</div>
                            <div class="mt-1 text-xs text-slate-500">{{ $surat->nomor_surat ?? 'Belum bernomor' }}</div>
                        </td>
                        <td class="min-w-40">
                            @include('surat_tugas.jadwal')
                            <div class="mt-1 text-xs text-slate-500">{{ $surat->tempat_penugasan }}</div>
                        </td>
                        <td>{{ $surat->penugasan_count }} wasit</td>
                        <td><x-status-badge :status="$surat->status_surat" /></td>
                        <td>
                            <div class="flex flex-wrap items-center gap-2 min-w-36 text-xs">
                                <a class="btn-tertiary" href="{{ route('surat-tugas.show', $surat) }}">Detail</a>
                                @include('surat_tugas.aksi_pdf')
                                @include('surat_tugas.aksi', ['suratTugas' => $surat])
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state title="Tidak ada surat yang sesuai." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-footer :paginator="$suratList" />
</section>
@endsection
