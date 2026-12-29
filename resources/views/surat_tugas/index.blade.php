@extends('layouts.app')
@section('title', 'Surat Penugasan')
@section('page-title', 'Surat Penugasan')
@section('content')
<div class="rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-bold text-lg">Surat penugasan ({{ $suratList->total() }})</h1>
        <a class="btn-primary" href="{{ route('surat-tugas.create') }}">Buat Surat Tugas</a>
    </div>
    <form action="{{ route('surat-tugas.index') }}" class="my-5 flex flex-wrap items-center gap-2">
        <input type="search" name="q" class="aw-input flex-1 min-w-0" value="{{ $q }}" aria-label="Cari surat" placeholder="Nomor surat, pertandingan, lokasi, atau wasit">
        <button class="btn-secondary">Cari</button>
        @if($q !== '')
            <a class="text-sm underline" href="{{ route('surat-tugas.index') }}">Hapus filter</a>
        @endif
    </form>
    <div class="divide-y divide-slate-200">
        @forelse($suratList as $surat)
            <div class="flex flex-wrap items-center justify-between gap-3 py-4">
                <div class="min-w-0 break-words">
                    <h2 class="font-semibold text-green-900">{{ $surat->nama_pertandingan }}</h2>
                    <p class="text-sm text-slate-600">{{ $surat->tempat_penugasan }} · {{ $surat->penugasan_count }} wasit</p>
                    <p class="text-sm">@include('surat_tugas.jadwal')</p>
                </div>
                <div class="flex flex-wrap gap-3 items-center text-sm">
                    <span>{{ $surat->status_surat }}</span>
                    @if($surat->status_surat === 'Terbit' && $surat->file_surat)
                        <a class="btn-secondary" href="{{ route('surat-tugas.pdf', $surat) }}">Unduh PDF</a>
                    @endif
                    <a class="text-green-800 underline" href="{{ route('surat-tugas.show', $surat) }}">Lihat detail</a>
                    @include('surat_tugas.aksi', ['suratTugas' => $surat])
                </div>
            </div>
        @empty
            <p class="py-6 text-sm">{{ $q !== '' ? 'Tidak ada surat yang sesuai dengan pencarian.' : 'Belum ada surat surat penugasan.' }}</p>
        @endforelse
    </div>
    @if($suratList->hasPages())
        <nav class="flex flex-wrap gap-4 mt-4 text-sm" aria-label="Halaman surat">
            @if($suratList->previousPageUrl())
                <a class="underline" href="{{ $suratList->previousPageUrl() }}">Sebelumnya</a>
            @endif
            Halaman {{ $suratList->currentPage() }} dari {{ $suratList->lastPage() }}
            @if($suratList->nextPageUrl())
                <a class="underline" href="{{ $suratList->nextPageUrl() }}">Berikutnya</a>
            @endif
        </nav>
    @endif
</div>
@endsection
