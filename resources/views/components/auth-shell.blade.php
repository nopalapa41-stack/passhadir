@props(['title', 'subtitle'])

<div class="grid min-h-screen w-full grid-cols-1 bg-[#F8F9FF] lg:grid-cols-[55%_45%]">
    {{-- Left hero panel --}}
    <section class="relative flex flex-col overflow-hidden bg-[linear-gradient(135deg,#1D4ED8_0%,#2563EB_48%,#3730A3_100%)] px-6 py-8 text-white sm:px-12 sm:py-12 lg:px-20 lg:py-20">
        <div class="pointer-events-none absolute -right-24 bottom-[-10rem] h-[34rem] w-[34rem] rounded-full bg-[#1E1B4B]/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-32 -top-32 h-80 w-80 rounded-full bg-white/10 blur-3xl"></div>

        <div class="relative z-10">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl border border-white/20 bg-white/10 backdrop-blur-sm">
                    <svg class="h-6 w-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                        <circle cx="12" cy="7" r="4" />
                    </svg>
                </div>
                <span class="text-[30px] font-bold leading-none tracking-[-0.75px] text-white">Pass Hadir</span>
            </div>
            <p class="mt-5 text-base font-normal text-[#DBEAFE]">Sistem Presensi Siswa &amp; Guru</p>
        </div>

        <div class="relative z-10 hidden flex-1 items-center py-12 lg:flex lg:py-16 lg:pb-[98px]">
            <div class="max-w-[544px]">
                <div class="inline-flex h-[26px] items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 text-xs font-medium text-white backdrop-blur-sm">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#6CF8BB]"></span>
                    <span>Platform Presensi Terintegrasi &amp; Real-time</span>
                </div>

                <h1 class="mt-6 text-[36px] font-bold leading-[1.08] tracking-[-1.2px] text-white sm:text-[42px] lg:text-[48px] lg:leading-[48px]">
                    Kelola kehadiran<br>
                    akademik sekolah<br>
                    secara mudah, tepat,<br>
                    dan transparan.
                </h1>
            </div>
        </div>
    </section>

    {{-- Right auth card --}}
    <section class="flex items-center justify-center bg-[#F8F9FF] px-4 py-8 sm:px-6 sm:py-12 lg:p-16">
        <div class="w-full max-w-[448px] rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-[0_2px_12px_rgba(15,35,75,0.04)] sm:p-10">
            <div class="mb-7 text-center">
                <h2 class="text-2xl font-bold leading-8 tracking-[-0.6px] text-[#0F172A]">{{ $title }}</h2>
                <p class="mt-1.5 text-sm text-[#64748B]">{{ $subtitle }}</p>
            </div>

            <x-auth-session-status class="mb-4" :status="session('status')" />

            {{ $slot }}
        </div>
    </section>
</div>
