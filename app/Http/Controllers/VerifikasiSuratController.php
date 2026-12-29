<?php

namespace App\Http\Controllers;

use App\Models\SuratTugas;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use App\Services\SuratTugasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VerifikasiSuratController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = $this->resolvePerPage($request);
        $search = $this->resolveSearch($request);

        $menungguQuery = SuratTugas::with(['pembuat', 'penugasan.wasit.user'])
            ->whereIn('status_surat', SuratTugas::STATUS_VERIFIKASI);

        if ($search !== null) {
            $menungguQuery->where(function ($q) use ($search) {
                $q->where('nama_pertandingan', 'like', "%{$search}%")
                    ->orWhere('tujuan_penugasan', 'like', "%{$search}%")
                    ->orWhere('tempat_penugasan', 'like', "%{$search}%")
                    ->orWhereHas('pembuat', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('penugasan.wasit.user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        $suratMenunggu = $menungguQuery->oldest('updated_at')->orderBy('id')->paginate($perPage)->withQueryString();

        return view('verifikasi.index', compact('suratMenunggu', 'perPage'));
    }

    public function show(SuratTugas $suratTugas): View
    {
        Gate::authorize('view', $suratTugas);
        abort_if($suratTugas->status_surat === 'Draft', 403);
        $suratTugas->load(['pembuat', 'penugasan.wasit.user', 'verifikasi.verifikator']);

        return view($suratTugas->bisaDiverifikasi() ? 'verifikasi.show' : 'surat_tugas.show', compact('suratTugas'));
    }

    public function proses(Request $request, SuratTugas $suratTugas, SuratTugasService $service): RedirectResponse
    {
        Gate::authorize('verify', $suratTugas);
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['Disetujui', 'Perlu Revisi'])],
            'catatan' => ['required_if:keputusan,Perlu Revisi', 'nullable', 'string', 'max:1000'],
        ], [
            'keputusan.required' => 'Pilih keputusan verifikasi.',
            'keputusan.in' => 'Keputusan verifikasi tidak valid.',
            'catatan.required_if' => 'Tuliskan bagian surat yang perlu diperbaiki.',
            'catatan.string' => 'Catatan harus berupa teks.',
            'catatan.max' => 'Catatan maksimal 1.000 karakter.',
        ]);

        $service->verifikasi($suratTugas, $request->user(), $data['keputusan'], $data['catatan'] ?? null);

        return redirect()->route('verifikasi.show', $suratTugas)->with('success',
            $data['keputusan'] === 'Disetujui'
                ? 'Surat tugas sudah terbit. Manager dan wasit yang ditugaskan telah diberi tahu.'
                : 'Surat dikembalikan kepada Manager beserta catatan revisi.'
        );
    }
}
