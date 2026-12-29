@extends('layouts.app')

@section('title', 'Laporan Khusus')

@section('breadcrumb')
    <span>/</span>
    <span class="text-slate-800">Laporan Khusus</span>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-800">Laporan Khusus</h1>
            <p class="text-sm text-slate-500 mt-1">
                Daftar laporan kejadian khusus selama pertandingan.
            </p>
        </div>

        @if(auth()->user()->isWasit() || auth()->user()->isManager())
            <a href="{{ route('laporan-khusus.create') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-[#166534] hover:bg-[#14532D] text-white text-sm font-semibold">
                + Buat Laporan
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <form method="GET" action="{{ route('laporan-khusus.index') }}"
              class="grid grid-cols-1 md:grid-cols-4 gap-3">

            <input type="text"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="Cari laporan atau pertandingan..."
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">

            <input type="text"
                   name="jenis"
                   value="{{ request('jenis') }}"
                   placeholder="Filter jenis kejadian..."
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">

            <select name="status"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                @foreach(['Dilaporkan', 'Ditinjau', 'Selesai'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>
                        {{ $status }}
                    </option>
                @endforeach
            </select>

            <select name="per_page"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach([10, 25, 50] as $jumlah)
                    <option value="{{ $jumlah }}" @selected($perPage == $jumlah)>
                        {{ $jumlah }} data
                    </option>
                @endforeach
            </select>

            <div class="md:col-span-4 flex flex-wrap justify-end gap-2">
                <a href="{{ route('laporan-khusus.index') }}"
                   class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-[#166534] hover:bg-[#14532D] text-white text-sm font-semibold">
                    Terapkan Filter
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Jenis Kejadian</th>
                        <th class="px-4 py-3">Pertandingan</th>
                        <th class="px-4 py-3">Pelapor</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($laporanList as $laporan)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">
                                {{ $laporan->tanggal_laporan?->format('d M Y') ?? '-' }}
                            </td>

                            <td class="px-4 py-3 font-semibold text-slate-800">
                                {{ $laporan->jenis_kejadian }}
                            </td>

                            <td class="px-4 py-3 text-slate-600">
                                {{ $laporan->pertandingan?->nomor_pertandingan ?? '-' }}
                            </td>

                            <td class="px-4 py-3 text-slate-600">
                                {{ $laporan->pelapor?->name ?? '-' }}
                            </td>

                            <td class="px-4 py-3">
                                <x-status-badge :status="$laporan->status_laporan" />
                            </td>

                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('laporan-khusus.show', $laporan) }}"
                                   class="font-semibold text-[#166534] hover:underline">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <p class="font-semibold text-slate-700">
                                    Belum ada laporan khusus
                                </p>
                                <p class="text-xs text-slate-500 mt-1">
                                    Data laporan akan muncul setelah laporan dibuat.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-100 px-4 py-3">
            {{ $laporanList->links() }}
        </div>
    </div>
</div>
@endsection
