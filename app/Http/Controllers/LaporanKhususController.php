<?php

namespace App\Http\Controllers;

use App\Models\LampiranLaporan;
use App\Models\LaporanKhusus;
use App\Models\Pertandingan;
use App\Models\Penugasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LaporanKhususController extends Controller
{
    private function pastikanBolehMembuat(Request $request): void
    {
        abort_unless(
            $request->user()->isWasit() || $request->user()->isManager(),
            403
        );
    }

    private function pastikanBolehMelihat(Request $request, LaporanKhusus $laporan): void
    {
        $user = $request->user();

        if ($user->isKetua() || $user->isManager()) {
            return;
        }

        abort_unless(
            $user->isWasit() && $laporan->user_id === $user->id,
            403
        );
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $perPage = (int) $request->input('per_page', 10);

        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $search = trim($request->input('q', ''));
        $status = $request->input('status', '');
        $jenis = $request->input('jenis', '');

        $query = LaporanKhusus::with([
            'pelapor',
            'pertandingan.timA',
            'pertandingan.timB',
            'pertandingan.stadion',
            'lampiran',
        ]);

        // Wasit hanya melihat laporan miliknya
        if ($user->isWasit()) {
            $query->where('user_id', $user->id);
        }

        if ($status !== '') {
            $query->where('status_laporan', $status);
        }

        if ($jenis !== '') {
            $query->where('jenis_kejadian', 'like', "%{$jenis}%");
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('jenis_kejadian', 'like', "%{$search}%")
                    ->orWhere('kronologi', 'like', "%{$search}%")
                    ->orWhere('tindakan', 'like', "%{$search}%")
                    ->orWhere('tanggal_laporan', 'like', "%{$search}%")
                    ->orWhereHas('pelapor', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('pertandingan', function ($pq) use ($search) {
                        $pq->where('nomor_pertandingan', 'like', "%{$search}%")
                            ->orWhere('grup', 'like', "%{$search}%")
                            ->orWhereHas('timA', fn ($tq) => $tq->where('nama_tim', 'like', "%{$search}%"))
                            ->orWhereHas('timB', fn ($tq) => $tq->where('nama_tim', 'like', "%{$search}%"));
                    });
            });
        }

        $laporanList = $query
            ->latest('tanggal_laporan')
            ->paginate($perPage)
            ->withQueryString();

        return view('laporan khusus.index', compact(
            'laporanList',
            'perPage'
        ));
    }

    public function create(Request $request): View
    {
        $this->pastikanBolehMembuat($request);

        $pertandinganList = Pertandingan::with([
            'timA',
            'timB',
            'kompetisi',
            'stadion',
        ])
            ->orderByDesc('tanggal_pertandingan')
            ->get();

        return view('laporan khusus.create', compact(
            'pertandinganList'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanBolehMembuat($request);

        $validated = $request->validate([
            'pertandingan_id' => [
                'required',
                'exists:pertandingan,id',
            ],
            'penugasan_id' => [
                'nullable',
                'exists:penugasan,id',
            ],
            'jenis_kejadian' => [
                'required',
                'string',
                'max:150',
            ],
            'tanggal_laporan' => [
                'required',
                'date',
            ],
            'kronologi' => [
                'required',
                'string',
                'max:5000',
            ],
            'tindakan' => [
                'required',
                'string',
                'max:3000',
            ],
            'lampiran' => [
                'nullable',
                'array',
            ],
            'lampiran.*' => [
                'file',
                'mimes:jpg,jpeg,png,pdf,doc,docx',
                'max:5120',
            ],
        ], [
            'pertandingan_id.required' => 'Pertandingan wajib dipilih.',
            'jenis_kejadian.required' => 'Jenis kejadian wajib diisi.',
            'tanggal_laporan.required' => 'Tanggal laporan wajib diisi.',
            'kronologi.required' => 'Kronologi kejadian wajib diisi.',
            'tindakan.required' => 'Tindakan yang dilakukan wajib diisi.',
            'lampiran.*.mimes' => 'Format lampiran harus JPG, PNG, PDF, DOC, atau DOCX.',
            'lampiran.*.max' => 'Ukuran setiap lampiran maksimal 5 MB.',
        ]);

        $user = $request->user();

        // Pastikan penugasan sesuai dengan pertandingan
        if (! empty($validated['penugasan_id'])) {
            $penugasan = Penugasan::findOrFail($validated['penugasan_id']);

            abort_unless(
                $penugasan->pertandingan_id === (int) $validated['pertandingan_id'],
                422,
                'Penugasan tidak sesuai dengan pertandingan yang dipilih.'
            );

            if ($user->isWasit()) {
                abort_unless(
                    $user->wasit && $penugasan->wasit_id === $user->wasit->id,
                    403,
                    'Anda tidak memiliki penugasan tersebut.'
                );
            }
        }

        $laporan = DB::transaction(function () use ($validated, $user, $request) {
            $laporan = LaporanKhusus::create([
                'user_id' => $user->id,
                'penugasan_id' => $validated['penugasan_id'] ?? null,
                'pertandingan_id' => $validated['pertandingan_id'],
                'jenis_kejadian' => $validated['jenis_kejadian'],
                'tanggal_laporan' => $validated['tanggal_laporan'],
                'kronologi' => $validated['kronologi'],
                'tindakan' => $validated['tindakan'],
                'status_laporan' => 'Dilaporkan',
            ]);

            if ($request->hasFile('lampiran')) {
                foreach ($request->file('lampiran') as $file) {
                    $path = $file->store('lampiran_khusus', 'public');

                    LampiranLaporan::create([
                        'laporan_khusus_id' => $laporan->id,
                        'nama_file' => $file->getClientOriginalName(),
                        'path_file' => $path,
                        'jenis_file' => $file->getClientOriginalExtension(),
                        'ukuran_file' => $file->getSize(),
                    ]);
                }
            }

            return $laporan;
        });

        return redirect()
            ->route('laporan-khusus.show', $laporan)
            ->with('success', 'Laporan khusus berhasil disimpan.');
    }

    public function show(Request $request, LaporanKhusus $laporanKhusus): View
    {
        $this->pastikanBolehMelihat($request, $laporanKhusus);

        $laporanKhusus->load([
            'pelapor',
            'penugasan',
            'pertandingan.timA',
            'pertandingan.timB',
            'pertandingan.kompetisi',
            'pertandingan.stadion',
            'lampiran',
        ]);

        return view('laporan khusus.show', [
            'laporan' => $laporanKhusus,
        ]);
    }

    public function updateStatus(
        Request $request,
        LaporanKhusus $laporanKhusus
    ): RedirectResponse {
        abort_unless(
            $request->user()->isKetua() || $request->user()->isManager(),
            403
        );

        $validated = $request->validate([
            'status_laporan' => [
                'required',
                Rule::in(['Dilaporkan', 'Ditinjau', 'Selesai']),
            ],
        ]);

        $laporanKhusus->update($validated);

        return back()->with(
            'success',
            'Status laporan khusus berhasil diperbarui.'
        );
    }

    public function downloadLampiran(
        Request $request,
        LampiranLaporan $lampiran
    ) {
        $this->pastikanBolehMelihat(
            $request,
            $lampiran->laporanKhusus
        );

        $filePath = storage_path(
            'app/public/' . $lampiran->path_file
        );

        if (! file_exists($filePath)) {
            abort(404, 'File lampiran tidak ditemukan.');
        }

        return response()->download(
            $filePath,
            $lampiran->nama_file
        );
    }
}
