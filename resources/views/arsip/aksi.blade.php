<div class="flex flex-wrap items-center gap-2">
    @if(auth()->user()->isManager())
        <a class="underline text-green-800" href="{{ route('surat-tugas.show', $surat) }}">Detail surat</a>
    @elseif(auth()->user()->isKetua() && $surat->status_surat !== 'Draft')
        <a class="underline text-green-800" href="{{ route('verifikasi.show', $surat) }}">Detail surat</a>
    @endif
    @include('surat_tugas.aksi_pdf')
</div>
