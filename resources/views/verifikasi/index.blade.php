@extends('layouts.app')
@section('title', 'Verifikasi Surat')
@section('page-title', 'Verifikasi Surat')
@section('content')
<section class="aw-panel overflow-hidden">
    <div class="px-5 py-4">
    <h1 class="font-bold text-sm">Menunggu pemeriksaan ({{ $suratList->total() }})</h1>
    </div>
    <div class="overflow-x-auto">
        <table class="aw-table">
            <thead>
                <tr>
                    <th>Surat tugas</th>
                    <th>Jadwal dan lokasi</th>
                    <th>Pengaju</th>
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
                        <td>{{ $surat->pembuat->name }} · {{ $surat->penugasan_count }} wasit</td>
                        <td><x-status-badge :status="$surat->status_surat" /></td>
                        <td>
                            <div class="flex flex-wrap items-center gap-2 min-w-36 text-xs">
                                <a href="{{ route('verifikasi.show', $surat) }}" class="btn-primary">Periksa Surat</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state title="Tidak ada surat yang menunggu pemeriksaan." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-footer :paginator="$suratList" />
</section>
@endsection
