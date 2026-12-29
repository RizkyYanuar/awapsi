<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = $this->resolvePerPage($request);
        $search = $this->resolveSearch($request);
        $notifications = $request->user()->notifications()
            ->when($search !== null, fn ($query) => $query->where(function ($filter) use ($search) {
                $filter->where('data->judul', 'like', "%{$search}%")
                    ->orWhere('data->pesan', 'like', "%{$search}%");
            }))->paginate($perPage)->withQueryString();

        return view('notifikasi.index', compact('notifications', 'perPage'));
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    public function baca(Request $request, string $id): RedirectResponse
    {
        $pesan = $request->user()->notifications()->findOrFail($id);
        $pesan->markAsRead();

        $url = $pesan->data['url'] ?? '';
        if (($pesan->data['kategori'] ?? '') === 'surat_diajukan'
            && preg_match('#^/verifikasi/([0-9]+)$#D', $url, $match)) {
            return redirect()->route('verifikasi.show', $match[1]);
        }

        if (in_array($pesan->data['kategori'] ?? '', ['surat_revisi', 'surat_terbit'], true)
            && preg_match('#^/surat-tugas/([0-9]+)$#D', $url, $match)) {
            return redirect()->route('surat-tugas.show', $match[1]);
        }

        return back();
    }
}
