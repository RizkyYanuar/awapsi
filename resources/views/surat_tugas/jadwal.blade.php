{{ $surat->tanggal_mulai?->locale('id')->translatedFormat('d F Y') ?? 'Belum dijadwalkan' }}
@if($surat->tanggal_selesai && !$surat->tanggal_mulai?->isSameDay($surat->tanggal_selesai))
    – {{ $surat->tanggal_selesai->locale('id')->translatedFormat('d F Y') }}
@endif
