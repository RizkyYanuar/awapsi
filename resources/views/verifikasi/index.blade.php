@extends('layouts.app')
@section('title', 'Verifikasi Surat')
@section('page-title', 'Verifikasi Surat')
@section('content')
<section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
    <h1 class="text-lg font-bold">Menunggu pemeriksaan ({{ $suratList->total() }})</h1>
    <div class="mt-3 divide-y divide-slate-200">
        @forelse($suratList as $surat)
            <div class="flex flex-wrap items-center justify-between gap-3 py-4">
                <div class="min-w-0 break-words text-sm">
                    <h2 class="font-semibold text-green-900">{{ $surat->nama_pertandingan }}</h2>
                    <p>@include('surat_tugas.jadwal') · {{ $surat->tempat_penugasan }}</p>
                    <p class="text-slate-600">Pembuat: {{ $surat->pembuat->name }} · {{ $surat->penugasan_count }} wasit</p>
                </div>
                <a href="{{ route('verifikasi.show', $surat) }}" class="btn-primary">Periksa Surat</a>
            </div>
        @empty
            <p class="py-4">Tidak ada surat yang menunggu pemeriksaan.</p>
        @endforelse
    </div>
    {{ $suratList->links() }}
</section>
@endsection
