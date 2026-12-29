<form method="GET" action="{{ $alamat }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm mb-5">
    <label class="sm:col-span-2">Pencarian
        <input class="aw-input mt-1" type="search" name="q" maxlength="200" value="{{ $filter['q'] ?? '' }}"
               placeholder="{{ $wasitList === null ? 'Pertandingan, lokasi, atau peran' : 'Pertandingan, lokasi, atau nama wasit' }}">
    </label>
    <label>Nomor surat
        <input class="aw-input mt-1" name="nomor" maxlength="100" value="{{ $filter['nomor'] ?? '' }}" placeholder="Seluruh atau sebagian nomor">
    </label>
    <label>{{ isset($peranList) ? 'Tanggal penugasan' : 'Tanggal pembuatan' }}
        <input class="aw-input mt-1" type="date" name="tanggal" value="{{ $filter['tanggal'] ?? '' }}">
    </label>
    @if($wasitList !== null)
        <label>Status surat
            <select class="aw-input mt-1" name="status">
                <option value="">Semua status</option>
                @foreach($statusList as $status)
                    <option @selected(($filter['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>
        <label>Wasit
            <select class="aw-input mt-1" name="wasit_id">
                <option value="">Semua wasit</option>
                @foreach($wasitList as $id => $nama)
                    <option value="{{ $id }}" @selected(($filter['wasit_id'] ?? '') == $id)>{{ $nama }}</option>
                @endforeach
            </select>
        </label>
    @endif
    @isset($peranList)
        <label>Peran
            <select class="aw-input mt-1" name="peran">
                <option value="">Semua peran</option>
                @foreach($peranList as $peran)
                    <option @selected(($filter['peran'] ?? '') === $peran)>{{ $peran }}</option>
                @endforeach
            </select>
        </label>
    @endisset
    <label>Baris per halaman
        <select name="per_page" class="aw-input mt-1">
            @foreach([10, 25, 50] as $jumlah)
                <option @selected(($filter['per_page'] ?? 10) == $jumlah)>{{ $jumlah }}</option>
            @endforeach
        </select>
    </label>
    <div class="flex flex-wrap items-end gap-3">
        <button class="btn-primary">Terapkan</button>
        <a class="btn-secondary" href="{{ $alamat }}">Atur ulang</a>
    </div>
</form>
