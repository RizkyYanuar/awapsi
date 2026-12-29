<div class="max-w-5xl aw-panel p-4 sm:p-6">
    <form method="POST" action="{{ $suratTugas ? route('surat-tugas.update', $suratTugas) : route('surat-tugas.store') }}" class="space-y-6">
        @csrf
        @if($suratTugas?->status_surat === 'Perlu Revisi')
            <aside class="border-l-4 border-amber-600 bg-amber-50 p-4 text-sm">
                <h2 class="font-bold">Catatan revisi Ketua</h2>
                <p class="whitespace-pre-line break-words">{{ $suratTugas->verifikasi->first()?->catatan }}</p>
            </aside>
        @endif
        @if($suratTugas)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <label for="tanggal_pembuatan" class="block text-xs font-semibold text-[#172B21] mb-1">Tanggal Pembuatan *</label>
                <input type="date" id="tanggal_pembuatan" name="tanggal_pembuatan" value="{{ old('tanggal_pembuatan', ($suratTugas?->tanggal_pembuatan ?? now('Asia/Jakarta'))->toDateString()) }}" required class="aw-input">
            </div>
            <div>
                <label for="nama_pertandingan" class="block text-xs font-semibold text-[#172B21] mb-1">Nama Pertandingan / Kegiatan *</label>
                <input type="text" id="nama_pertandingan" name="nama_pertandingan" value="{{ old('nama_pertandingan', $suratTugas?->nama_pertandingan) }}" required placeholder="Contoh: Piala Soeratin U13, U15 & U17" class="aw-input">
            </div>
            <div>
                <label for="tempat_penugasan" class="block text-xs font-semibold text-[#172B21] mb-1">Tempat Penugasan *</label>
                <input type="text" id="tempat_penugasan" name="tempat_penugasan" value="{{ old('tempat_penugasan', $suratTugas?->tempat_penugasan) }}" required placeholder="Contoh: Stdn. Si Jalak Harupat Kab. Bandung" class="aw-input">
            </div>
            <div>
                <label for="tanggal_mulai" class="block text-xs font-semibold text-[#172B21] mb-1">Tanggal Pertandingan Dimulai *</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', $suratTugas?->tanggal_mulai?->toDateString()) }}" required class="aw-input">
            </div>
            <div>
                <label for="tanggal_selesai" class="block text-xs font-semibold text-[#172B21] mb-1">Tanggal Pertandingan Berakhir *</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai', $suratTugas?->tanggal_selesai?->toDateString()) }}" required class="aw-input">
            </div>
            <div>
                <label for="nama_sekretaris" class="block text-xs font-semibold text-[#172B21] mb-1">Sekretaris Penandatangan</label>
                <input type="text" id="nama_sekretaris" name="nama_sekretaris" value="{{ old('nama_sekretaris', $suratTugas?->nama_sekretaris ?? 'Ahmad Djohara') }}" placeholder="Nama Sekretaris" class="aw-input">
            </div>
        </div>

        <div class="border-t border-[#E2E8F0] pt-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-[#172B21]">Daftar Penugasan Wasit</h3>
                    <p class="text-xs text-[#64748B]">Pilih wasit (urut A–Z) dan perannya berdasarkan rentang tanggal di atas.</p>
                </div>
                <button type="button" id="tambah" class="btn-secondary shrink-0">+ Tambah Baris</button>
            </div>

            <div id="nb-tanggal" role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                <strong>NB:</strong> Harap isi <strong>Tanggal Pertandingan Dimulai</strong> dan <strong>Tanggal Pertandingan Berakhir</strong> terlebih dahulu sebelum memilih wasit. Pilihan wasit akan aktif otomatis setelah rentang tanggal diisi.
            </div>

            <div id="penugasan-container" class="space-y-3">
                @php
                    $oldRows = old('penugasan', $suratTugas?->penugasan->toArray() ?? [['wasit_id' => '', 'peran_wasit' => 'Wasit Utama']]);
                    $oldRows = is_array($oldRows) && $oldRows ? array_values($oldRows) : [[]];
                @endphp
                @foreach($oldRows as $idx => $row)
                    <div class="penugasan-row grid grid-cols-1 md:grid-cols-12 gap-3 p-3 bg-[#F8FAF8] rounded-lg border border-[#E2E8F0] items-end">
                        <div class="md:col-span-7">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Wasit (A–Z) *</label>
                            <select name="penugasan[{{ $idx }}][wasit_id]" aria-label="Wasit" data-selected="{{ $row['wasit_id'] ?? '' }}" required disabled class="wasit-select aw-input text-xs py-2 disabled:bg-slate-100 disabled:text-slate-400">
                                <option value="">-- Isi rentang tanggal terlebih dahulu --</option>
                            </select>
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Peran *</label>
                            <select name="penugasan[{{ $idx }}][peran_wasit]" aria-label="Peran" required class="peran-select aw-input text-xs py-2">
                                @foreach(['Wasit Utama', 'Asisten Wasit 1', 'Asisten Wasit 2', 'Wasit Cadangan'] as $peran)
                                    <option value="{{ $peran }}" @selected(($row['peran_wasit'] ?? '') === $peran)>{{ $peran }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-1">
                            <button type="button" data-hapus class="w-full px-2 py-2 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">Hapus</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:flex-wrap sm:items-center sm:justify-end gap-2.5 pt-4 border-t border-[#E2E8F0]">
            <a href="{{ $suratTugas ? route('surat-tugas.show', $suratTugas) : route('surat-tugas.index') }}" class="btn-secondary w-full sm:w-auto">Batal</a>
            <button type="submit" id="simpan" disabled name="aksi" value="draft" class="btn-secondary w-full sm:w-auto">{{ $suratTugas ? 'Simpan Perubahan' : 'Simpan sebagai Draft' }}</button>
            <button type="submit" id="ajukan" disabled name="aksi" value="ajukan"
                onclick="return confirm('Simpan dan ajukan surat kepada Ketua? Surat tidak dapat diubah selama pemeriksaan.')"
                class="btn-primary w-full sm:w-auto">Simpan &amp; Langsung Ajukan ke Ketua</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
(() => {
    const mulai = document.getElementById('tanggal_mulai');
    const selesai = document.getElementById('tanggal_selesai');
    const pesan = document.getElementById('nb-tanggal');
    const petunjuk = pesan.cloneNode(true);
    const daftar = document.getElementById('penugasan-container');
    const ajukan = document.getElementById('ajukan');
    const simpan = document.getElementById('simpan');
    const tambah = document.getElementById('tambah');
    let indeks = daftar.children.length;
    let permintaan;

    function batasBaris() {
        daftar.querySelectorAll('[data-hapus]').forEach(btn => btn.disabled = daftar.children.length === 1);
    }

    tambah.addEventListener('click', () => {
        const baris = daftar.firstElementChild.cloneNode(true);
        baris.querySelectorAll('select').forEach(el => {
            el.name = el.name.replace(/\[\d+\]/, '[' + indeks + ']');
            el.selectedIndex = 0;
            el.dataset.selected = '';
        });
        daftar.appendChild(baris);
        indeks++;
        batasBaris();
        baris.querySelector('select').focus();
    });

    daftar.addEventListener('click', event => {
        if (event.target.closest('[data-hapus]') && daftar.children.length > 1) {
            event.target.closest('.penugasan-row').remove();
            batasBaris();
        }
    });

    async function periksa() {
        permintaan?.abort();
        const kontrol = permintaan = new AbortController();
        selesai.min = mulai.value;
        simpan.disabled = ajukan.disabled = tambah.disabled = true;
        pesan.hidden = false;
        daftar.querySelectorAll('.wasit-select').forEach(el => {
            el.dataset.selected = el.value || el.dataset.selected;
            el.disabled = true;
            el.replaceChildren(new Option('-- Isi rentang tanggal terlebih dahulu --', ''));
        });
        if (!mulai.value || !selesai.value || selesai.value < mulai.value) {
            if (mulai.value && selesai.value) {
                pesan.textContent = 'Tanggal selesai tidak boleh mendahului tanggal mulai.';
            } else {
                pesan.replaceChildren(...petunjuk.cloneNode(true).childNodes);
            }
            return;
        }
        pesan.textContent = 'Memeriksa ketersediaan wasit…';
        try {
            const url = new URL(@json(route('surat-tugas.cek-ketersediaan')));
            url.search = new URLSearchParams({tanggal_mulai: mulai.value, tanggal_selesai: selesai.value});
            const res = await fetch(url, {headers: {Accept: 'application/json'}, signal: kontrol.signal});
            if (!res.ok) throw new Error();
            const {wasit} = await res.json();
            if (kontrol.signal.aborted) return;
            const ada = wasit.some(w => w.tersedia);
            daftar.querySelectorAll('.wasit-select').forEach(el => {
                el.replaceChildren(new Option('Pilih wasit', ''));
                for (const w of wasit) {
                    const pilihan = new Option(w.nama + ' (' + w.jenjang + ') — ' + w.keterangan, w.id);
                    pilihan.disabled = !w.tersedia;
                    pilihan.selected = w.tersedia && String(w.id) === el.dataset.selected;
                    el.add(pilihan);
                }
                el.dataset.selected = '';
                el.disabled = !ada;
            });
            simpan.disabled = ajukan.disabled = tambah.disabled = !ada;
            pesan.hidden = ada;
            if (!ada) pesan.textContent = 'Tidak ada wasit yang tersedia pada tanggal tersebut.';
        } catch {
            if (kontrol.signal.aborted) return;
            pesan.textContent = 'Ketersediaan wasit gagal dimuat. ';
            const ulang = document.createElement('button');
            ulang.type = 'button';
            ulang.className = 'underline';
            ulang.textContent = 'Coba lagi';
            ulang.onclick = periksa;
            pesan.appendChild(ulang);
        }
    }

    batasBaris();
    [mulai, selesai].forEach(el => el.addEventListener('change', periksa));
    periksa();
})();
</script>
@endpush
