@extends('layouts.app')

@section('title', 'Arsip Match Summary')

@section('breadcrumb')
    <span>Match Summary</span>
    <span class="mx-2">/</span>
    <span>Arsip</span>
@endsection

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Arsip Match Summary</h1>
            <p class="mt-1 text-sm text-gray-500">
                Daftar laporan pertandingan yang sudah didokumentasikan.
            </p>
        </div>

        <a href="{{ route('match-summary.index') }}"
           class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Kembali ke Match Summary
        </a>
    </div>

    {{-- Filter --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form action="{{ route('match-summary.arsip') }}" method="GET">
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-2">
                    <label for="search" class="text-sm font-medium text-gray-600">
                        Cari Arsip
                    </label>
                    <input
                        type="text"
                        name="search"
                        id="search"
                        value="{{ $search }}"
                        placeholder="Nama pertandingan, nomor surat, lokasi, atau wasit..."
                        class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-green-600 focus:ring-green-600"
                    >
                </div>

                <div>
                    <label for="tanggal_dari" class="text-sm font-medium text-gray-600">
                        Tanggal Dari
                    </label>
                    <input
                        type="date"
                        name="tanggal_dari"
                        id="tanggal_dari"
                        value="{{ $tanggalDari }}"
                        class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-green-600 focus:ring-green-600"
                    >
                </div>

                <div>
                    <label for="tanggal_sampai" class="text-sm font-medium text-gray-600">
                        Tanggal Sampai
                    </label>
                    <input
                        type="date"
                        name="tanggal_sampai"
                        id="tanggal_sampai"
                        value="{{ $tanggalSampai }}"
                        class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-green-600 focus:ring-green-600"
                    >
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <button type="submit"
                        class="rounded-lg bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">
                    Terapkan Filter
                </button>

                <a href="{{ route('match-summary.arsip') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">
                    Reset
                </a>
            </div>
        </form>
    </section>

    {{-- Daftar arsip --}}
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 p-5">
            <div>
                <h2 class="font-semibold text-gray-800">Daftar Laporan</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Hanya laporan berstatus Didokumentasikan yang ditampilkan.
                </p>
            </div>

            <form action="{{ route('match-summary.arsip') }}" method="GET"
                  class="flex items-center gap-2">
                <input type="hidden" name="search" value="{{ $search }}">
                <input type="hidden" name="tanggal_dari" value="{{ $tanggalDari }}">
                <input type="hidden" name="tanggal_sampai" value="{{ $tanggalSampai }}">

                <label for="per_page" class="text-sm text-gray-500">Tampilkan</label>
                <select name="per_page" id="per_page"
                        onchange="this.form.submit()"
                        class="rounded-lg border-gray-300 py-1.5 text-sm">
                    @foreach ([10, 25, 50] as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>
                            {{ $option }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        @if ($arsipList->isEmpty())
            <div class="p-10 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100">
                    <svg class="h-6 w-6 text-gray-400" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="1.7">
                        <path d="M4 7h16v13H4z" />
                        <path d="M2 4h20v3H2zM9 11h6" />
                    </svg>
                </div>

                <h3 class="mt-3 font-semibold text-gray-800">
                    Belum Ada Arsip Match Summary
                </h3>
                <p class="mt-1 text-sm text-gray-500">
                    Laporan yang sudah didokumentasikan akan muncul di halaman ini.
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-gray-50 text-gray-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Pertandingan</th>
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            <th class="px-5 py-3 font-medium">Lokasi</th>
                            <th class="px-5 py-3 font-medium">Wasit Utama</th>
                            <th class="px-5 py-3 font-medium">Skor Akhir</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        @foreach ($arsipList as $laporan)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-gray-800">
                                        {{ $laporan->nama_pertandingan }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ $laporan->penugasan?->suratTugas?->nomor_surat ?? '-' }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-gray-600">
                                    {{ $laporan->tanggal_pertandingan_tampil }}
                                </td>

                                <td class="px-5 py-4 text-gray-600">
                                    {{ $laporan->lokasi_pertandingan_tampil }}
                                </td>

                                <td class="px-5 py-4 text-gray-600">
                                    {{ $laporan->wasit?->user?->name ?? '-' }}
                                </td>

                                <td class="px-5 py-4">
                                    <span class="font-semibold text-gray-800">
                                        {{ $laporan->skor_akhir_a }}
                                        -
                                        {{ $laporan->skor_akhir_b }}
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        Didokumentasikan
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('match-summary.show', $laporan) }}"
                                       class="inline-flex rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-100">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-gray-100 p-5">
                {{ $arsipList->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
