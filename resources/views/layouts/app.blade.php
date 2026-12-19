<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — AWAPSI Kab. Bandung</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F8FAF8] text-[#172B21] font-sans antialiased">

    @php
        $role = auth()->user()?->role;

        $dashboardRoute = match ($role) {
            'ketua' => 'dashboard.ketua',
            'manager' => 'dashboard.manager',
            'wasit' => 'dashboard.wasit',
            default => 'login',
        };
    @endphp

    <div id="app-shell" class="min-h-screen flex">

        <div
            id="sidebar-backdrop"
            onclick="toggleSidebar()"
            class="fixed inset-0 z-30 bg-[#14532D]/50 backdrop-blur-xs hidden lg:hidden">
        </div>

        @include('components.sidebar')

        <div class="flex-1 flex flex-col min-w-0 lg:pl-64">

            @include('components.topbar')

            <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 max-w-7xl w-full mx-auto">

                @hasSection('breadcrumb')
                    <nav class="mb-4 text-xs font-medium text-[#64748B] flex items-center gap-1.5">
                        <a href="{{ route($dashboardRoute) }}" class="hover:text-[#166534] transition">
                            Beranda
                        </a>
                        @yield('breadcrumb')
                    </nav>
                @endif

                @if (session('success'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-[#DCFCE7]/70 px-4 py-3 text-sm text-[#14532D]">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold mb-1">Terdapat kesalahan:</p>
                        <ul class="list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')

            </main>

            <footer class="border-t border-[#E2E8F0] bg-white px-4 sm:px-6 lg:px-8 py-3 text-xs text-[#64748B] flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>
                    &copy; {{ date('Y') }}
                    <strong class="text-[#172B21]">AWAPSI Kabupaten Bandung</strong>
                    — Sistem Manajemen Surat Tugas &amp; Laporan Wasit
                </span>

                <span>Kabupaten Bandung Green Identity</span>
            </footer>

        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('main-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');

            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }

        document.addEventListener('submit', function (e) {
            const btn = e.target.querySelector('button[type="submit"][data-loading-text]');

            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.classList.add('opacity-70', 'cursor-wait');
                btn.textContent = btn.dataset.loadingText;
            }
        });
    </script>

    @stack('scripts')

</body>
</html>
