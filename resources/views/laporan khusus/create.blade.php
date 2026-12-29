@extends('layouts.app')

@section('title', 'Buat Laporan Khusus')

@section('breadcrumb')
    <span>/</span>
    <a href="{{ route('laporan-khusus.index') }}" class="hover:text-[#166534]">
        Laporan Khusus
    </a>
    <span>/</span>
    <span class="text-slate-800">Buat Baru</span>
@endsection

@section('content')
<div class="max-w-3xl space-y-5">

    <div>
        <h1 class="text-xl font-bold text-slate-800">Buat Laporan Khusus</h1>
        <p class="text-sm text-slate-500 mt-1">
            Isi informasi kejadian yang terjadi selama pertandingan.
        </p>
    </div>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold mb-1">Periksa kembali data berikut:</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6">
        <form method="POST"
              action="{{ route('laporan-khusus.store') }}"
              enctype="multipart/form-data"
              class="space-y-5">
            @csrf

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">
                    Pertandingan Terkait <span class="text-red-500">*</span>
                </label>

                <select name="pertandingan_id" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                    <option value="">Pilih pertandingan</option>

                    @foreach($pertandinganList as $pertandingan)
                        <option value="{{ $pertandingan->id }}"
                            @selected(old('pertandingan_id') == $pertandingan->id)>
                            {{ $pertandingan->nomor_pertandingan }}
                            — {{ $pertandingan->tanggal_pertandingan?->format('d M Y') ?? '-' }}
                            @if($pertandingan->grup)
                                ({{ $pertandingan->grup }})
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Jenis Kejadian <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           name="jenis_kejadian"
                           value="{{ old('jenis_kejadian') }}"
                           required
                           maxlength="150"
                           placeholder="Contoh: Kericuhan suporter"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Tanggal Laporan <span class="text-red-500">*</span>
                    </label>

                    <input type="date"
                           name="tanggal_laporan"
                           value="{{ old('tanggal_laporan', now()->format('Y-m-d')) }}"
                           required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">
                    Kronologi Kejadian <span class="text-red-500">*</span>
                </label>

                <textarea name="kronologi"
                          rows="5"
                          maxlength="5000"
                          required
                          placeholder="Jelaskan urutan kejadian secara jelas dan kronologis..."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">{{ old('kronologi') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">
                    Tindakan yang Dilakukan <span class="text-red-500">*</span>
                </label>

                <textarea name="tindakan"
                          rows="4"
                          maxlength="3000"
                          required
                          placeholder="Jelaskan tindakan yang dilakukan untuk menangani kejadian..."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">{{ old('tindakan') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">
                    Bukti Pendukung
                </label>

                <input type="file"
                       name="lampiran[]"
                       multiple
                       accept=".jpg,.jpeg,.png,.pdf,.doc,.docx"
                       class="w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:font-semibold">

                <p class="text-xs text-slate-500 mt-1">
                    Format JPG, PNG, PDF, DOC, DOCX. Maksimal 5 MB per file.
                </p>
            </div>

            <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('laporan-khusus.index') }}"
                   class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600 text-center hover:bg-slate-50">
                    Batal
                </a>

                <button type="submit"
                        class="px-5 py-2.5 rounded-lg bg-[#166534] hover:bg-[#14532D] text-white text-sm font-semibold">
                    Kirim Laporan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
