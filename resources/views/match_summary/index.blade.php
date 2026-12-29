@extends('layouts.app')

@section('title', 'Match Summary')

@section('breadcrumb')
    <span>/</span>
    <span class="font-semibold text-[#172B21]">Match Summary</span>
@endsection

@section('content')
    <div class="space-y-5">

        {{-- Header halaman --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#172B21]">Match Summary</h1>
                <p class="text-xs text-[#64748B] mt-1">
                    Pengelolaan laporan hasil pertandingan dan dokumentasi wasit.
                </p>
            </div>
        </div>

        {{-- Tampilan akun Wasit --}}
        @if(auth()->user()->isWasit())

            <x-table-toolbar
                :action="route('match-summary.index')"
                search-name="search"
                search-placeholder="Cari nama pertandingan atau nomor surat..."
                :search-value="request('search')"
                :per-page="$perPage"
                :per-page-options="[10, 25, 50]"
            >
                <select name="status" class="aw-input min-h-[40px]">
                    <option value="">Semua Status</option>
                    <option value="Belum dibuat" @selected(request('status') === 'Belum dibuat')>
                        Belum Dibuat
                    </option>
                    <option value="Draft" @selected(request('status') === 'Draft')>
                        Draft
                    </option>
                    <option value="Terkirim" @selected(request('status') === 'Terkirim')>
                        Terkirim
                    </option>
                    <option value="Perlu Revisi" @selected(request('status') === 'Perlu Revisi')>
                        Perlu Revisi
                    </option>
                </select>
            </x-table-toolbar>

            <div class="aw-panel overflow-hidden">
                <div class="px-4 py-3 border-b border-[#E2E8F0]">
                    <h2 class="text-sm font-semibold text-[#172B21]">
                        Daftar Penugasan Pertandingan
                    </h2>
                    <p class="text-xs text-[#64748B] mt-1">
                        Buat Match Summary berdasarkan surat tugas yang telah diterbitkan.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-[#F8FAF8] text-[#64748B]">
                            <tr>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">No.</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Pertandingan</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Tanggal</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Lokasi</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Nomor Surat</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Status</th>
                                <th class="px-4 py-3 font-semibold text-center whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#E2E8F0]">
                            @forelse($penugasanList as $index => $penugasan)
                                @php
                                    $surat = $penugasan->suratTugas;
                                    $laporan = $penugasan->laporanWasit;
                                @endphp

                                <tr class="hover:bg-[#F8FAF8]">
                                    <td class="px-4 py-3 text-[#64748B]">
                                        {{ $penugasanList->firstItem() + $index }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-[#172B21]">
                                            {{ $surat?->nama_pertandingan ?? '-' }}
                                        </div>
                                    </td>

                                    <td class="px-4 py-3 whitespace-nowrap">
                                        {{ $surat?->tanggal_mulai
                                            ? \Illuminate\Support\Carbon::parse($surat->tanggal_mulai)->format('d/m/Y')
                                            : '-' }}
                                    </td>

                                    <td class="px-4 py-3">
                                        {{ $surat?->tempat_penugasan ?? '-' }}
                                    </td>

                                    <td class="px-4 py-3 whitespace-nowrap">
                                        {{ $surat?->nomor_surat ?? '-' }}
                                    </td>

                                    <td class="px-4 py-3">
                                        @if($laporan)
                                            <x-status-badge :status="$laporan->status_laporan" />
                                        @else
                                            <x-status-badge status="Belum dibuat" />
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 text-center">
                                        @if(!$laporan || $laporan->bisaDiubahWasit())
                                            <a
                                                href="{{ route('match-summary.create', ['penugasan_id' => $penugasan->id]) }}"
                                                class="btn-primary inline-flex items-center justify-center px-3 py-2 whitespace-nowrap"
                                            >
                                                {{ $laporan ? 'Lanjutkan' : 'Buat Laporan' }}
                                            </a>
                                        @else
                                            <span class="text-[#64748B]">Sudah dikirim</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <x-empty-state
                                            title="Belum ada penugasan"
                                            description="Belum terdapat surat tugas terbit yang menugaskan kamu sebagai Wasit Utama."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-pagination-footer :paginator="$penugasanList" />
            </div>

        {{-- Tampilan akun Ketua dan Manager --}}
        @else

            <x-table-toolbar
                :action="route('match-summary.index')"
                search-name="search"
                search-placeholder="Cari pertandingan atau nama wasit..."
                :search-value="request('search')"
                :per-page="$perPage"
                :per-page-options="[10, 25, 50]"
            >
                <select name="status" class="aw-input min-h-[40px]">
                    <option value="">Semua Status</option>
                    <option value="Draft" @selected(request('status') === 'Draft')>Draft</option>
                    <option value="Terkirim" @selected(request('status') === 'Terkirim')>Terkirim</option>
                    <option value="Perlu Revisi" @selected(request('status') === 'Perlu Revisi')>
                        Perlu Revisi
                    </option>
                    <option value="Disetujui" @selected(request('status') === 'Disetujui')>
                        Disetujui
                    </option>
                </select>
            </x-table-toolbar>

            <div class="aw-panel overflow-hidden">
                <div class="px-4 py-3 border-b border-[#E2E8F0]">
                    <h2 class="text-sm font-semibold text-[#172B21]">
                        Daftar Laporan Pertandingan
                    </h2>
                    <p class="text-xs text-[#64748B] mt-1">
                        Daftar Match Summary yang telah dibuat oleh wasit.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-[#F8FAF8] text-[#64748B]">
                            <tr>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">No.</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Pertandingan</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Tanggal</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Lokasi</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Wasit Utama</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Skor</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Status</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#E2E8F0]">
                            @forelse($laporanList as $index => $laporan)
                                <tr class="hover:bg-[#F8FAF8]">
                                    <td class="px-4 py-3 text-[#64748B]">
                                        {{ $laporanList->firstItem() + $index }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-[#172B21]">
                                            {{ $laporan->nama_pertandingan }}
                                        </div>
                                        <div class="text-[#64748B] mt-1">
                                            {{ $laporan->nomor_referensi }}
                                        </div>
                                    </td>

                                    <td class="px-4 py-3 whitespace-nowrap">
                                        {{ $laporan->tanggal_pertandingan_tampil }}
                                    </td>

                                    <td class="px-4 py-3">
                                        {{ $laporan->lokasi_pertandingan_tampil }}
                                    </td>

                                    <td class="px-4 py-3">
                                        {{ $laporan->wasit?->user?->name ?? '-' }}
                                    </td>

                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="font-semibold text-[#172B21]">
                                            {{ $laporan->skor_akhir_a ?? 0 }}
                                            -
                                            {{ $laporan->skor_akhir_b ?? 0 }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3">
                                        <x-status-badge :status="$laporan->status_laporan" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <x-empty-state
                                            title="Belum ada Match Summary"
                                            description="Laporan pertandingan yang dibuat oleh wasit akan ditampilkan di sini."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-pagination-footer :paginator="$laporanList" />
            </div>

        @endif
    </div>
@endsection
