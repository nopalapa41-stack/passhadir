<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Pass Absen' }} — Pass Hadir</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="min-h-full bg-[#f8faff] text-[#0b1c30] font-sans flex flex-col antialiased selection:bg-[#004ac6] selection:text-white">
    <header class="w-full bg-white border-b border-[#e6ecf5] sticky top-0 z-30">
        <div class="max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('check-in.create') }}" class="inline-flex items-center gap-2.5">
                <svg class="h-6 w-6 text-[#004ac6]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <polyline points="16 11 18 13 22 9" />
                </svg>
                <span class="text-[15px] font-bold tracking-tight text-[#004ac6]">Pass Hadir</span>
                <span class="hidden sm:inline-flex rounded-full bg-[#EFF4FF] px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide text-[#434655]">Pass Absen</span>
            </a>

            <a href="{{ route('login') }}"
               class="inline-flex h-9 items-center gap-2 rounded-lg border border-[#DCE4F0] bg-white px-3 text-xs font-semibold text-[#434655] transition hover:border-[#004ac6] hover:text-[#004ac6]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                    <circle cx="12" cy="7" r="4" />
                </svg>
                Login Guru / Admin
            </a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-10 sm:py-16">
        {{ $slot }}
    </main>

    <footer class="border-t border-[#e6ecf5] bg-white px-4 py-4 text-center text-[11px] text-[#737686]">
        Pass Hadir &bull; Presensi sekolah tanpa instalasi aplikasi
    </footer>
</body>
</html>
