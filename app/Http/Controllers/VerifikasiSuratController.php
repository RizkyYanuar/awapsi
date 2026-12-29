<?php

namespace App\Http\Controllers;

use App\Models\SuratTugas;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VerifikasiSuratController extends Controller
{
    public function index(): View
    {
        $suratList = SuratTugas::with('pembuat')->withCount('penugasan')
            ->where('status_surat', 'Diajukan')
            ->oldest('updated_at')->orderBy('id')->paginate(10);

        return view('verifikasi.index', compact('suratList'));
    }

    public function show(SuratTugas $suratTugas): View
    {
        Gate::authorize('verify', $suratTugas);
        $suratTugas->load(['pembuat', 'penugasan.wasit.user']);

        return view('surat_tugas.show', ['suratTugas' => $suratTugas, 'pemeriksaan' => true]);
    }
}
