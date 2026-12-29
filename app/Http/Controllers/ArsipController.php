<?php

namespace App\Http\Controllers;

use App\Models\Penugasan;
use App\Models\SuratTugas;
use App\Models\Wasit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ArsipController extends Controller
{
    private const STATUS = ['Draft', 'Diajukan', 'Perlu Revisi', 'Terbit'];
    private const PERAN = ['Wasit Utama', 'Asisten Wasit 1', 'Asisten Wasit 2', 'Wasit Cadangan'];

    public function surat(Request $request): View
    {
        Gate::authorize('viewAny', SuratTugas::class);
        $filter = $this->filter($request);
        $query = SuratTugas::with(['pembuat', 'penugasan.wasit.user']);
        $this->filterSurat($query, $filter);

        if ($tanggal = $filter['tanggal'] ?? null) {
            $query->whereDate('tanggal_pembuatan', $tanggal);
        }
        if ($id = $filter['wasit_id'] ?? null) {
            $query->whereHas('penugasan', fn ($p) => $p->where('wasit_id', $id));
        }
        if ($q = $this->kataKunci($filter)) {
            $query->where(function ($surat) use ($q) {
                $this->cariSurat($surat, $q);
                $surat->orWhereHas('penugasan.wasit.user', fn ($user) => $user->where('name', 'like', $q));
            });
        }

        return view('arsip.surat', [
            'hasil' => $query->latest('tanggal_pembuatan')->latest('id')->paginate($filter['per_page'] ?? 10)->withQueryString(),
            'filter' => $filter,
            'statusList' => self::STATUS,
            'wasitList' => $this->daftarWasit(),
        ]);
    }

    public function riwayatPenugasan(Request $request): View
    {
        $pribadi = $request->user()->isWasit();
        $filter = $this->filter($request, true);
        $query = Penugasan::with(['suratTugas', 'wasit.user']);
        if ($pribadi) {
            $query->where('wasit_id', $request->user()->wasit?->id ?? 0);
            $filter['status'] = 'Terbit';
        } elseif ($id = $filter['wasit_id'] ?? null) {
            $query->where('wasit_id', $id);
        }

        $query->whereHas('suratTugas', function ($surat) use ($filter) {
            $this->filterSurat($surat, $filter);
            if ($tanggal = $filter['tanggal'] ?? null) {
                $surat->whereDate('tanggal_mulai', '<=', $tanggal)->whereDate('tanggal_selesai', '>=', $tanggal);
            }
        });
        if ($peran = $filter['peran'] ?? null) {
            $query->where('peran_wasit', $peran);
        }
        if ($q = $this->kataKunci($filter)) {
            $query->where(function ($tugas) use ($q) {
                $tugas->where('peran_wasit', 'like', $q)
                    ->orWhereHas('wasit.user', fn ($user) => $user->where('name', 'like', $q))
                    ->orWhereHas('suratTugas', fn ($surat) => $this->cariSurat($surat, $q));
            });
        }

        $query->orderByDesc(SuratTugas::select('tanggal_mulai')->whereColumn('surat_tugas.id', 'penugasan.surat_tugas_id'));
        return view('arsip.riwayat_penugasan', [
            'hasil' => $query->latest('id')->paginate($filter['per_page'] ?? 10)->withQueryString(),
            'filter' => $filter,
            'statusList' => self::STATUS,
            'peranList' => self::PERAN,
            'wasitList' => $pribadi ? null : $this->daftarWasit(),
        ]);
    }

    private function filter(Request $request, bool $riwayat = false): array
    {
        $rules = [
            'q' => ['nullable', 'string', 'max:200'],
            'nomor' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'per_page' => ['nullable', 'integer', Rule::in(self::ALLOWED_PER_PAGE)],
        ];
        if (! $request->user()->isWasit()) {
            $rules['status'] = ['nullable', Rule::in(self::STATUS)];
            $rules['wasit_id'] = ['nullable', 'integer', 'exists:wasit,id'];
        }
        if ($riwayat) {
            $rules['peran'] = ['nullable', Rule::in(self::PERAN)];
        }

        return $request->validate($rules, [
            'date_format' => 'Tanggal tidak valid.',
            'string' => 'Masukkan kata pencarian berupa teks.',
            'max' => 'Pencarian terlalu panjang. Gunakan maksimal :max karakter.',
            'integer' => 'Pilihan harus berupa angka.',
            'in' => 'Pilihan filter tidak tersedia.',
            'exists' => 'Wasit tidak ditemukan.',
        ]);
    }

    private function daftarWasit(): \Illuminate\Support\Collection
    {
        return Wasit::with('user:id,name')->join('users', 'users.id', '=', 'wasit.user_id')
            ->orderBy('users.name')->get(['wasit.id', 'wasit.user_id']);
    }

    private function filterSurat(Builder $surat, array $filter): void
    {
        if ($status = $filter['status'] ?? null) {
            $surat->where('status_surat', $status);
        }
        if (filled($filter['nomor'] ?? null)) {
            $surat->where('nomor_surat', 'like', '%'.$filter['nomor'].'%');
        }
    }

    private function kataKunci(array $filter): ?string
    {
        return filled($filter['q'] ?? null) ? '%'.$filter['q'].'%' : null;
    }

    private function cariSurat(Builder $surat, string $q): void
    {
        $surat->where('nama_pertandingan', 'like', $q)
            ->orWhere('nomor_surat', 'like', $q)
            ->orWhere('tempat_penugasan', 'like', $q);
    }
}
