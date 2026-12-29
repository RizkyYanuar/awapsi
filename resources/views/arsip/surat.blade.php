@extends('layouts.app')
@section('title', 'Arsip Surat Tugas')
@section('page-title', 'Arsip Surat Tugas')
@section('content')
<section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <h1 class="font-bold text-lg">Surat tugas ({{ $hasil->total() }})</h1>
        <a href="{{ route('riwayat-penugasan.index') }}" class="text-green-800 underline text-sm">Riwayat Penugasan</a>
    </div>
    @include('arsip.filter', ['alamat' => route('arsip.surat')])
    <div class="divide-y divide-slate-200 border-t border-slate-200 text-sm">
        @forelse($hasil as $surat)
            <article class="py-4 space-y-2 break-words">
                <p class="text-slate-600">{{ $surat->nomor_surat ?? 'Belum bernomor' }} · {{ $surat->status_surat }}</p>
                <h2 class="font-semibold text-green-900">{{ $surat->nama_pertandingan }}</h2>
                <p>@include('surat_tugas.jadwal') · {{ $surat->tempat_penugasan }}</p>
                <p class="text-slate-600">Dibuat oleh {{ $surat->pembuat->name }} pada {{ $surat->tanggal_pembuatan->locale('id')->translatedFormat('d F Y') }}
                    @if($surat->tanggal_terbit)
                        · Terbit {{ $surat->tanggal_terbit->locale('id')->translatedFormat('d F Y') }}
                    @endif
                </p>
                <details>
                    <summary class="cursor-pointer font-semibold">Perangkat pertandingan ({{ $surat->penugasan->count() }})</summary>
                    <ul class="mt-2 space-y-1">
                        @foreach($surat->penugasan as $item)
                            <li>{{ $item->wasit->user->name }} · {{ $item->peran_wasit }}</li>
                        @endforeach
                    </ul>
                </details>
                @include('arsip.aksi')
            </article>
        @empty
            <p class="py-6">Tidak ada surat yang sesuai.</p>
        @endforelse
    </div>
    {{ $hasil->links() }}
</section>
@endsection
