<x-layouts.app title="Laporan & Rekapitulasi">
    @php
        $fmtPct = fn (float $value): string => rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
        $distribution = $summary['distribution'];
        $distTotal = max(1, $distribution['total']);
        $share = fn (int $count): int => (int) round($count / $distTotal * 100);

        $avatarPalette = [
            'bg-[#E5EDFF] text-[#004AC6]',
            'bg-[#FEF0DB] text-[#B45309]',
            'bg-[#DFFAEA] text-[#006C49]',
            'bg-[#FDE8E8] text-[#BA1A1A]',
            'bg-[#F3E8FF] text-[#7E22CE]',
        ];
    @endphp

    <div class="space-y-6"
         x-data="{
             historyOpen: false,
             historyLoading: false,
             historyError: null,
             historyStudent: { name: '', nis: '', class: '' },
             historyRows: [],
             async openHistory(url, name, nis) {
                 this.historyOpen = true;
                 this.historyLoading = true;
                 this.historyError = null;
                 this.historyStudent = { name, nis, class: '' };
                 this.historyRows = [];

                 try {
                     const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                     if (!response.ok) throw new Error('request_failed');

                     const data = await response.json();
                     this.historyStudent = data.student;
                     this.historyRows = data.rows;
                 } catch (error) {
                     this.historyError = 'Gagal memuat riwayat siswa. Coba lagi.';
                 } finally {
                     this.historyLoading = false;
                 }
             }
         }"
         @keydown.escape.window="historyOpen = false">
        {{-- Header --}}
        <section class="relative overflow-hidden rounded-xl border border-[#EFF4FF] bg-white p-6 shadow-[0_2px_12px_rgba(15,35,75,0.03)]">
            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#EFF4FF] px-2 py-0.5 text-[10px] font-semibold text-[#004AC6]">
                            <span class="h-1 w-1 rounded-full bg-[#004AC6]"></span>
                            {{ $semesterLabel }}
                        </span>
                        <span class="text-[10px] font-semibold uppercase tracking-[0.8px] text-[#004AC6]">Laporan Resmi Akademik</span>
                    </div>

                    <h1 class="mt-1 text-[28px] font-semibold leading-9 tracking-[-0.8px] text-[#0B1C30]">
                        Rekapitulasi &amp; Laporan Presensi
                    </h1>

                    <p class="mt-1 max-w-[640px] text-sm leading-5 text-[#434655]">
                        Pantau rasio absensi berkala, tren kehadiran mingguan, dan rekap individual murid untuk kelayakan ujian serta evaluasi bimbingan konseling.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <a href="{{ route('analytics.export.excel', ['class_id' => $selectedClass->id, 'period' => $period, 'search' => $search, 'status' => $statusFilter]) }}"
                       class="inline-flex h-[38px] items-center gap-2 rounded-lg border border-[#DCE4F0] bg-white px-5 text-[13px] font-semibold text-[#0B1C30] transition hover:bg-[#F8F9FF]">
                        <svg class="h-4 w-4 text-[#006C49]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Export Excel (.xls)</span>
                    </a>

                    <a href="{{ route('analytics.export.pdf', ['class_id' => $selectedClass->id, 'period' => $period, 'search' => $search, 'status' => $statusFilter]) }}"
                       target="_blank"
                       rel="noopener"
                       class="inline-flex h-[38px] items-center gap-2 rounded-lg bg-[#004AC6] px-5 text-[13px] font-semibold text-white transition hover:bg-[#003EA8]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Cetak / Simpan PDF</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- Filters --}}
        <section class="rounded-xl border border-[#EFF4FF] bg-white p-5 shadow-[0_2px_12px_rgba(15,35,75,0.03)]">
            <form method="GET" action="{{ route('analytics.index') }}" class="grid grid-cols-1 items-end gap-4 md:grid-cols-12">
                <div class="md:col-span-3">
                    <label class="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-[#0B1C30]">
                        <svg class="h-3.5 w-3.5 text-[#004AC6]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <span>Rombel / Kelas</span>
                    </label>
                    <div class="relative">
                        <div class="flex h-[46px] w-full items-center rounded-lg border border-[#EFF4FF] bg-[#F5F8FF] px-3">
                            <p class="pr-1 text-sm leading-4 text-[#0B1C30]">
                                {{ $selectedClass->class_code }} ({{ $selectedClass->department?->name ?? 'Reguler' }})
                            </p>
                        </div>
                        <select name="class_id" onchange="this.form.submit()" class="absolute inset-0 h-full w-full cursor-pointer appearance-none opacity-0">
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected($selectedClass->id === $class->id)>
                                    {{ $class->class_code }} ({{ $class->department?->name ?? 'Reguler' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-[#0B1C30]">
                        <svg class="h-3.5 w-3.5 text-[#004AC6]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        <span>Mata Pelajaran</span>
                    </label>
                    <div class="flex h-[46px] w-full items-center rounded-lg border border-[#EFF4FF] bg-[#F5F8FF] px-3"
                         title="Rekap mengikuti seluruh sesi pada rombel terpilih">
                        <p class="truncate pr-1 text-sm leading-4 text-[#0B1C30]">
                            {{ $selectedClass->department?->name ?? 'Semua Mata Pelajaran' }}
                        </p>
                    </div>
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-[#0B1C30]">
                        <svg class="h-3.5 w-3.5 text-[#004AC6]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Rentang Periode</span>
                    </label>
                    <div class="relative">
                        <div class="flex h-[46px] w-full items-center rounded-lg border border-[#EFF4FF] bg-[#F5F8FF] px-3">
                            <p class="pr-1 text-sm leading-4 text-[#0B1C30]">
                                {{ $periodOptions[$period] ?? reset($periodOptions) }}
                            </p>
                        </div>
                        <select name="period" onchange="this.form.submit()" class="absolute inset-0 h-full w-full cursor-pointer appearance-none opacity-0">
                            @foreach ($periodOptions as $value => $label)
                                <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-2 md:col-span-3">
                    <button type="submit"
                            class="inline-flex h-[46px] flex-1 items-center justify-center gap-2 rounded-lg bg-[#004AC6] px-4 text-sm font-semibold text-white transition hover:bg-[#003EA8]">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter Data</span>
                    </button>

                    <a href="{{ route('analytics.index') }}"
                       title="Reset filter"
                       class="flex h-[46px] w-8 shrink-0 items-center justify-center text-[#434655] transition hover:text-[#004AC6]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </a>
                </div>
            </form>
        </section>

        {{-- KPI cards --}}
        <section class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative h-[122px] rounded-xl border border-[#EFF4FF] bg-white p-6 shadow-[0_2px_12px_rgba(15,35,75,0.03)]">
                <p class="text-xs font-medium text-[#434655]">Rata-rata Presensi</p>
                <p class="mt-3 text-[36px] font-bold leading-none tracking-[-1.2px] text-[#0B1C30]">{{ $fmtPct($summary['rate']) }}%</p>
                <div class="absolute right-6 top-6 flex h-9 w-9 items-center justify-center rounded-lg bg-[#DFFAEA] text-[#006C49]">
                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </div>
            </div>

            <div class="relative h-[122px] rounded-xl border border-[#EFF4FF] bg-white p-6 shadow-[0_2px_12px_rgba(15,35,75,0.03)]">
                <p class="text-xs font-medium text-[#434655]">Total Siswa Terdaftar</p>
                <p class="mt-3 text-[36px] font-bold leading-none tracking-[-1.2px] text-[#0B1C30]">
                    {{ $summary['total_students'] }} <span class="text-sm font-normal tracking-normal text-[#434655]">Siswa</span>
                </p>
                <div class="absolute right-6 top-6 flex h-9 w-9 items-center justify-center rounded-lg bg-[#EFF4FF] text-[#004AC6]">
                    <svg class="h-[18px] w-[18px]" fill="currentColor" viewBox="0 0 24 24">
                        <rect x="4" y="11" width="4" height="9" rx="1" />
                        <rect x="10" y="4" width="4" height="16" rx="1" />
                        <rect x="16" y="7" width="4" height="13" rx="1" />
                    </svg>
                </div>
            </div>

            <div class="relative h-[122px] rounded-xl border border-[#EFF4FF] bg-white p-6 shadow-[0_2px_12px_rgba(15,35,75,0.03)]">
                <p class="text-xs font-medium text-[#434655]">Izin &amp; Sakit Disetujui</p>
                <p class="mt-3 text-[36px] font-bold leading-none tracking-[-1.2px] text-[#0B1C30]">
                    {{ $summary['izin_sakit'] }} <span class="text-sm font-normal tracking-normal text-[#434655]">Kasus</span>
                </p>
                <div class="absolute right-6 top-6 flex h-9 w-9 items-center justify-center rounded-lg bg-[#FEF0DB] text-[#B45309]">
                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7a4.5 4.5 0 10-9 0v3.5M6 10.5h12A1.5 1.5 0 0119.5 12v7a1.5 1.5 0 01-1.5 1.5H6A1.5 1.5 0 014.5 19v-7A1.5 1.5 0 016 10.5z" />
                        <circle cx="12" cy="15.5" r="1.2" fill="currentColor" stroke="none" />
                    </svg>
                </div>
            </div>

            <div class="relative h-[122px] rounded-xl border border-[#EFF4FF] bg-white p-6 shadow-[0_2px_12px_rgba(15,35,75,0.03)]">
                <p class="text-xs font-medium leading-snug text-[#434655]">Alpha (Tanpa Keterangan)</p>
                <p class="mt-3 text-[36px] font-bold leading-none tracking-[-1.2px] text-[#BA1A1A]">
                    {{ $summary['alpa'] }} <span class="text-sm font-normal tracking-normal text-[#434655]">Insiden</span>
                </p>
                <div class="absolute right-6 top-6 flex h-9 w-9 items-center justify-center rounded-lg bg-[#FDE8E8] text-[#DC2626]">
                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            </div>
        </section>

        {{-- Charts --}}
        <section class="grid grid-cols-1 items-stretch gap-5 lg:grid-cols-[minmax(0,633fr)_minmax(0,307fr)]">
            <div class="flex flex-col rounded-xl border border-[#EFF4FF] bg-white p-6 shadow-[0_2px_12px_rgba(15,35,75,0.03)]">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold leading-6 text-[#0B1C30]">Tren Kehadiran Mingguan</h2>
                        <p class="mt-0.5 text-xs text-[#434655]">Rata-rata persentase per minggu pada mata pelajaran berjalan</p>
                    </div>

                    <div class="flex shrink-0 items-center gap-4 text-xs font-medium text-[#434655]">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-[2px] bg-[#004AC6]"></span>
                            Aktual
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-[2px] bg-[#DCE9FF]"></span>
                            Absen/Izin
                        </span>
                    </div>
                </div>

                <div class="mt-6 flex items-end gap-4 px-2 sm:px-5">
                    @foreach ($weeklyTrend as $bar)
                        <div class="flex w-full flex-col items-center">
                            <div class="flex h-[128px] w-full items-end justify-center">
                                <div class="w-full max-w-12 rounded-t-lg {{ $bar['current'] ? 'bg-[#006C49]' : 'bg-[#004AC6]' }}"
                                     title="{{ $fmtPct($bar['pct']) }}%"
                                     style="height: {{ max(2, min(100, $bar['pct'])) }}%"></div>
                            </div>
                            <span class="mt-2 text-[11px] {{ $bar['current'] ? 'font-bold text-[#0B1C30]' : 'text-[#737686]' }}">
                                {{ $bar['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 flex flex-col gap-2 border-t border-[#EFF4FF] pt-3 text-xs sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-[#434655]">*Minggu berjalan dihitung berdasarkan 2 sesi tatap muka terakhir.</span>
                    <a href="#tabel-rekap" class="shrink-0 font-semibold text-[#004AC6] hover:underline">Lihat Detail Grafik &rarr;</a>
                </div>
            </div>

            <div class="flex flex-col justify-between rounded-xl border border-[#EFF4FF] bg-white p-6 shadow-[0_2px_12px_rgba(15,35,75,0.03)]">
                <div>
                    <div>
                        <h2 class="text-base font-semibold leading-6 text-[#0B1C30]">Distribusi Status Kehadiran</h2>
                        <p class="mt-0.5 text-xs text-[#434655]">Komposisi dari {{ $distribution['total'] }} akumulasi checklist siswa</p>
                    </div>

                    <div class="mt-6 flex h-2 w-full overflow-hidden rounded-full bg-[#EFF4FF]">
                        <div class="h-full bg-[#006C49]" style="width: {{ $share($distribution['hadir']) }}%"></div>
                        <div class="h-full bg-[#004AC6]" style="width: {{ $share($distribution['sakit']) }}%"></div>
                        <div class="h-full bg-[#D97706]" style="width: {{ $share($distribution['izin']) }}%"></div>
                        <div class="h-full bg-[#DC2626]" style="width: {{ $share($distribution['alpa']) }}%"></div>
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-2.5">
                        <div class="rounded-lg border border-[#EDF2FA] bg-[#F8FAFF] p-3">
                            <div class="flex items-center gap-1.5 text-[11px] font-medium text-[#434655]">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#006C49]"></span>
                                <span>Hadir</span>
                            </div>
                            <p class="mt-1 text-xs font-semibold text-[#0B1C30]">{{ $distribution['hadir'] }} Sesi ({{ $share($distribution['hadir']) }}%)</p>
                        </div>

                        <div class="rounded-lg border border-[#EDF2FA] bg-[#F8FAFF] p-3">
                            <div class="flex items-center gap-1.5 text-[11px] font-medium text-[#434655]">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#004AC6]"></span>
                                <span>Sakit</span>
                            </div>
                            <p class="mt-1 text-xs font-semibold text-[#0B1C30]">{{ $distribution['sakit'] }} Sesi ({{ $share($distribution['sakit']) }}%)</p>
                        </div>

                        <div class="rounded-lg border border-[#EDF2FA] bg-[#F8FAFF] p-3">
                            <div class="flex items-center gap-1.5 text-[11px] font-medium text-[#434655]">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#D97706]"></span>
                                <span>Izin</span>
                            </div>
                            <p class="mt-1 text-xs font-semibold text-[#0B1C30]">{{ $distribution['izin'] }} Sesi ({{ $share($distribution['izin']) }}%)</p>
                        </div>

                        <div class="rounded-lg border border-[#EDF2FA] bg-[#F8FAFF] p-3">
                            <div class="flex items-center gap-1.5 text-[11px] font-medium text-[#434655]">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#DC2626]"></span>
                                <span>Alpha</span>
                            </div>
                            <p class="mt-1 text-xs font-semibold text-[#BA1A1A]">{{ $distribution['alpa'] }} Sesi ({{ $share($distribution['alpa']) }}%)</p>
                        </div>
                    </div>
                </div>

                <p class="mt-5 text-xs leading-relaxed text-[#434655]">
                    @if ($summary['rate'] >= 85)
                        Tingkat kepatuhan presensi kelas melampaui standar akreditasi A (&ge; 85%).
                    @else
                        Tingkat kepatuhan presensi kelas masih di bawah standar akreditasi A (85%).
                    @endif
                </p>
            </div>
        </section>

        {{-- Recap table --}}
        <section id="tabel-rekap" class="overflow-hidden rounded-xl border border-[#EFF4FF] bg-white shadow-[0_2px_12px_rgba(15,35,75,0.03)]">
            <div class="flex flex-col gap-4 border-b border-[#EFF4FF] p-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#EFF4FF] text-[#004AC6]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h2 class="text-base font-semibold text-[#0B1C30]">Data Rekapitulasi Presensi Siswa</h2>
                    <span class="rounded bg-[#EFF4FF] px-2 py-0.5 text-[11px] font-semibold text-[#004AC6]">{{ $summary['sessions_count'] }} Pertemuan</span>
                </div>

                <form method="GET" action="{{ route('analytics.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                    <input type="hidden" name="period" value="{{ $period }}">

                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-[#737686]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Cari nama atau NIS..."
                               class="h-8 w-60 rounded-md border border-[#DCE4F0] bg-[#F8FAFF] py-1.5 pl-8 pr-3 text-xs text-[#0B1C30] placeholder-[#737686] focus:border-[#004AC6] focus:outline-none focus:ring-2 focus:ring-[#004AC6]/15">
                    </div>

                    <select name="status"
                            onchange="this.form.submit()"
                            class="h-8 w-40 rounded-md border border-[#DCE4F0] bg-[#F8FAFF] px-2.5 text-xs text-[#434655] focus:border-[#004AC6] focus:outline-none focus:ring-2 focus:ring-[#004AC6]/15">
                        <option value="">Semua Status</option>
                        @foreach (['Sempurna', 'Aman', 'Perhatian', 'Peringatan'] as $option)
                            <option value="{{ $option }}" @selected($statusFilter === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[960px] table-fixed text-left">
                    <thead class="border-b border-[#EFF4FF] bg-[#F5F8FF] text-[11px] font-semibold uppercase tracking-[0.4px] text-[#434655]">
                        <tr>
                            <th class="h-[46px] w-[58px] px-3 font-semibold">No</th>
                            <th class="h-[46px] w-[110px] px-3 font-semibold">Nis / Nisn</th>
                            <th class="h-[46px] w-[175px] px-3 font-semibold">Nama Siswa</th>
                            <th class="h-[46px] w-[70px] px-2 text-center font-semibold">Total Sesi</th>
                            <th class="h-[46px] w-[56px] px-2 text-center font-semibold">H</th>
                            <th class="h-[46px] w-[56px] px-2 text-center font-semibold">S</th>
                            <th class="h-[46px] w-[56px] px-2 text-center font-semibold">I</th>
                            <th class="h-[46px] w-[56px] px-2 text-center font-semibold">A</th>
                            <th class="h-[46px] w-[110px] px-2 text-center font-semibold">Persentase</th>
                            <th class="h-[46px] w-[135px] px-2 text-center font-semibold">Keterangan</th>
                            <th class="h-[46px] w-[70px] px-2 text-center font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFF4FF]">
                        @forelse ($recap as $row)
                            @php
                                $pctText = rtrim(rtrim(number_format($row->pct, 1, '.', ''), '0'), '.');
                                $badgeClass = match ($row->status) {
                                    'Sempurna', 'Aman' => 'bg-[#6CF8BB] text-[#005236]',
                                    'Perhatian' => 'bg-[#FEF0DB] text-[#784B00]',
                                    default => 'bg-[#FDE8E8] text-[#BA1A1A]',
                                };
                                $dotClass = match ($row->status) {
                                    'Sempurna', 'Aman' => 'bg-[#006C49]',
                                    'Perhatian' => 'bg-[#D97706]',
                                    default => 'bg-[#DC2626]',
                                };
                            @endphp
                            <tr class="h-[100px] align-middle transition hover:bg-[#F8F9FF]">
                                <td class="px-3 text-center text-xs text-[#434655]">
                                    {{ $recap->firstItem() + $loop->index }}
                                </td>
                                <td class="px-3 font-mono text-xs text-[#434655]">
                                    {{ $row->student->nis }}
                                </td>
                                <td class="px-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $avatarPalette[$row->student->id % 5] }}">
                                            {{ $row->student->initials() }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="break-words text-sm font-medium leading-[1.15] text-[#0B1C30]">{{ $row->student->name }}</p>
                                            <p class="mt-1 text-xs leading-tight text-[#737686]">Siswa <span class="text-[#C3C6D7]">&bull;</span></p>
                                            <p class="text-xs leading-tight text-[#737686]">{{ $selectedClass->class_code }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-2 text-center text-sm font-medium text-[#0B1C30]">{{ $row->total }}</td>
                                <td class="px-2 text-center text-sm font-semibold {{ $row->h > 0 ? 'text-[#0B1C30]' : 'text-[#AAB2C0]' }}">{{ $row->h }}</td>
                                <td class="px-2 text-center text-sm font-semibold {{ $row->s > 0 ? 'text-[#006C49]' : 'text-[#AAB2C0]' }}">{{ $row->s }}</td>
                                <td class="px-2 text-center text-sm font-semibold {{ $row->i > 0 ? 'text-[#B45309]' : 'text-[#AAB2C0]' }}">{{ $row->i }}</td>
                                <td class="px-2 text-center text-sm font-semibold {{ $row->a > 0 ? 'text-[#BA1A1A]' : 'text-[#AAB2C0]' }}">{{ $row->a }}</td>
                                <td class="px-2 text-center text-sm font-semibold {{ $row->pct < 75 ? 'text-[#BA1A1A]' : 'text-[#0B1C30]' }}">
                                    {{ $pctText }}%
                                </td>
                                <td class="px-2 text-center">
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badgeClass }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
                                        {{ $row->status }}
                                    </span>
                                </td>
                                <td class="px-2 text-center">
                                    @if ($row->status === 'Peringatan')
                                        <button type="button"
                                                title="Lihat riwayat siswa (peringatan)"
                                                data-action="{{ route('analytics.students.history', ['student' => $row->student, 'class_id' => $selectedClass->id, 'period' => $period]) }}"
                                                data-name="{{ $row->student->name }}"
                                                data-nis="{{ $row->student->nis }}"
                                                @click="openHistory($el.dataset.action, $el.dataset.name, $el.dataset.nis)"
                                                class="cursor-pointer rounded-md p-1.5 text-[#DC2626] transition hover:bg-[#FDE8E8]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                            </svg>
                                        </button>
                                    @else
                                        <button type="button"
                                                title="Lihat detail siswa"
                                                data-action="{{ route('analytics.students.history', ['student' => $row->student, 'class_id' => $selectedClass->id, 'period' => $period]) }}"
                                                data-name="{{ $row->student->name }}"
                                                data-nis="{{ $row->student->nis }}"
                                                @click="openHistory($el.dataset.action, $el.dataset.name, $el.dataset.nis)"
                                                class="cursor-pointer rounded-md p-1.5 text-[#737686] transition hover:bg-[#EFF4FF] hover:text-[#004AC6]">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-4 py-12 text-center text-xs text-[#737686]">
                                    Tidak ada siswa yang cocok dengan filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-[#EFF4FF] p-5 text-xs text-[#434655] sm:flex-row sm:items-center sm:justify-between">
                <div>
                    Menampilkan
                    <span class="font-medium text-[#0B1C30]">{{ $recap->firstItem() ?? 0 }} &ndash; {{ $recap->lastItem() ?? 0 }}</span>
                    dari
                    <span class="font-medium text-[#0B1C30]">{{ $recap->total() }}</span>
                    siswa terdaftar
                </div>

                <x-pagination :paginator="$recap" />
            </div>
        </section>

        {{-- Threshold notice --}}
        <section class="flex items-start gap-4 rounded-xl border border-[#EFF4FF] bg-[#F5F8FF] p-5">
            <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#E5EDFF] text-[#004AC6]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h3 class="text-[15px] font-semibold text-[#0B1C30]">Ketentuan Ambang Batas Kehadiran</h3>
                <p class="mt-1 max-w-[840px] text-xs leading-[19.5px] text-[#434655]">
                    Berdasarkan Peraturan Akademik Kurikulum Merdeka SMK Pass Hadir, siswa dengan persentase kehadiran di bawah 75% pada suatu mata pelajaran tidak memenuhi syarat mengikuti Sumatif Akhir Semester (SAS) tanpa surat rekomendasi khusus serta penugasan pengganti dari guru pengampu bersangkutan.
                </p>
            </div>
        </section>

        {{-- Student history modal --}}
        <div x-show="historyOpen"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B1C30]/40 p-4 backdrop-blur-[2px]"
             style="display: none;"
             role="dialog"
             aria-modal="true"
             aria-labelledby="student-history-title">
            <div @click.outside="historyOpen = false"
                 class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-[#EFF4FF] bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-[#EFF4FF] px-6 py-5">
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.8px] text-[#004AC6]">Riwayat Kehadiran Siswa</p>
                        <h3 id="student-history-title" class="mt-1 truncate text-lg font-semibold text-[#0B1C30]" x-text="historyStudent.name"></h3>
                        <p class="mt-0.5 text-xs text-[#434655]">
                            <span x-text="historyStudent.nis"></span>
                            <span class="px-1 text-[#C3C6D7]">&bull;</span>
                            <span x-text="historyStudent.class"></span>
                        </p>
                    </div>
                    <button type="button"
                            @click="historyOpen = false"
                            class="cursor-pointer rounded-md p-1.5 text-[#737686] transition hover:bg-[#EFF4FF] hover:text-[#0B1C30]"
                            aria-label="Tutup riwayat siswa">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="min-h-[240px] flex-1 overflow-y-auto px-6 py-5">
                    <div x-show="historyLoading" class="space-y-3" style="display: none;">
                        <div class="h-10 animate-pulse rounded-lg bg-[#EFF4FF]"></div>
                        <div class="h-10 animate-pulse rounded-lg bg-[#EFF4FF]"></div>
                        <div class="h-10 animate-pulse rounded-lg bg-[#EFF4FF]"></div>
                    </div>

                    <div x-show="historyError" class="rounded-lg border border-[#F5D0D0] bg-[#FDE8E8] px-4 py-3 text-sm text-[#BA1A1A]" style="display: none;">
                        <span x-text="historyError"></span>
                    </div>

                    <div x-show="!historyLoading && !historyError && historyRows.length === 0"
                         class="flex min-h-[200px] flex-col items-center justify-center rounded-lg border border-dashed border-[#DCE4F0] bg-[#F8FAFF] px-4 text-center"
                         style="display: none;">
                        <svg class="h-8 w-8 text-[#AAB2C0]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <p class="mt-2 text-sm font-medium text-[#434655]">Belum ada riwayat pada periode ini.</p>
                    </div>

                    <div x-show="!historyLoading && !historyError && historyRows.length > 0" class="overflow-x-auto" style="display: none;">
                        <table class="w-full min-w-[560px] text-left text-xs">
                            <thead class="border-b border-[#EFF4FF] text-[10px] font-semibold uppercase tracking-[0.5px] text-[#737686]">
                                <tr>
                                    <th class="pb-2.5 pr-3 font-semibold">Tanggal</th>
                                    <th class="pb-2.5 pr-3 font-semibold">Hari</th>
                                    <th class="pb-2.5 pr-3 font-semibold">Status</th>
                                    <th class="pb-2.5 pr-3 font-semibold">Check-in</th>
                                    <th class="pb-2.5 font-semibold">Guru / Sesi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EFF4FF]">
                                <template x-for="(row, index) in historyRows" :key="index">
                                    <tr class="align-middle">
                                        <td class="py-3 pr-3 font-medium text-[#0B1C30]" x-text="row.date"></td>
                                        <td class="py-3 pr-3 text-[#434655]" x-text="row.day"></td>
                                        <td class="py-3 pr-3">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                                  :class="row.status === 'Hadir' ? 'bg-[#DFFAEA] text-[#005236]' : (row.status === 'Terlambat' || row.status === 'Izin' || row.status === 'Sakit' ? 'bg-[#FEF0DB] text-[#784B00]' : 'bg-[#FDE8E8] text-[#BA1A1A]')"
                                                  x-text="row.status"></span>
                                        </td>
                                        <td class="py-3 pr-3 font-mono text-[#434655]" x-text="row.time"></td>
                                        <td class="py-3 text-[#434655]" x-text="row.teacher"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-[#EFF4FF] px-6 py-4">
                    <p class="text-xs text-[#737686]">
                        Periode: <span class="font-medium text-[#434655]" x-text="historyStudent.class ? '{{ $periodLabel }}' : ''"></span>
                    </p>
                    <button type="button"
                            @click="historyOpen = false"
                            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#EFF4FF] px-5 text-sm font-medium text-[#0B1C30] transition hover:bg-[#E4EDFB]">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
