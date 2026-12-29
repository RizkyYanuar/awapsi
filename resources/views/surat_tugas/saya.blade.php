@extends('layouts.app')
@section('title', 'Surat Tugas Saya')
@section('page-title', 'Surat Tugas Saya')
@section('content')
<section class="aw-panel overflow-hidden">
    <div class="px-5 py-4">
    @if(!$penugasan)
        <p>Profil wasit belum terhubung ke akun Anda. Hubungi Ketua AWAPSI.</p>
    </div>
    @else
        <h1 class="font-bold text-sm">Surat tugas terbit ({{ $penugasan->total() }})</h1>
        <form action="{{ route('surat-tugas.saya') }}" class="mt-4 flex flex-wrap items-center gap-2">
            <input type="search" name="q" class="aw-input min-w-0 flex-1" value="{{ $q }}"
                   aria-label="Cari surat tugas" placeholder="Nomor surat, pertandingan, atau lokasi">
            <button class="btn-secondary">Cari</button>
            @if($q !== '')
                <a class="text-sm underline" href="{{ route('surat-tugas.saya') }}">Hapus filter</a>
            @endif
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="aw-table">
            <thead>
                <tr>
                    <th>Surat tugas</th>
                    <th>Jadwal dan lokasi</th>
                    <th>Peran Anda</th>
                    <th>Tanggal terbit</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($penugasan as $tugas)
                    @php($surat = $tugas->suratTugas)
                    <tr>
                        <td class="min-w-44">
                            <div class="font-semibold text-[#172B21]">{{ $surat->nama_pertandingan }}</div>
                            <div class="mt-1 text-xs text-slate-500">{{ $surat->nomor_surat ?? 'Belum bernomor' }}</div>
                        </td>
                        <td class="min-w-40">
                            @include('surat_tugas.jadwal')
                            <div class="mt-1 text-xs text-slate-500">{{ $surat->tempat_penugasan }}</div>
                        </td>
                        <td>{{ $tugas->peran_wasit }}</td>
                        <td>{{ $surat->tanggal_terbit?->locale('id')->translatedFormat('d M Y') }}</td>
                        <td>
                            <div class="flex flex-wrap items-center gap-2 min-w-36 text-xs">
                                @include('surat_tugas.aksi_pdf')
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty-state title="Tidak ada surat yang sesuai." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-footer :paginator="$penugasan" />
    @endif

</section>
@endsection
