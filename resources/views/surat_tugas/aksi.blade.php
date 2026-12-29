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
