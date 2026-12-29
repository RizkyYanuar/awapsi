@extends('layouts.app')

@section('title', 'Riwayat Penugasan')
@section('page-title', 'Riwayat Penugasan Wasit')

@section('breadcrumb')
    <span>/</span>
    <span class="text-[#172B21] font-medium">Riwayat Penugasan</span>
@endsection

@section('content')
<div class="space-y-4">
    <x-table-toolbar
        :action="route('riwayat-penugasan.index')"
        search-placeholder="Cari nama pertandingan, nomor surat, wasit, atau peran..."
        :per-page="$hasil->perPage()"
    >
        @if(!auth()->user()->isWasit())
            <select name="wasit_id" class="aw-input min-h-[40px]">
                <option value="">Semua Wasit</option>
                @foreach($wasitList as $w)
                    <option value="{{ $w->id }}" @selected(request('wasit_id') == $w->id)>{{ $w->user->name }}</option>
                @endforeach
            </select>
            <select name="status" class="aw-input min-h-[40px]">
                <option value="">Semua Status Surat</option>
                @foreach(['Draft', 'Diajukan', 'Perlu Revisi', 'Terbit'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
            @endif
    </x-table-toolbar>
    <details class="text-xs text-[#64748B]" @if(request()->hasAny(['tanggal','peran','nomor'])) open @endif>
        <summary>Filter tambahan</summary>
        <form class="mt-2 flex flex-wrap gap-2" method="GET">
            @foreach(['q','status','wasit_id','per_page'] as $key)
                @if(isset($filter[$key]))
                    <input type="hidden" name="{{ $key }}" value="{{ $filter[$key] }}">
                @endif
            @endforeach
            <label>Nomor surat<input class="aw-input" name="nomor" value="{{ request('nomor') }}"></label>
            <label>Tanggal pertandingan<input class="aw-input" type="date" name="tanggal" value="{{ request('tanggal') }}"></label>
            <label>Peran<select class="aw-input" name="peran"><option value="">Semua peran</option>
                @foreach($peranList as $peran)
                    <option @selected(request('peran') === $peran)>{{ $peran }}</option>
                @endforeach
            </select></label>
            <button class="btn-secondary self-end">Terapkan</button>
        </form>
    </details>

    <div class="aw-panel overflow-hidden">
        <div class="px-5 py-3 border-b border-[#E2E8F0] bg-[#F8FAF8] text-xs text-[#64748B]">
            Riwayat menampilkan penugasan berdasarkan jadwal pertandingan.
        </div>
        <div class="overflow-x-auto">
            <table class="aw-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Wasit</th>
                        <th>Peran</th>
                        <th>Pertandingan / Kegiatan</th>
                        <th>Status Surat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($hasil as $r)
                        <tr>
                            <td class="whitespace-nowrap text-xs text-[#64748B]">{{ $r->tanggal_kegiatan }}</td>
                            <td class="font-semibold text-[#172B21]">{{ $r->wasit->user->name }}</td>
                            <td>{{ $r->peran_wasit }}</td>
                            <td>{{ $r->nama_kegiatan }}<div class="text-xs text-[#64748B]">{{ $r->lokasi_kegiatan }} · {{ $r->suratTugas->nomor_surat }}</div></td>
                            <td class="whitespace-nowrap"><x-status-badge :status="$r->suratTugas->status_surat" /></td>
                            <td class="whitespace-nowrap text-xs">
                                @include('arsip.aksi', ['surat' => $r->suratTugas])
                            </td>
                        </tr>
                    @empty
                        @php $hasFilterRiwayat = request()->filled('q') || request()->filled('wasit_id') || request()->filled('status'); @endphp
                        <tr><td colspan="6"><x-empty-state :title="$hasFilterRiwayat ? 'Tidak ada data yang sesuai dengan pencarian.' : 'Belum ada data yang tersedia.'" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pagination-footer :paginator="$hasil" />
    </div>
</div>
@endsection
