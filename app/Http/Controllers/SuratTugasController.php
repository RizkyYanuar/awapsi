<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSuratTugasRequest;
use App\Models\SuratTugas;
use App\Services\SuratTugasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Filesystem\FilesystemAdapter;

class SuratTugasController extends Controller
{
    public function __construct(private readonly SuratTugasService $service) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SuratTugas::class);

        $pipelineCounts = [
            'Draft' => SuratTugas::where('status_surat', 'Draft')->count(),
            'Diajukan' => SuratTugas::whereIn('status_surat', SuratTugas::STATUS_VERIFIKASI)->count(),
            'Perlu Revisi' => SuratTugas::where('status_surat', 'Perlu Revisi')->count(),
        ];

        $perPage = $this->resolvePerPage($request);
        $search = $this->resolveSearch($request);

        $suratQuery = SuratTugas::with(['verifikasi' => fn ($q) => $q->latest('tanggal_verifikasi')])
            ->withCount('penugasan')
            ->whereIn('status_surat', ['Perlu Revisi', 'Draft', 'Diajukan']);

        if ($status = $request->string('status')->trim()->value()) {
            $suratQuery->where('status_surat', $status);
        }

        if ($search !== null) {
            $suratQuery->where(function ($q) use ($search) {
                $q->where('nama_pertandingan', 'like', "%{$search}%")
                    ->orWhere('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('tempat_penugasan', 'like', "%{$search}%")
                    ->orWhere('status_surat', 'like', "%{$search}%")
                    ->orWhere('tanggal_mulai', 'like', "%{$search}%")
                    ->orWhere('tanggal_selesai', 'like', "%{$search}%")
                    ->orWhereHas('penugasan.wasit.user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        $suratAktif = $suratQuery
            ->orderByRaw("CASE status_surat WHEN 'Perlu Revisi' THEN 1 WHEN 'Draft' THEN 3 WHEN 'Diajukan' THEN 4 ELSE 5 END")
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('surat_tugas.index', compact('pipelineCounts', 'suratAktif', 'perPage'));
    }

    public function create(): View
    {
        Gate::authorize('create', SuratTugas::class);

        return view('surat_tugas.create');
    }

    public function cekKetersediaan(Request $request): JsonResponse
    {
        Gate::authorize('create', SuratTugas::class);
        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
        ], [
            'required' => 'Isi tanggal mulai dan selesai.',
            'date_format' => 'Gunakan format tanggal YYYY-MM-DD.',
            'after_or_equal' => 'Tanggal selesai tidak boleh mendahului tanggal mulai.',
        ]);

        return response()->json(['wasit' => $this->service->getKetersediaanWasit(
            $data['tanggal_mulai'], $data['tanggal_selesai']
        )]);
    }

    public function store(StoreSuratTugasRequest $request): RedirectResponse
    {
        Gate::authorize('create', SuratTugas::class);

        $surat = new SuratTugas([
            'created_by' => $request->user()->id,
            'dasar' => SuratTugas::DEFAULT_DASAR,
            'memperhatikan' => SuratTugas::DEFAULT_MEMPERHATIKAN,
            'status_surat' => 'Draft',
            'pernah_diajukan' => false,
        ]);

        return $this->simpan($request, $surat);
    }

    public function edit(SuratTugas $suratTugas): View
    {
        Gate::authorize('update', $suratTugas);
        $suratTugas->load(['penugasan', 'verifikasi' => fn ($query) => $query->orderByDesc('id')]);

        return view('surat_tugas.edit', compact('suratTugas'));
    }

    public function update(StoreSuratTugasRequest $request, SuratTugas $suratTugas): RedirectResponse
    {
        Gate::authorize('update', $suratTugas);

        return $this->simpan($request, $suratTugas);
    }

    private function simpan(StoreSuratTugasRequest $request, SuratTugas $surat): RedirectResponse
    {
        $data = $request->validated();
        $ajukan = ($data['aksi'] ?? 'draft') === 'ajukan';

        $baru = ! $surat->exists;
        DB::transaction(function () use ($surat, $data, $baru, $ajukan) {
            if (! $baru) {
                $surat = SuratTugas::lockForUpdate()->findOrFail($surat->id);
                Gate::authorize('update', $surat);
            }

            $items = $data['penugasan'];
            $this->service->validatePenugasan(
                $items, $surat->id, $data['tanggal_mulai'], $data['tanggal_selesai']
            );

            $surat->fill([
                'nama_pertandingan' => $data['nama_pertandingan'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'tanggal_pembuatan' => $data['tanggal_pembuatan'],
                'tempat_penugasan' => $data['tempat_penugasan'],
                'nama_sekretaris' => $data['nama_sekretaris'] ?? 'Ahmad Djohara',
                'tujuan_penugasan' => $this->service->generateTujuanUntuk(
                    $data['nama_pertandingan'], $data['tanggal_mulai'], $data['tanggal_selesai'],
                    $data['tempat_penugasan'], $items
                ),
            ])->save();

            if (! $baru) {
                $surat->penugasan()->whereNotIn('wasit_id', array_column($items, 'wasit_id'))->delete();
            }
            foreach ($items as $item) {
                $surat->penugasan()->updateOrCreate(
                    ['wasit_id' => $item['wasit_id']],
                    ['peran_wasit' => $item['peran_wasit']]
                );
            }

            if ($ajukan) {
                $this->service->ajukan($surat);
            }
        });

        if ($ajukan) {
            return $this->setelahPengajuan($surat);
        }

        return redirect()->route('surat-tugas.show', $surat)
            ->with('success', $baru ? 'Draft surat penugasan berhasil disimpan.' : 'Perubahan surat berhasil disimpan.');
    }

    public function ajukan(SuratTugas $suratTugas): RedirectResponse
    {
        $this->service->ajukan($suratTugas);

        return $this->setelahPengajuan($suratTugas);
    }

    private function setelahPengajuan(SuratTugas $surat): RedirectResponse
    {
        return redirect()->route('surat-tugas.show', $surat)
            ->with('success', 'Surat diajukan. Ketua telah menerima notifikasi untuk memeriksa surat.');
    }

    public function destroy(SuratTugas $suratTugas): RedirectResponse
    {
        DB::transaction(function () use ($suratTugas) {
            $surat = SuratTugas::lockForUpdate()->findOrFail($suratTugas->id);
            Gate::authorize('delete', $surat);
            $surat->delete();
        });

        return redirect()->route('surat-tugas.index')->with('success', 'Draft surat penugasan berhasil dihapus.');
    }

    public function show(SuratTugas $suratTugas): View
    {
        Gate::authorize('view', $suratTugas);

        $suratTugas->load([
            'pembuat',
            'verifikasi.verifikator',
            'penugasan.wasit.user',
        ]);

        return view('surat_tugas.show', compact('suratTugas'));
    }

    public function saya(Request $request): View
    {
        $wasit = $request->user()->wasit;
        $perPage = $this->resolvePerPage($request);
        $search = $this->resolveSearch($request);

        if (! $wasit) {
            $suratList = SuratTugas::whereRaw('1 = 0')->paginate($perPage)->withQueryString();

            return view('surat_tugas.index', compact('suratList', 'perPage'));
        }

        $query = SuratTugas::with(['penugasan' => fn ($q) => $q->where('wasit_id', $wasit->id)])
            ->where('status_surat', 'Terbit')
            ->whereHas('penugasan', fn ($q) => $q->where('wasit_id', $wasit->id));

        if ($search !== null) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pertandingan', 'like', "%{$search}%")
                    ->orWhere('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('tempat_penugasan', 'like', "%{$search}%")
                    ->orWhere('tanggal_mulai', 'like', "%{$search}%")
                    ->orWhere('tanggal_selesai', 'like', "%{$search}%");
            });
        }

        $suratList = $query->latest('tanggal_terbit')->paginate($perPage)->withQueryString();

        return view('surat_tugas.index', compact('suratList', 'perPage'));
    }

    public function downloadPdf(SuratTugas $suratTugas): StreamedResponse
    {
        return $this->kirimPdf($suratTugas, false);
    }

    public function previewPdf(SuratTugas $suratTugas): StreamedResponse
    {
        return $this->kirimPdf($suratTugas, true);
    }

    private function kirimPdf(SuratTugas $suratTugas, bool $pratinjau): StreamedResponse
    {
        Gate::authorize('download', $suratTugas);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        $path = $suratTugas->file_surat;
        abort_unless($path && $disk->exists($path), 404, 'PDF surat tugas tidak ditemukan.');

        $nama = str_replace(['/', '\\'], '-', $suratTugas->nomor_surat ?: 'surat-tugas-'.$suratTugas->id).'.pdf';
        $headers = [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ];

        return $pratinjau
            ? $disk->response($path, $nama, $headers)
            : $disk->download($path, $nama, $headers);
    }
}
