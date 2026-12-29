<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSuratTugasRequest;
use App\Models\Penugasan;
use App\Models\SuratTugas;
use App\Services\SuratTugasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SuratTugasController extends Controller
{
    public function __construct(private readonly SuratTugasService $service) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SuratTugas::class);
        $q = trim($request->string('q')->value());
        $suratList = SuratTugas::where('status_surat', 'Draft')
            ->withCount('penugasan')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($filter) use ($q) {
                    $filter->where('nama_pertandingan', 'like', "%{$q}%")
                        ->orWhere('tempat_penugasan', 'like', "%{$q}%")
                        ->orWhereHas('penugasan.wasit.user', fn ($user) => $user->where('name', 'like', "%{$q}%"));
                });
            })
            ->latest('id')->paginate(10)->withQueryString();

        return view('surat_tugas.index', compact('suratList', 'q'));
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

        $validated = $request->validated();
        if (($validated['aksi'] ?? 'draft') !== 'draft') {
            return back()->withInput()->withErrors(['aksi' => 'Surat hanya dapat disimpan sebagai draft.']);
        }
        $this->service->validatePenugasan(
            $validated['penugasan'],
            null,
            $validated['tanggal_mulai'],
            $validated['tanggal_selesai']
        );

        $tujuanOtomatis = $this->service->generateTujuanUntuk(
            $validated['nama_pertandingan'],
            $validated['tanggal_mulai'],
            $validated['tanggal_selesai'],
            $validated['tempat_penugasan'],
            $validated['penugasan']
        );

        $surat = DB::transaction(function () use ($validated, $request, $tujuanOtomatis) {
            $surat = SuratTugas::create([
                'created_by' => $request->user()->id,
                'dasar' => SuratTugas::DEFAULT_DASAR,
                'memperhatikan' => SuratTugas::DEFAULT_MEMPERHATIKAN,
                'nama_pertandingan' => $validated['nama_pertandingan'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'tanggal_pembuatan' => $validated['tanggal_pembuatan'],
                'tempat_penugasan' => $validated['tempat_penugasan'],
                'tujuan_penugasan' => $tujuanOtomatis,
                'nama_sekretaris' => ! empty($validated['nama_sekretaris']) ? $validated['nama_sekretaris'] : 'Ahmad Djohara',
                'status_surat' => 'Draft',
                'pernah_diajukan' => false,
            ]);

            foreach ($validated['penugasan'] as $item) {
                Penugasan::create([
                    'surat_tugas_id' => $surat->id,
                    'wasit_id' => $item['wasit_id'],
                    'peran_wasit' => $item['peran_wasit'],
                ]);
            }

            return $surat;
        });

        return redirect()->route('surat-tugas.show', $surat)
            ->with('success', 'Surat penugasan berhasil disimpan sebagai Draft.');
    }

    public function show(SuratTugas $suratTugas): View
    {
        Gate::authorize('view', $suratTugas);

        $suratTugas->load([
            'pembuat',
            'penugasan.wasit.user',
        ]);

        return view('surat_tugas.show', compact('suratTugas'));
    }
}
