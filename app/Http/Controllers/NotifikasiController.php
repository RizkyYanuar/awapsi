<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $notifikasi = $request->user()->notifications()->paginate(10);
        $belumDibaca = $request->user()->unreadNotifications()->count();

        return view('notifikasi.index', compact('notifikasi', 'belumDibaca'));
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
