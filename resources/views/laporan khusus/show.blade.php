@extends('layouts.app')

@section('title', 'Detail Laporan Khusus')

@section('breadcrumb')
    <span>/</span>
    <a href="{{ route('laporan-khusus.index') }}" class="hover:text-[#166534]">
        Laporan Khusus
    </a>
    <span>/</span>
    <span class="text-slate-800">Detail #{{ $laporan->id }}</span>
@endsection

@section('content')
<div class="max-w-4xl space-y-5">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-800">Detail Laporan Khusus</h1>
            <p class="text-sm text-slate-500 mt-1">
                Informasi lengkap kejadian yang dilaporkan.
            </p>
        </div>

        <a href="{{ route('laporan-khusus.index') }}"
           class="text-sm font-semibold text-slate-600 hover:text-[#166534]">
            Kembali ke daftar
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-5">

        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
            <div>
                <p class="text-xs text-slate-500">Jenis Kejadian</p>
                <h2 class="text-lg font-bold text-slate-800 mt-1">
                    {{ $laporan->jenis_kejadian }}
                </h2>
            </div>

            <x-status-badge :status="$laporan->status_laporan" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-slate-100 pt-4">
            <div>
                <p class="text-xs text-slate-500">Nomor Pertandingan</p>
                <p class="text-sm font-semibold text-slate-800 mt-1">
                    {{ $laporan->pertandingan?->nomor_pertandingan ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Tanggal Pertandingan</p>
                <p class="text-sm font-semibold text-slate-800 mt-1">
                    {{ $laporan->pertandingan?->tanggal_pertandingan?->format('d M Y') ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Tanggal Laporan</p>
                <p class="text-sm font-semibold text-slate-800 mt-1">
                    {{ $laporan->tanggal_laporan?->format('d M Y') ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Pelapor</p>
                <p class="text-sm font-semibold text-slate-800 mt-1">
                    {{ $laporan->pelapor?->name ?? '-' }}
                </p>
            </div>
        </div>

        <div class="border-t border-slate-100 pt-4 space-y-4">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                    Kronologi Kejadian
                </h3>
                <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $laporan->kronologi }}</p>
            </div>

            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                    Tindakan yang Dilakukan
                </h3>
                <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $laporan->tindakan }}</p>
            </div>
        </div>

        <div class="border-t border-slate-100 pt-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                Bukti Pendukung / Lampiran
            </h3>

            @forelse($laporan->lampiran as $lampiran)
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 p-3 mb-2 rounded-lg border border-slate-200 bg-slate-50">
                    <div>
                        <p class="text-sm font-semibold text-slate-800">
                            {{ $lampiran->nama_file }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ strtoupper($lampiran->jenis_file) }}
                            @if($lampiran->ukuran_file)
                                · {{ number_format($lampiran->ukuran_file / 1024, 0) }} KB
                            @endif
                        </p>
                    </div>

                    <a href="{{ route('laporan-khusus.lampiran', $lampiran) }}"
                       class="text-sm font-semibold text-[#166534] hover:underline">
                        Unduh
                    </a>
                </div>
            @empty
                <p class="text-sm text-slate-400">
                    Tidak ada lampiran bukti pendukung.
                </p>
            @endforelse
        </div>

        @if(auth()->user()->isKetua() || auth()->user()->isManager())
            <form method="POST"
                  action="{{ route('laporan-khusus.status', $laporan) }}"
                  class="border-t border-slate-100 pt-4 flex flex-col sm:flex-row sm:items-center sm:justify-end gap-3">
                @csrf
                @method('PATCH')

                <label for="status_laporan" class="text-sm font-semibold text-slate-700">
                    Perbarui Status
                </label>

                <select name="status_laporan"
                        id="status_laporan"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(['Dilaporkan', 'Ditinjau', 'Selesai'] as $status)
                        <option value="{{ $status }}"
                            @selected($laporan->status_laporan === $status)>
                            {{ $status }}
                        </option>
                    @endforeach
                </select>

                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-[#166534] hover:bg-[#14532D] text-white text-sm font-semibold">
                    Simpan Status
                </button>
            </form>
        @endif
    </div>
</div>
@endsection
