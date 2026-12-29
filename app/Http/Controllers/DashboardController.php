<?php

namespace App\Http\Controllers;

use App\Models\Penugasan;
use App\Models\SuratTugas;
use App\Models\VerifikasiSurat;
use App\Models\Wasit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isKetua()) {
            $totalWasit = Wasit::count();
            $jadwal = SuratTugas::where('status_surat', 'Terbit')
                ->whereDate('tanggal_selesai', '>=', today())
                ->orderBy('tanggal_mulai')->take(5)->get();
            $stats = [
                'total_wasit' => $totalWasit,
                'wasit_tersedia' => Wasit::where('status_ketersediaan', 'tersedia')->count(),
                'menunggu_verifikasi' => SuratTugas::whereIn('status_surat', SuratTugas::STATUS_VERIFIKASI)->count(),
                'total_penugasan' => Penugasan::whereHas('suratTugas', fn ($q) => $q->where('status_surat', 'Terbit'))->count(),
                'surat_terbit' => SuratTugas::where('status_surat', 'Terbit')->count(),
            ];

            $distribusiJenjang = [
                'C1' => Wasit::where('jenjang', 'C1')->count(),
                'C2' => Wasit::where('jenjang', 'C2')->count(),
                'C3' => Wasit::where('jenjang', 'C3')->count(),
            ];

            $grafikPenugasan = Wasit::with('user')
                ->withCount('penugasan')
                ->orderByDesc('penugasan_count')
                ->take(6)
                ->get();

            $pengajuanMenunggu = SuratTugas::with(['pembuat', 'penugasan.wasit.user'])
                ->whereIn('status_surat', SuratTugas::STATUS_VERIFIKASI)
                ->latest()
                ->take(5)
                ->get();

            $suratTerbaru = SuratTugas::withCount('penugasan')
                ->where('status_surat', '!=', 'Draft')
                ->latest()
                ->take(5)
                ->get();

            $aktivitasTerbaru = VerifikasiSurat::with(['verifikator', 'suratTugas'])
                ->latest('tanggal_verifikasi')
                ->take(5)
                ->get();

            return view('dashboard.index', compact(
                'stats',
                'totalWasit',
                'jadwal',
                'distribusiJenjang',
                'grafikPenugasan',
                'pengajuanMenunggu',
                'suratTerbaru',
                'aktivitasTerbaru'
            ));
        }

        if ($user->isManager()) {
            $stats = [
                'draft_surat' => SuratTugas::where('status_surat', 'Draft')->count(),
                'menunggu_verifikasi' => SuratTugas::whereIn('status_surat', SuratTugas::STATUS_VERIFIKASI)->count(),
                'perlu_revisi' => SuratTugas::where('status_surat', 'Perlu Revisi')->count(),
                'total_penugasan' => Penugasan::whereHas('suratTugas', fn ($q) => $q->where('status_surat', 'Terbit'))->count(),
                'surat_terbit' => SuratTugas::where('status_surat', 'Terbit')->count(),
            ];

            $revisi = SuratTugas::where('status_surat', 'Perlu Revisi')
                ->latest('updated_at')->take(5)->get();

            $suratTerbaru = SuratTugas::with(['penugasan'])
                ->latest()
                ->take(6)
                ->get();

            $pertandinganMendatang = SuratTugas::withCount('penugasan')
                ->where('status_surat', 'Terbit')
                ->whereDate('tanggal_selesai', '>=', now()->toDateString())
                ->orderBy('tanggal_mulai')
                ->take(5)
                ->get();

            return view('dashboard.index', compact('stats', 'suratTerbaru', 'revisi', 'pertandinganMendatang'));
        }

        // Dashboard Wasit
        $wasit = $user->wasit;
        $perPage = $request->integer('per_page', 10);
        if (! in_array($perPage, [5, 10, 15, 25, 50, 100], true)) {
            $perPage = 10;
        };
        $search = trim($request->string('q'));

        if ($wasit) {
            $baseQuery = Penugasan::with('suratTugas')
                ->where('wasit_id', $wasit->id)
                ->whereHas('suratTugas', fn ($q) => $q->where('status_surat', 'Terbit'));

            $today = today()->toDateString();
            $stats = [
                'total_penugasan' => (clone $baseQuery)->count(),
                'selesai' => (clone $baseQuery)->whereHas('suratTugas', fn ($q) => $q->whereDate('tanggal_selesai', '<', $today))->count(),
                'berlangsung' => (clone $baseQuery)->whereHas('suratTugas', fn ($q) => $q->whereDate('tanggal_mulai', '<=', $today)->whereDate('tanggal_selesai', '>=', $today))->count(),
                'mendatang' => (clone $baseQuery)->whereHas('suratTugas', fn ($q) => $q->whereDate('tanggal_mulai', '>', $today))->count(),
            ];

            if ($search !== '') {
                $baseQuery->where(function ($q) use ($search) {
                    $q->where('peran_wasit', 'like', "%{$search}%")
                        ->orWhereHas('suratTugas', function ($sq) use ($search) {
                            $sq->where('nama_pertandingan', 'like', "%{$search}%")
                                ->orWhere('nomor_surat', 'like', "%{$search}%")
                                ->orWhere('tempat_penugasan', 'like', "%{$search}%")
                                ->orWhere('tanggal_mulai', 'like', "%{$search}%");
                        });
                });
            }

            $penugasanSaya = $baseQuery->latest()->paginate($perPage)->withQueryString();
        } else {
            $stats = [
                'total_penugasan' => 0,
                'selesai' => 0,
                'berlangsung' => 0,
                'mendatang' => 0,
            ];
            $penugasanSaya = Penugasan::whereRaw('1 = 0')->paginate($perPage)->withQueryString();
        }

        return view('dashboard.index', compact('wasit', 'stats', 'penugasanSaya', 'perPage'));
    }
}
