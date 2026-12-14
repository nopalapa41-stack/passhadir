<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — Pass Hadir</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="min-h-full bg-[#F8F9FF] font-sans text-[#0B1C30] antialiased selection:bg-[#004AC6] selection:text-white"
      x-data="{ sidebarOpen: false }">
    @php
        $isAdmin = auth()->user()?->isAdmin() ?? false;

        $isDashboard = request()->routeIs('dashboard') || request()->routeIs('class-sessions.*');
        $isAnalytics = request()->routeIs('analytics.*');
        $isSettingsPage = request()->routeIs('settings.*');
        $isStudentPortal = request()->routeIs('student-portal.*');

        $variant = match (true) {
            $isStudentPortal => 'portal',
            $isAnalytics => 'report',
            $isSettingsPage => 'settings',
            $isDashboard => 'session',
            default => 'report',
        };

        $compact = $variant === 'session';

        $adminItems = $isAdmin ? [
            ['label' => 'Departemen', 'route' => 'departments.index', 'active' => request()->routeIs('departments.*'), 'disabled' => false, 'divider' => false],
            ['label' => 'Log Passcode', 'route' => 'passcode-logs.index', 'active' => request()->routeIs('passcode-logs.*'), 'disabled' => false, 'divider' => false],
            ['label' => 'Izin & Sakit', 'route' => 'leave-requests.index', 'active' => request()->routeIs('leave-requests.*'), 'disabled' => false, 'divider' => false],
        ] : [];

        $navItems = array_merge([
            ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => $isDashboard, 'disabled' => false, 'divider' => false],
            ['label' => 'Laporan & Rekapitulasi', 'route' => 'analytics.index', 'active' => $isAnalytics, 'disabled' => false, 'divider' => false],
        ], $adminItems, [
            ['label' => 'Pengaturan Sistem', 'route' => 'settings.edit', 'active' => $isSettingsPage, 'disabled' => false, 'divider' => false],
            ['label' => 'Portal Siswa', 'route' => 'student-portal.index', 'active' => $isStudentPortal, 'disabled' => false, 'divider' => true],
        ]);

        $breadcrumbTitle = match ($variant) {
            'session' => 'Dashboard Guru',
            'settings' => 'Pengaturan Sistem',
            'portal' => 'Portal Siswa',
            default => $isAnalytics ? 'Laporan & Rekapitulasi' : ($title ?? 'Laporan & Rekapitulasi'),
        };

        $breadcrumbSeparator = $compact ? '/' : '>';
        $breadcrumbCurrentClass = match ($variant) {
            'session' => 'font-medium text-[#0B1C30]',
            'report' => $isAnalytics ? 'font-medium text-[#004AC6]' : 'text-[#434655]',
            'settings' => 'text-[#434655]',
            'portal' => 'font-medium text-[#0B1C30]',
        };
        $breadcrumbHomeClass = $compact ? 'text-[#434655]' : 'font-medium text-[#0B1C30]';

        $showCaret = $variant !== 'session';
        $brandHref = route('dashboard');

        $navItemClass = 'flex h-12 items-center rounded-lg px-4 text-base font-normal';
        $navActiveClass = 'bg-[#004AC6] text-white font-medium';
        $navIdleClass = 'text-[#434655] hover:bg-[#E4EDFB] transition-colors';
    @endphp

    <div class="flex min-h-screen">
        {{-- Mobile sidebar backdrop --}}
        <div x-show="sidebarOpen"
             @click="sidebarOpen = false"
             x-transition:enter="transition-opacity ease-linear duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-40 bg-[#0B1C30]/30 backdrop-blur-[2px] lg:hidden"
             style="display: none;"></div>

        {{-- Sidebar --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 flex-col bg-[#EFF4FF] pb-10 pt-10 transition-transform duration-300 ease-in-out lg:static lg:translate-x-0">
            <div class="flex h-6 items-center justify-between px-8">
                <a href="{{ $brandHref }}" class="flex items-center gap-2">
                    <svg class="h-[19px] w-[23px] text-[#004AC6]" viewBox="0 0 24 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="5.5" r="3.5" />
                        <path d="M2.5 18v-1.5a6 6 0 0 1 6-6h3" />
                        <path d="M14.5 15.5l2 2 4.5-5" />
                    </svg>
                    <span class="text-[16px] font-medium tracking-[-0.3px] text-[#004AC6]">Pass Hadir</span>
                </a>
                <button @click="sidebarOpen = false" class="rounded-md p-1 text-[#434655] hover:text-[#0B1C30] lg:hidden ph-focus-ring" aria-label="Tutup menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="mt-6 flex flex-1 flex-col gap-1 overflow-y-auto px-4">
                @foreach ($navItems as $item)
                    @php
                        $groupGap = $item['divider'] ? 'mt-2 border-t border-[#D8E2F3] pt-2' : '';
                    @endphp

                    @if ($item['disabled'])
                        <span title="Menu ini tidak tersedia untuk peran Anda"
                              class="{{ $navItemClass }} {{ $groupGap }} {{ $navIdleClass }} cursor-not-allowed">
                            {{ $item['label'] }}
                        </span>
                    @else
                        <a href="{{ route($item['route']) }}"
                           class="{{ $navItemClass }} {{ $groupGap }} {{ $item['active'] ? $navActiveClass : $navIdleClass }}">
                            {{ $item['label'] }}
                        </a>
                    @endif
                @endforeach
            </nav>

            <div class="mt-auto px-8 pt-6">
                <p class="text-xs text-[#434655]">v2.4.0 <span class="text-[#AAB2C0]">•</span> Pass Hadir</p>
            </div>
        </aside>

        {{-- Right column --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-[#EEF3FA] bg-white/90 px-4 backdrop-blur-md sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                    <button @click="sidebarOpen = true" class="shrink-0 rounded-lg p-2 text-[#434655] hover:bg-[#EFF4FF] lg:hidden ph-focus-ring" aria-label="Buka menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <nav class="flex min-w-0 items-center gap-2 text-xs">
                        <span class="shrink-0 {{ $breadcrumbHomeClass }}">Pass Hadir</span>
                        <span class="{{ $compact ? 'text-[#737686]' : 'text-[#8A93A6]' }}">{{ $breadcrumbSeparator }}</span>
                        <span class="truncate {{ $breadcrumbCurrentClass }}">{{ $breadcrumbTitle }}</span>
                    </nav>
                </div>

                <div class="flex shrink-0 items-center gap-4">
                    <div x-data="{ userMenu: false }" class="relative">
                        <button @click="userMenu = !userMenu" class="flex cursor-pointer items-center gap-3 text-left focus:outline-none">
                            @if (! $compact)
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#004AC6] text-white">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                        <circle cx="12" cy="7" r="4" />
                                    </svg>
                                </div>
                            @endif

                            <div class="hidden text-left sm:block">
                                <p class="text-[13px] font-medium leading-tight text-[#0B1C30]">{{ auth()->user()?->name ?? 'Pengguna' }}</p>
                                <p class="mt-0.5 text-xs leading-tight text-[#434655]">
                                    {{ auth()->user()?->isAdmin() ? 'Administrator' : (auth()->user()?->department ? 'Guru ' . auth()->user()->department : 'Guru') }}
                                </p>
                            </div>

                            @if ($compact)
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#004AC6] text-white">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                        <circle cx="12" cy="7" r="4" />
                                    </svg>
                                </div>
                            @endif

                            @if ($showCaret)
                                <svg class="hidden h-2.5 w-2.5 text-[#434655] sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            @endif
                        </button>

                        <div x-show="userMenu"
                             @click.outside="userMenu = false"
                             class="absolute right-0 z-50 mt-2 w-56 divide-y divide-[#EFF4FF] rounded-lg border border-[#E2E8F0] bg-white py-2 shadow-xl"
                             style="display: none;">
                            <div class="px-4 py-2 text-xs text-[#737686]">
                                Masuk sebagai <strong class="block truncate text-[#0B1C30]">{{ auth()->user()?->email }}</strong>
                            </div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full cursor-pointer items-center gap-2 px-4 py-2 text-left text-xs font-semibold text-[#BA1A1A] hover:bg-[#FDE8E8]/50">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    <span>Keluar Akun</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1">
                <div class="mx-auto w-full max-w-[1024px] px-4 pb-8 pt-2 sm:px-6 lg:px-8">
                    @if (session('success'))
                        <div class="mb-6 flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                            <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-6 flex items-center gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-[#BA1A1A]">
                            <svg class="h-5 w-5 shrink-0 text-[#BA1A1A]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</body>
</html>
