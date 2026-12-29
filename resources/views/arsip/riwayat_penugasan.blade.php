@extends('layouts.app')
@section('title', 'Riwayat Penugasan')
@section('page-title', 'Riwayat Penugasan')
@section('content')
<section class="aw-panel overflow-hidden">
    <div class="px-5 py-4">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <h1 class="font-bold text-sm">{{ $wasitList === null ? 'Penugasan saya' : 'Penugasan wasit' }} ({{ $hasil->total() }})</h1>
        @if($wasitList !== null)
            <a href="{{ route('arsip.surat') }}" class="btn-tertiary">Arsip Surat Tugas</a>
        @endif
    </div>
    @include('arsip.filter', ['alamat' => route('riwayat-penugasan.index')])
    </div>
    <div class="overflow-x-auto">
        <table class="aw-table">
            <thead>
                <tr>
                    <th>Surat tugas</th>
                    <th>Jadwal dan lokasi</th>
                    <th>Wasit dan peran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($hasil as $tugas)
                    @php($surat = $tugas->suratTugas)
                    <tr>
                        <td class="min-w-44">
                            <div class="font-semibold text-[#172B21]">{{ $surat->nama_pertandingan }}</div>
                            <div class="mt-1 text-xs text-slate-500">{{ $surat->nomor_surat ?? 'Belum bernomor' }}</div>
                        </td>
                        <td class="min-w-40">
                            @include('surat_tugas.jadwal')
                            <div class="mt-1 text-xs text-slate-500">{{ $surat->tempat_penugasan }}</div>
                        </td>
                        <td>{{ $tugas->wasit->user->name }} · {{ $tugas->peran_wasit }}</td>
                        <td><x-status-badge :status="$surat->status_surat" /></td>
                        <td>
                            <div class="flex flex-wrap items-center gap-2 min-w-36 text-xs">
                                @include('arsip.aksi')
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state title="Tidak ada penugasan yang sesuai." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-footer :paginator="$hasil" />
</section>
@endsection
