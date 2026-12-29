@extends('layouts.app')

@section('title', $laporan ? 'Edit Match Summary' : 'Buat Match Summary')

@section('breadcrumb')
    <span>Match Summary</span>
    <span class="mx-2">/</span>
    <span>{{ $laporan ? 'Edit' : 'Buat' }}</span>
@endsection

@section('content')
@php
    $isEdit = $laporan !== null;

    $kartuList = old('kartu', $isEdit
        ? $laporan->kartuPertandingan->map(fn ($item) => [
            'nama_pemain' => $item->nama_pemain,
            'nomor_punggung' => $item->nomor_punggung,
            'nama_tim' => $item->nama_tim,
            'jenis_kartu' => $item->jenis_kartu,
            'menit' => $item->menit,
            'alasan' => $item->alasan,
        ])->toArray()
        : []);

    $timA = old('nama_tim_a', $laporan?->nama_tim_a ?? $namaTimA);
    $timB = old('nama_tim_b', $laporan?->nama_tim_b ?? $namaTimB);
@endphp

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                {{ $isEdit ? 'Edit Match Summary' : 'Buat Match Summary' }}
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Lengkapi hasil pertandingan dan laporan kejadian selama pertandingan.
            </p>
        </div>

        <a href="{{ route('match-summary.index') }}"
           class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Kembali
        </a>
    </div>

    {{-- Validasi --}}
    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="mb-2 font-semibold">Periksa kembali data berikut:</p>
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        action="{{ $isEdit ? route('match-summary.update', $laporan) : route('match-summary.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="space-y-6"
    >
        @csrf

        @if ($isEdit)
            @method('PUT')
        @else
            <input type="hidden" name="penugasan_id" value="{{ $penugasan->id }}">
        @endif

        {{-- Informasi pertandingan --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-800">Informasi Pertandingan</h2>
            <p class="mt-1 text-sm text-gray-500">
                Informasi ini mengikuti Surat Tugas yang diterbitkan.
            </p>

            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="text-sm font-medium text-gray-600">Nama Pertandingan</label>
                    <input type="text"
                           value="{{ $penugasan->suratTugas->nama_pertandingan ?? '-' }}"
                           readonly
                           class="mt-1 w-full rounded-lg border-gray-200 bg-gray-50 text-gray-600">
                </div>

                <div>
                    <label class="text-sm font-medium text-gray-600">Nomor Surat Tugas</label>
                    <input type="text"
                           value="{{ $penugasan->suratTugas->nomor_surat ?? '-' }}"
                           readonly
                           class="mt-1 w-full rounded-lg border-gray-200 bg-gray-50 text-gray-600">
                </div>

                <div>
                    <label class="text-sm font-medium text-gray-600">Tanggal Pertandingan</label>
                    <input type="text"
                           value="{{ $penugasan->suratTugas->tanggal_mulai?->format('d/m/Y') ?? '-' }}"
                           readonly
                           class="mt-1 w-full rounded-lg border-gray-200 bg-gray-50 text-gray-600">
                </div>

                <div>
                    <label class="text-sm font-medium text-gray-600">Lokasi</label>
                    <input type="text"
                           value="{{ $penugasan->suratTugas->tempat_penugasan ?? '-' }}"
                           readonly
                           class="mt-1 w-full rounded-lg border-gray-200 bg-gray-50 text-gray-600">
                </div>
            </div>
        </section>

        {{-- Perangkat pertandingan --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-800">Perangkat Pertandingan</h2>
            <p class="mt-1 text-sm text-gray-500">
                Daftar perangkat diambil otomatis dari Surat Tugas.
            </p>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @forelse ($daftarPerangkat as $perangkat)
                    <div class="rounded-lg bg-gray-50 p-3">
                        <p class="text-xs font-medium uppercase text-gray-500">
                            {{ $perangkat['peran'] }}
                        </p>
                        <p class="mt-1 font-medium text-gray-800">
                            {{ $perangkat['nama'] }}
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Data perangkat belum tersedia.</p>
                @endforelse
            </div>
        </section>

        {{-- Hasil pertandingan --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-800">Hasil Pertandingan</h2>
            <p class="mt-1 text-sm text-gray-500">
                Skor akhir dihitung otomatis dari total skor babak pertama dan kedua.
            </p>

            <div class="mt-5 grid gap-5 md:grid-cols-2">
                <div>
                    <label class="text-sm font-medium text-gray-600">Nama Tim A</label>
                    <input name="nama_tim_a"
                           value="{{ $timA }}"
                           required
                           class="mt-1 w-full rounded-lg border-gray-300 focus:border-green-600 focus:ring-green-600">
                </div>

                <div>
                    <label class="text-sm font-medium text-gray-600">Nama Tim B</label>
                    <input name="nama_tim_b"
                           value="{{ $timB }}"
                           required
                           class="mt-1 w-full rounded-lg border-gray-300 focus:border-green-600 focus:ring-green-600">
                </div>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[450px] text-center text-sm">
                    <thead>
                        <tr class="border-b text-gray-500">
                            <th class="px-3 py-3 text-left">Babak</th>
                            <th class="px-3 py-3">{{ $timA }}</th>
                            <th class="px-3 py-3">{{ $timB }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ([
                            ['Babak Pertama', 'skor_babak_pertama_a', 'skor_babak_pertama_b'],
                            ['Babak Kedua', 'skor_babak_kedua_a', 'skor_babak_kedua_b'],
                        ] as [$label, $fieldA, $fieldB])
                            <tr class="border-b">
                                <td class="px-3 py-3 text-left font-medium text-gray-700">
                                    {{ $label }}
                                </td>

                                <td class="px-3 py-2">
                                    <input type="number"
                                           min="0"
                                           max="50"
                                           name="{{ $fieldA }}"
                                           value="{{ old($fieldA, $laporan?->{$fieldA} ?? 0) }}"
                                           required
                                           class="w-20 rounded-lg border-gray-300 text-center">
                                </td>

                                <td class="px-3 py-2">
                                    <input type="number"
                                           min="0"
                                           max="50"
                                           name="{{ $fieldB }}"
                                           value="{{ old($fieldB, $laporan?->{$fieldB} ?? 0) }}"
                                           required
                                           class="w-20 rounded-lg border-gray-300 text-center">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-medium text-gray-600">
                        Tambahan Waktu Babak 1 (menit)
                    </label>
                    <input type="number"
                           min="0"
                           max="30"
                           name="tambahan_waktu_babak_1"
                           value="{{ old('tambahan_waktu_babak_1', $laporan?->tambahan_waktu_babak_1 ?? 0) }}"
                           class="mt-1 w-full rounded-lg border-gray-300">
                </div>

                <div>
                    <label class="text-sm font-medium text-gray-600">
                        Tambahan Waktu Babak 2 (menit)
                    </label>
                    <input type="number"
                           min="0"
                           max="30"
                           name="tambahan_waktu_babak_2"
                           value="{{ old('tambahan_waktu_babak_2', $laporan?->tambahan_waktu_babak_2 ?? 0) }}"
                           class="mt-1 w-full rounded-lg border-gray-300">
                </div>
            </div>
        </section>

        {{-- Kartu pemain --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">Kartu Pemain</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Catat kartu kuning atau merah yang diberikan selama pertandingan.
                    </p>
                </div>

                <button type="button"
                        id="add-card"
                        class="rounded-lg bg-green-700 px-3 py-2 text-sm font-medium text-white hover:bg-green-800">
                    + Tambah Kartu
                </button>
            </div>

            <div id="card-list" class="mt-4 space-y-3">
                @foreach ($kartuList as $i => $kartu)
                    <div class="card-row grid gap-3 rounded-lg bg-gray-50 p-3 md:grid-cols-7">
                        <input name="kartu[{{ $i }}][nama_pemain]"
                               value="{{ $kartu['nama_pemain'] ?? '' }}"
                               placeholder="Nama pemain"
                               class="rounded-lg border-gray-300">

                        <input name="kartu[{{ $i }}][nomor_punggung]"
                               value="{{ $kartu['nomor_punggung'] ?? '' }}"
                               placeholder="No. punggung"
                               class="rounded-lg border-gray-300">

                        <select name="kartu[{{ $i }}][nama_tim]"
                                class="rounded-lg border-gray-300">
                            <option value="{{ $timA }}" @selected(($kartu['nama_tim'] ?? '') === $timA)>
                                {{ $timA }}
                            </option>
                            <option value="{{ $timB }}" @selected(($kartu['nama_tim'] ?? '') === $timB)>
                                {{ $timB }}
                            </option>
                        </select>

                        <select name="kartu[{{ $i }}][jenis_kartu]"
                                class="rounded-lg border-gray-300">
                            <option value="Kuning" @selected(($kartu['jenis_kartu'] ?? '') === 'Kuning')>
                                Kuning
                            </option>
                            <option value="Merah" @selected(($kartu['jenis_kartu'] ?? '') === 'Merah')>
                                Merah
                            </option>
                        </select>

                        <input type="number"
                               min="1"
                               max="150"
                               name="kartu[{{ $i }}][menit]"
                               value="{{ $kartu['menit'] ?? '' }}"
                               placeholder="Menit"
                               class="rounded-lg border-gray-300">

                        <input name="kartu[{{ $i }}][alasan]"
                               value="{{ $kartu['alasan'] ?? '' }}"
                               placeholder="Alasan"
                               class="rounded-lg border-gray-300">

                        <button type="button"
                                class="remove-row rounded-lg border border-red-200 px-3 py-2 text-sm text-red-600 hover:bg-red-50">
                            Hapus
                        </button>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Catatan pertandingan --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-800">Catatan Pertandingan</h2>

            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="text-sm font-medium text-gray-600">Sikap Pemain Tim A</label>
                    <textarea name="sikap_pemain_a"
                              rows="3"
                              class="mt-1 w-full rounded-lg border-gray-300">{{ old('sikap_pemain_a', $laporan?->sikap_pemain_a) }}</textarea>
                </div>

                <div>
                    <label class="text-sm font-medium text-gray-600">Sikap Pemain Tim B</label>
                    <textarea name="sikap_pemain_b"
                              rows="3"
                              class="mt-1 w-full rounded-lg border-gray-300">{{ old('sikap_pemain_b', $laporan?->sikap_pemain_b) }}</textarea>
                </div>

                <div>
                    <label class="text-sm font-medium text-gray-600">Sikap Penonton</label>
                    <textarea name="sikap_penonton"
                              rows="3"
                              class="mt-1 w-full rounded-lg border-gray-300">{{ old('sikap_penonton', $laporan?->sikap_penonton) }}</textarea>
                </div>

                <div>
                    <label class="text-sm font-medium text-gray-600">
                        Kejadian Selama Pertandingan
                    </label>
                    <textarea name="kejadian"
                              rows="3"
                              class="mt-1 w-full rounded-lg border-gray-300">{{ old('kejadian', $laporan?->kejadian) }}</textarea>
                </div>
            </div>
        </section>

        {{-- Foto bukti --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-800">Foto Bukti</h2>
            <p class="mt-1 text-sm text-gray-500">
                Format JPG, JPEG, PNG, atau WEBP. Maksimal 5 MB per foto.
            </p>

            @if ($isEdit && $laporan->fotoBukti->isNotEmpty())
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($laporan->fotoBukti as $foto)
                        <a href="{{ asset('storage/' . $foto->path_file) }}" target="_blank">
                            <img src="{{ asset('storage/' . $foto->path_file) }}"
                                 alt="{{ $foto->nama_file }}"
                                 class="h-32 w-full rounded-lg object-cover">
                            <p class="mt-1 truncate text-xs text-gray-500">
                                {{ $foto->nama_file }}
                            </p>
                        </a>
                    @endforeach
                </div>
            @endif

            <input type="file"
                   name="bukti_foto[]"
                   multiple
                   accept=".jpg,.jpeg,.png,.webp"
                   class="mt-4 block w-full text-sm text-gray-600 file:mr-4 file:rounded-lg file:border-0 file:bg-green-50 file:px-4 file:py-2 file:font-medium file:text-green-700">

            @if ($isEdit)
                <p class="mt-2 text-xs text-gray-500">
                    Foto baru akan ditambahkan. Foto yang sudah tersimpan tetap dipertahankan.
                </p>
            @endif
        </section>

        {{-- Tombol --}}
        <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
            <button type="submit"
                    name="aksi"
                    value="draft"
                    class="rounded-lg border border-gray-300 px-5 py-3 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Simpan Draft
            </button>

            <button type="submit"
                    name="aksi"
                    value="kirim"
                    onclick="return confirm('Kirim Match Summary kepada Manager?')"
                    class="rounded-lg bg-green-700 px-5 py-3 text-sm font-semibold text-white hover:bg-green-800">
                Kirim Match Summary
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let cardIndex = {{ count($kartuList) }};

    const cardList = document.getElementById('card-list');

    const teamA = @json($timA);
    const teamB = @json($timB);

    document.getElementById('add-card').addEventListener('click', function () {
        const i = cardIndex++;

        cardList.insertAdjacentHTML('beforeend', `
            <div class="card-row grid gap-3 rounded-lg bg-gray-50 p-3 md:grid-cols-7">
                <input name="kartu[${i}][nama_pemain]"
                       placeholder="Nama pemain"
                       class="rounded-lg border-gray-300">

                <input name="kartu[${i}][nomor_punggung]"
                       placeholder="No. punggung"
                       class="rounded-lg border-gray-300">

                <select name="kartu[${i}][nama_tim]" class="rounded-lg border-gray-300">
                    <option value="${escapeHtml(teamA)}">${escapeHtml(teamA)}</option>
                    <option value="${escapeHtml(teamB)}">${escapeHtml(teamB)}</option>
                </select>

                <select name="kartu[${i}][jenis_kartu]" class="rounded-lg border-gray-300">
                    <option value="Kuning">Kuning</option>
                    <option value="Merah">Merah</option>
                </select>

                <input type="number"
                       min="1"
                       max="150"
                       name="kartu[${i}][menit]"
                       placeholder="Menit"
                       class="rounded-lg border-gray-300">

                <input name="kartu[${i}][alasan]"
                       placeholder="Alasan"
                       class="rounded-lg border-gray-300">

                <button type="button"
                        class="remove-row rounded-lg border border-red-200 px-3 py-2 text-sm text-red-600 hover:bg-red-50">
                    Hapus
                </button>
            </div>
        `);
    });

    document.addEventListener('click', function (event) {
        if (event.target.classList.contains('remove-row')) {
            event.target.closest('.card-row')?.remove();
        }
    });

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }
});
</script>
@endsection
