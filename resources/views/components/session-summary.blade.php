@props([
    'session' => null,
    'schoolClass' => null,
    'room' => 'Ruang Kelas',
    'totalStudents' => 0,
    'hadir' => 0,
    'izinSakit' => 0,
    'alpa' => 0,
    'classes' => [],
    'showClassPicker' => false,
    'showRegenerate' => false,
    'closeConfirm' => false,
])

@php
    $classes = collect($classes);
    $title = $schoolClass?->department?->name ?? 'Pemrograman Web & Mobile';
    $classCode = $schoolClass?->class_code;
@endphp

<section class="rounded-xl border border-[#EFF4FF] bg-white p-6 shadow-[0_2px_12px_rgba(15,35,75,0.03)] sm:p-8">
    <div class="flex flex-col gap-6 pb-0 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                @if ($session)
                    <span class="inline-flex items-center gap-2 font-semibold uppercase tracking-[0.6px] text-[#006C49]">
                        <span class="h-2 w-2 rounded-full bg-[#10B981]"></span>
                        Sesi Aktif
                    </span>
                @else
                    <span class="inline-flex items-center gap-2 font-semibold uppercase tracking-[0.6px] text-[#737686]">
                        <span class="h-2 w-2 rounded-full bg-[#94A3B8]"></span>
                        Sesi Belum Dibuka
                    </span>
                @endif

                <span class="text-[#C3C6D7]">&bull;</span>

                @if ($showClassPicker && $classes->isNotEmpty())
                    <select onchange="if (this.value) { window.location.href = '{{ route('dashboard') }}?class_id=' + encodeURIComponent(this.value); }"
                            title="Ganti kelas"
                            class="cursor-pointer appearance-none border-0 bg-transparent p-0 text-xs font-medium text-[#434655] focus:outline-none focus:ring-0">
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected($schoolClass?->id === $class->id)>{{ $class->class_code }}</option>
                        @endforeach
                    </select>
                @else
                    <span class="font-medium text-[#434655]">{{ $classCode ?? '—' }}</span>
                @endif
            </div>

            <h1 class="mt-1.5 text-2xl font-bold leading-[33px] tracking-[-0.6px] text-[#0B1C30]">{{ $title }}</h1>

            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-[#434655]">
                <span>{{ $room }}</span>
                <span class="text-[#C3C6D7]">&bull;</span>
                <span class="inline-flex items-center gap-1.5 rounded-md bg-[#EFF4FF] px-2.5 py-1 font-medium text-[#434655]">
                    @if ($session)
                        Sisa
                        <span id="passcode-countdown"
                              data-expires-at="{{ $session->passcode_expires_at?->toIso8601String() }}"
                              class="font-mono text-xs font-semibold text-[#0B1C30]">--:--</span>
                    @else
                        <span class="font-mono text-xs font-semibold text-[#737686]">Belum dibuat</span>
                    @endif
                </span>
            </div>
        </div>

        <div class="flex flex-col gap-3 self-stretch rounded-lg border border-[#DCE9FF] bg-[#EFF4FF] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:gap-6 lg:w-[362px] lg:self-auto">
            <div>
                <p class="text-xs font-medium tracking-[0.6px] text-[#434655]">TOKEN PRESENSI</p>
                <div class="mt-0.5 flex items-center gap-1.5">
                    <span id="passcode-display" class="text-[32px] font-bold leading-8 tracking-[3.2px] text-[#004AC6]">
                        {{ $session?->passcode ?? '— — — —' }}
                    </span>

                    @if ($session && $showRegenerate)
                        <form action="{{ route('class-sessions.regenerate', $session) }}" method="POST" class="inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" title="Buat kode baru" class="cursor-pointer rounded p-1 text-[#004AC6]/60 transition hover:bg-white/60 hover:text-[#004AC6]">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($session)
                <form action="{{ route('class-sessions.close', $session) }}" method="POST"
                      @if ($closeConfirm) onsubmit="return confirm('Tutup sesi presensi ini?')" @endif>
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="inline-flex h-9 w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-[#F5D0D0] bg-[#FDE8E8] px-3 text-xs font-semibold text-[#BA1A1A] transition hover:bg-[#FBD9D9] sm:w-auto">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9" />
                            <rect x="9.5" y="9.5" width="5" height="5" rx="0.5" fill="currentColor" />
                        </svg>
                        <span>Tutup Sesi</span>
                    </button>
                </form>
            @elseif ($schoolClass)
                <form action="{{ route('class-sessions.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="school_class_id" value="{{ $schoolClass->id }}">
                    <input type="hidden" name="redirect_to" value="dashboard">
                    <button type="submit"
                            class="inline-flex h-9 w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-[#004AC6] px-4 text-xs font-semibold text-white transition hover:bg-[#003EA8] sm:w-auto">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                            <circle cx="12" cy="12" r="9" />
                        </svg>
                        <span>Buka Sesi</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="mt-7 grid grid-cols-1 gap-3 border-t border-[#EFF4FF] pt-6 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
        <div class="flex min-h-[53px] items-center justify-between gap-3 rounded-lg border border-[#EDF2FA] bg-[#F8FAFF] px-4 py-3 sm:px-5">
            <span class="text-xs font-medium text-[#434655]">Total Siswa</span>
            <span id="stat-total" class="text-lg font-bold text-[#0B1C30]">{{ $totalStudents }}</span>
        </div>

        <div class="flex min-h-[53px] items-center justify-between gap-3 rounded-lg border border-[#EDF2FA] bg-[#F8FAFF] px-4 py-3 sm:px-5">
            <span class="text-xs font-medium text-[#434655]">Hadir</span>
            <span id="stat-hadir" class="text-lg font-bold text-[#006C49]">{{ $hadir }}</span>
        </div>

        <div class="flex min-h-[53px] items-center justify-between gap-3 rounded-lg border border-[#EDF2FA] bg-[#F8FAFF] px-4 py-3 sm:px-5">
            <span class="text-xs font-medium text-[#434655]">Izin / Sakit</span>
            <span id="stat-sakit-izin" class="text-lg font-bold text-[#784B00]">{{ $izinSakit }}</span>
        </div>

        <div class="flex min-h-[53px] items-center justify-between gap-3 rounded-lg border border-[#EDF2FA] bg-[#F8FAFF] px-4 py-3 sm:px-5">
            <span class="text-xs font-medium text-[#434655]">Alpa</span>
            <span id="stat-alpa" class="text-lg font-bold text-[#BA1A1A]">{{ $alpa }}</span>
        </div>
    </div>
</section>

@if ($session)
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const pollUrl = '{{ route('sessions.poll', $session) }}';
            const countdownEl = document.getElementById('passcode-countdown');
            let countdownExpiresAt = countdownEl ? new Date(countdownEl.dataset.expiresAt).getTime() : 0;

            const renderCountdown = () => {
                if (!countdownEl || !countdownExpiresAt) return;

                const remaining = Math.max(0, Math.floor((countdownExpiresAt - Date.now()) / 1000));
                countdownEl.classList.toggle('text-[#BA1A1A]', remaining === 0);

                if (remaining === 0) {
                    countdownEl.textContent = 'Kedaluwarsa';
                    return;
                }

                const minutes = String(Math.floor(remaining / 60)).padStart(2, '0');
                const seconds = String(remaining % 60).padStart(2, '0');
                countdownEl.textContent = `${minutes}:${seconds}`;
            };

            renderCountdown();
            setInterval(renderCountdown, 1000);

            setInterval(async () => {
                try {
                    const res = await fetch(pollUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();

                    if (data.passcode) {
                        const codeEl = document.getElementById('passcode-display');
                        if (codeEl) codeEl.textContent = data.passcode;
                    }

                    if (data.expires_at) {
                        countdownExpiresAt = new Date(data.expires_at).getTime();
                        renderCountdown();
                    }

                    if (typeof data.hadir === 'number') {
                        const el = document.getElementById('stat-hadir');
                        if (el) el.textContent = data.hadir;
                    }
                    if (typeof data.sakit_izin === 'number') {
                        const el = document.getElementById('stat-sakit-izin');
                        if (el) el.textContent = data.sakit_izin;
                    }
                    if (typeof data.alpa === 'number') {
                        const el = document.getElementById('stat-alpa');
                        if (el) el.textContent = data.alpa;
                    }
                } catch (e) {
                    console.error('Polling error', e);
                }
            }, 5000);
        });
    </script>
@endif
