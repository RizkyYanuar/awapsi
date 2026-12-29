@can('submit', $suratTugas)
    <form method="POST" action="{{ route('surat-tugas.ajukan', $suratTugas) }}"
          onsubmit="return confirm('Ajukan surat kepada Ketua? Surat tidak dapat diubah selama pemeriksaan.')">
        @csrf
        <button type="submit" class="btn-primary">{{ $suratTugas->pernah_diajukan ? 'Ajukan Ulang' : 'Ajukan ke Ketua' }}</button>
    </form>
@endcan
@can('update', $suratTugas)
    <a class="btn-secondary" href="{{ route('surat-tugas.edit', $suratTugas) }}">Ubah</a>
@endcan
@can('delete', $suratTugas)
    <form method="POST" action="{{ route('surat-tugas.destroy', $suratTugas) }}"
          data-nama="{{ $suratTugas->nama_pertandingan }}"
          onsubmit="return confirm('Hapus draft “' + this.dataset.nama + '” beserta daftar wasitnya? Tindakan ini tidak dapat dibatalkan.')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn-danger">Hapus Draft</button>
    </form>
@endcan
