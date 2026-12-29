@extends('layouts.app')
@section('title', 'Detail Surat Penugasan')
@section('page-title', 'Detail Surat Penugasan')
@section('breadcrumb')
    @if(isset($pemeriksaan))
        / <a href="{{ route('verifikasi.index') }}">Verifikasi</a> / Detail
    @else
    / <a href="{{ route('surat-tugas.index') }}">Surat Penugasan</a> / Detail
    @endif
@endsection
@section('content')
<article class="max-w-5xl rounded-xl bg-white border border-slate-200 p-4 sm:p-6 space-y-5 text-sm break-words">
    <header>
        <p class="text-green-800 font-semibold">{{ $suratTugas->status_surat }}</p>
        <h1 class="text-xl font-bold my-2">{{ $suratTugas->nama_pertandingan }}</h1>
        <p>@include('surat_tugas.jadwal', ['surat' => $suratTugas]) · {{ $suratTugas->tempat_penugasan }}</p>
    </header>
    <dl class="grid gap-3 sm:grid-cols-3 border-y border-slate-200 py-4">
        <div><dt class="text-slate-600">Tanggal pembuatan</dt><dd>{{ $suratTugas->tanggal_pembuatan->locale('id')->translatedFormat('d F Y') }}</dd></div>
        <div><dt class="text-slate-600">Pembuat</dt><dd>{{ $suratTugas->pembuat->name }}</dd></div>
        <div><dt class="text-slate-600">Sekretaris</dt><dd>{{ $suratTugas->nama_sekretaris }}</dd></div>
    </dl>
    <table class="w-full text-left">
        <caption class="font-bold text-left mb-2">Daftar penugasan wasit</caption>
        <thead><tr><th>Nama</th><th>Jenjang</th><th>Peran</th></tr></thead>
        <tbody>
            @foreach($suratTugas->penugasan as $item)
                <tr class="border-t border-slate-200">
                    <td class="py-2 pr-2">{{ $item->wasit->user->name }}</td>
                    <td>{{ $item->wasit->jenjang }}</td>
                    <td>{{ $item->peran_wasit }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @foreach(['Dasar' => 'dasar', 'Memperhatikan' => 'memperhatikan', 'Untuk' => 'tujuan_penugasan'] as $label => $field)
        <section>
            <h2 class="font-bold mb-1">{{ $label }}</h2>
            <p class="whitespace-pre-line leading-relaxed">{{ $suratTugas->$field }}</p>
        </section>
    @endforeach
    <div class="flex flex-wrap items-center gap-3">
        @if(isset($pemeriksaan))
            <a class="btn-secondary" href="{{ route('verifikasi.index') }}">Kembali ke antrean</a>
        @else
            <a class="btn-secondary" href="{{ route('surat-tugas.index') }}">Kembali ke daftar</a>
            @include('surat_tugas.aksi')
        @endif
    </div>
</article>
@endsection
