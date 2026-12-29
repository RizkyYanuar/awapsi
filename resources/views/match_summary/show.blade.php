@extends('layouts.app')

@section('title', 'Detail Match Summary')

@section('breadcrumb')
    <span>Match Summary</span>
    <span class="mx-2">/</span>
    <span>Detail</span>
@endsection

@section('content')
@php
    $surat = $laporan->penugasan?->suratTugas;

    $timA = $laporan->nama_tim_a ?? 'Tim A';
    $timB = $laporan->nama_tim_b ?? 'Tim B';

    $statusClass = match ($laporan->status_laporan) {
        'Terkirim' => 'bg-blue-100 text-blue-700',
        'Draft' => 'bg-gray-100 text-gray-700',
        'Perlu Revisi' => 'bg-amber-100 text-amber-700',
        'Didokumentasikan' => 'bg-green-100 text-green-700',
        default => 'bg-gray-100 text-gray-700',
    };
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Detail Match Summary</h1>
            <p class="mt-1 text-sm text-gray-500">
                Informasi hasil dan laporan pertandingan.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('match-summary.index') }}"
               class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Kembali
            </a>

            @if (auth()->user()->isWasit() && $laporan->bisaDiubahWasit())
                <a href="{{ route('match-summary.edit', $laporan) }}"
                   class="rounded-lg bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">
                    Edit Match Summary
                </a>
            @endif
        </div>
    </div>

    {{-- Status laporan --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-gray-500">Status Laporan</p>

                <span class="mt-2 inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $statusClass }}">
                    {{ $laporan->status_laporan }}
                </span>
            </div>

            <div class="text-sm text-gray-500">
                <p>
                    Dibuat:
                    {{ $laporan->created_at?->format('d/m/Y H:i') ?? '-' }}
                </p>
                <p>
                    Dikirim:
                    {{ $laporan->tanggal_pengiriman?->format('d/m/Y H:i') ?? '-' }}
                </p>
            </div>
        </div>

        @if ($laporan->catatan_revisi)
            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm font-semibold text-amber-800">Catatan Revisi</p>
                <p class="mt-1 whitespace-pre-line text-sm text-amber-700">
                    {{ $laporan->catatan_revisi }}
                </p>
            </div>
        @endif
    </section>

    {{-- Informasi pertandingan --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-800">Informasi Pertandingan</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <p class="text-sm text-gray-500">Nama Pertandingan</p>
                <p class="mt-1 font-medium text-gray-800">
                    {{ $surat?->nama_pertandingan ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Nomor Surat Tugas</p>
                <p class="mt-1 font-medium text-gray-800">
                    {{ $surat?->nomor_surat ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Tanggal Pertandingan</p>
                <p class="mt-1 font-medium text-gray-800">
                    {{ $surat?->tanggal_mulai?->format('d/m/Y') ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Lokasi</p>
                <p class="mt-1 font-medium text-gray-800">
                    {{ $surat?->tempat_penugasan ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Wasit Utama</p>
                <p class="mt-1 font-medium text-gray-800">
                    {{ $laporan->wasit?->user?->name ?? '-' }}
                </p>
            </div>
        </div>

        <div class="mt-5 border-t border-gray-100 pt-4">
            <h3 class="font-semibold text-gray-800">Perangkat Pertandingan</h3>

            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                <div class="rounded-lg bg-gray-50 p-3">
                    <p class="text-xs text-gray-500">Asisten Wasit 1</p>
                    <p class="mt-1 font-medium text-gray-800">
                        {{ $laporan->asisten_wasit_1 ?? '-' }}
                    </p>
                </div>

                <div class="rounded-lg bg-gray-50 p-3">
                    <p class="text-xs text-gray-500">Asisten Wasit 2</p>
                    <p class="mt-1 font-medium text-gray-800">
                        {{ $laporan->asisten_wasit_2 ?? '-' }}
                    </p>
                </div>

                <div class="rounded-lg bg-gray-50 p-3">
                    <p class="text-xs text-gray-500">Wasit Cadangan</p>
                    <p class="mt-1 font-medium text-gray-800">
                        {{ $laporan->wasit_pengganti ?? '-' }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Hasil pertandingan --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-800">Hasil Pertandingan</h2>
        <p class="mt-1 text-sm text-gray-500">
            Skor akhir merupakan total skor babak pertama dan kedua.
        </p>

        {{-- Skor akhir --}}
        <div class="mt-5 rounded-xl bg-gray-50 p-5">
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 text-center">
                <div>
                    <p class="break-words text-sm font-semibold text-gray-700">
                        {{ $timA }}
                    </p>
                    <p class="mt-2 text-4xl font-bold text-gray-900">
                        {{ $laporan->skor_akhir_a }}
                    </p>
                </div>

                <span class="text-sm font-semibold text-gray-400">VS</span>

                <div>
                    <p class="break-words text-sm font-semibold text-gray-700">
                        {{ $timB }}
                    </p>
                    <p class="mt-2 text-4xl font-bold text-gray-900">
                        {{ $laporan->skor_akhir_b }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Rincian skor --}}
        <div class="mt-5 overflow-x-auto">
            <table class="w-full min-w-[400px] text-sm">
                <thead>
                    <tr class="border-b text-left text-gray-500">
                        <th class="px-3 py-3">Babak</th>
                        <th class="px-3 py-3 text-center">{{ $timA }}</th>
                        <th class="px-3 py-3 text-center">{{ $timB }}</th>
                    </tr>
                </thead>

                <tbody>
                    <tr class="border-b">
                        <td class="px-3 py-3 font-medium text-gray-700">
                            Babak Pertama
                        </td>
                        <td class="px-3 py-3 text-center">
                            {{ $laporan->skor_babak_pertama_a }}
                        </td>
                        <td class="px-3 py-3 text-center">
                            {{ $laporan->skor_babak_pertama_b }}
                        </td>
                    </tr>

                    <tr class="border-b">
                        <td class="px-3 py-3 font-medium text-gray-700">
                            Babak Kedua
                        </td>
                        <td class="px-3 py-3 text-center">
                            {{ $laporan->skor_babak_kedua_a }}
                        </td>
                        <td class="px-3 py-3 text-center">
                            {{ $laporan->skor_babak_kedua_b }}
                        </td>
                    </tr>

                    <tr class="bg-gray-50">
                        <td class="px-3 py-3 font-semibold text-gray-800">
                            Skor Akhir
                        </td>
                        <td class="px-3 py-3 text-center font-bold text-gray-900">
                            {{ $laporan->skor_akhir_a }}
                        </td>
                        <td class="px-3 py-3 text-center font-bold text-gray-900">
                            {{ $laporan->skor_akhir_b }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Tambahan waktu --}}
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <div class="rounded-lg bg-gray-50 p-3">
                <p class="text-sm text-gray-500">Tambahan Waktu Babak 1</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $laporan->tambahan_waktu_babak_1 ?? 0 }} menit
                </p>
            </div>

            <div class="rounded-lg bg-gray-50 p-3">
                <p class="text-sm text-gray-500">Tambahan Waktu Babak 2</p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $laporan->tambahan_waktu_babak_2 ?? 0 }} menit
                </p>
            </div>
        </div>
    </section>

    {{-- Kartu pemain --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-800">Kartu Pemain</h2>
        <p class="mt-1 text-sm text-gray-500">
            Catatan kartu kuning dan merah selama pertandingan.
        </p>

        @if ($laporan->kartuPertandingan->isEmpty())
            <div class="mt-4 rounded-lg bg-gray-50 p-4 text-sm text-gray-500">
                Belum ada kartu pemain yang dicatat.
            </div>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[550px] text-sm">
                    <thead>
                        <tr class="border-b text-left text-gray-500">
                            <th class="px-3 py-3">Menit</th>
                            <th class="px-3 py-3">Pemain</th>
                            <th class="px-3 py-3">Nomor</th>
                            <th class="px-3 py-3">Tim</th>
                            <th class="px-3 py-3">Kartu</th>
                            <th class="px-3 py-3">Alasan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($laporan->kartuPertandingan as $kartu)
                            <tr class="border-b last:border-0">
                                <td class="px-3 py-3">{{ $kartu->menit }}'</td>

                                <td class="px-3 py-3 font-medium text-gray-800">
                                    {{ $kartu->nama_pemain }}
                                </td>

                                <td class="px-3 py-3">
                                    {{ $kartu->nomor_punggung ?: '-' }}
                                </td>

                                <td class="px-3 py-3">
                                    {{ $kartu->nama_tim ?: '-' }}
                                </td>

                                <td class="px-3 py-3">
                                    <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold
                                        {{ $kartu->jenis_kartu === 'Merah'
                                            ? 'bg-red-100 text-red-700'
                                            : 'bg-yellow-100 text-yellow-700' }}">
                                        {{ $kartu->jenis_kartu }}
                                    </span>
                                </td>

                                <td class="px-3 py-3">
                                    {{ $kartu->alasan ?: '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Catatan pertandingan --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-800">Catatan Pertandingan</h2>

        <div class="mt-4 grid gap-4 md:grid-cols-2">
            @foreach ([
                'Sikap Pemain Tim A' => $laporan->sikap_pemain_a,
                'Sikap Pemain Tim B' => $laporan->sikap_pemain_b,
                'Sikap Penonton' => $laporan->sikap_penonton,
                'Kejadian Selama Pertandingan' => $laporan->kejadian,
            ] as $label => $value)
                <div class="rounded-lg bg-gray-50 p-4">
                    <p class="text-sm font-semibold text-gray-700">{{ $label }}</p>
                    <p class="mt-2 whitespace-pre-line text-sm text-gray-600">
                        {{ $value ?: 'Tidak ada catatan.' }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Foto bukti --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-800">Foto Bukti</h2>

        @if ($laporan->fotoBukti->isEmpty())
            <div class="mt-4 rounded-lg bg-gray-50 p-4 text-sm text-gray-500">
                Belum ada foto bukti yang diunggah.
            </div>
        @else
            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($laporan->fotoBukti as $foto)
                    <a href="{{ asset('storage/' . $foto->path_file) }}"
                       target="_blank"
                       class="group overflow-hidden rounded-lg border border-gray-200">
                        <img src="{{ asset('storage/' . $foto->path_file) }}"
                             alt="{{ $foto->nama_file }}"
                             class="h-40 w-full object-cover transition group-hover:scale-105">

                        <p class="truncate p-2 text-xs text-gray-600">
                            {{ $foto->nama_file }}
                        </p>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

</div>
@endsection
