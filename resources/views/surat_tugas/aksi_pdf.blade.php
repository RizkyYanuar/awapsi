@if($surat->status_surat === 'Terbit')
    @if($surat->file_surat)
        <a class="btn-secondary text-xs py-1 px-2" data-pratinjau-surat data-nomor="{{ $surat->nomor_surat }}"
           href="{{ route('surat-tugas.pdf.preview', $surat) }}" target="_blank" rel="noopener">Pratinjau PDF</a>
        <a class="btn-primary text-xs py-1 px-2" href="{{ route('surat-tugas.pdf', $surat) }}">Unduh PDF</a>
        @once
            @push('scripts')
                <dialog id="pratinjau-surat" aria-labelledby="judul-pratinjau" class="m-auto w-[96vw] max-w-5xl rounded-xl bg-white p-0 backdrop:bg-black/60">
                    <header class="flex flex-wrap items-center justify-between gap-2 p-4 text-sm">
                        <h2 id="judul-pratinjau" class="break-all font-bold"></h2>
                        <div class="flex items-center gap-3">
                            <a class="underline" target="_blank" rel="noopener">Buka di tab baru</a>
                            <form method="dialog"><button class="btn-secondary">Tutup</button></form>
                        </div>
                    </header>
                    <iframe title="Pratinjau surat tugas" class="block h-[75vh] w-full border-0"></iframe>
                </dialog>
                <script>
                    (() => {
                        const dialog = document.getElementById('pratinjau-surat');
                        if (!dialog.showModal) return;
                        const frame = dialog.querySelector('iframe');
                        document.querySelectorAll('[data-pratinjau-surat]').forEach(link => {
                            link.addEventListener('click', event => {
                                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                                event.preventDefault();
                                dialog.querySelector('h2').textContent = 'Surat tugas ' + link.dataset.nomor;
                                dialog.querySelector('a').href = link.href;
                                frame.src = link.href;
                                dialog.showModal();
                            });
                        });
                        dialog.addEventListener('close', () => frame.removeAttribute('src'));
                    })();
                </script>
            @endpush
        @endonce
    @else
        <span class="text-sm text-slate-600">PDF belum tersedia.</span>
    @endif
@endif
