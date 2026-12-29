@extends('layouts.app')
@section('title', 'Notifikasi')
@section('page-title', 'Notifikasi')
@section('content')
<section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
    <h1 class="text-lg font-bold">Notifikasi ({{ $belumDibaca }} belum dibaca)</h1>
    <div class="mt-3 divide-y divide-slate-200">
        @forelse($notifikasi as $item)
            <div class="flex flex-wrap items-center justify-between gap-3 py-4 text-sm">
                <div class="min-w-0 break-words">
                    <h2 class="font-semibold">{{ $item->data['judul'] ?? 'Notifikasi' }}</h2>
                    <p>{{ $item->data['pesan'] ?? '' }}</p>
                    <p class="mt-1 text-xs text-slate-600">
                        {{ $item->created_at->locale('id')->translatedFormat('d F Y, H:i') }}
                        @if(auth()->user()->isWasit() && ($item->data['kategori'] ?? '') === 'surat_terbit')
                    <a class="btn-primary" href="{{ route('surat-tugas.saya') }}">Surat Tugas Saya</a>
                @endif
                @if(!$item->read_at)
                            <strong class="text-green-800"> · Belum dibaca</strong>
                        @endif
                    </p>
                </div>
                @if(!$item->read_at || !empty($item->data['url']))
                    <form action="{{ route('notifikasi.baca', $item->id) }}" method="POST">
                        @csrf
                        <button class="btn-secondary" type="submit">{{ !empty($item->data['url']) ? 'Buka Surat' : 'Tandai Dibaca' }}</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="py-4">Belum ada notifikasi.</p>
        @endforelse
    </div>
    {{ $notifikasi->links() }}
</section>
@endsection
