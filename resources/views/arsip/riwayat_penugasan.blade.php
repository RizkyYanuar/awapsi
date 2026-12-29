@extends('layouts.app')
@section('title', 'Riwayat Penugasan')
@section('page-title', 'Riwayat Penugasan')
@section('content')
<section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <h1 class="font-bold text-lg">{{ $wasitList === null ? 'Penugasan saya' : 'Penugasan wasit' }} ({{ $hasil->total() }})</h1>
        @if($wasitList !== null)
            <a href="{{ route('arsip.surat') }}" class="text-green-800 underline text-sm">Arsip Surat Tugas</a>
        @endif
    </div>
    @include('arsip.filter', ['alamat' => route('riwayat-penugasan.index')])
    <div class="divide-y divide-slate-200 border-t border-slate-200 text-sm">
        @forelse($hasil as $tugas)
            @php($surat = $tugas->suratTugas)
            <article class="py-4 space-y-2 break-words">
                <p class="text-slate-600">{{ $surat->nomor_surat ?? 'Belum bernomor' }} · {{ $surat->status_surat }}</p>
                <h2 class="font-semibold text-green-900">{{ $surat->nama_pertandingan }}</h2>
                <p>@include('surat_tugas.jadwal') · {{ $surat->tempat_penugasan }}</p>
                <p><strong>{{ $tugas->wasit->user->name }}</strong> · {{ $tugas->peran_wasit }}</p>
                @include('arsip.aksi')
            </article>
        @empty
            <p class="py-6">Tidak ada penugasan yang sesuai.</p>
        @endforelse
    </div>
    {{ $hasil->links() }}
</section>
@endsection
