@extends('layouts.app')
@section('title', 'Surat Tugas Saya')
@section('page-title', 'Surat Tugas Saya')
@section('content')
<section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
    @if(!$penugasan)
        <p>Profil wasit belum terhubung ke akun Anda. Hubungi Ketua AWAPSI.</p>
    @else
        <h1 class="text-lg font-bold">Surat tugas terbit ({{ $penugasan->total() }})</h1>
        <form action="{{ route('surat-tugas.saya') }}" class="my-5 flex flex-wrap items-center gap-2">
            <input type="search" name="q" class="aw-input min-w-0 flex-1" value="{{ $q }}"
                   aria-label="Cari surat tugas" placeholder="Nomor surat, pertandingan, atau lokasi">
            <button class="btn-secondary">Cari</button>
            @if($q !== '')
                <a class="text-sm underline" href="{{ route('surat-tugas.saya') }}">Hapus filter</a>
            @endif
        </form>
        <div class="divide-y divide-slate-200">
            @forelse($penugasan as $tugas)
                @php($surat = $tugas->suratTugas)
                <article class="flex flex-wrap items-center justify-between gap-3 py-5 text-sm">
                    <div class="min-w-0 space-y-1 break-words">
                        <p class="text-xs text-slate-600">{{ $surat->nomor_surat }} · Terbit {{ $surat->tanggal_terbit?->locale('id')->translatedFormat('d F Y') }}</p>
                        <h2 class="text-base font-bold text-green-900">{{ $surat->nama_pertandingan }}</h2>
                        <p>@include('surat_tugas.jadwal') · {{ $surat->tempat_penugasan }}</p>
                        <p>Peran Anda: <strong>{{ $tugas->peran_wasit }}</strong></p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @include('surat_tugas.aksi_pdf')
                    </div>
                </article>
            @empty
                <p class="py-4 text-sm">{{ $q !== '' ? 'Tidak ada surat yang sesuai dengan pencarian.' : 'Belum ada surat tugas yang terbit untuk Anda.' }}</p>
            @endforelse
        </div>
        {{ $penugasan->links() }}
    @endif
</section>
@endsection
