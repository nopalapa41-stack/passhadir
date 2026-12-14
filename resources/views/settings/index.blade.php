<x-layouts.app title="Pengaturan Sistem">
    <div class="mt-8 w-full max-w-[960px]">
        <header>
            <h1 class="text-2xl font-semibold text-[#0B1C30]">Pengaturan Sistem</h1>
            <p class="mt-1 max-w-2xl text-sm leading-6 text-[#434655]">
                Konfigurasi durasi presensi, validasi kehadiran siswa, dan notifikasi rekap harian sekolah.
            </p>
        </header>

        <form action="{{ route('settings.update') }}" method="POST" class="mt-6">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                <section class="rounded-xl border border-[#E2E8F0] bg-white p-6 shadow-[0_2px_12px_rgba(15,35,75,0.03)] sm:p-7">
                    <div class="flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#EFF4FF] text-[#004AC6]">
                            <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5M9 9h.01M15 9h.01M9 13h.01M15 13h.01" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-semibold text-[#0B1C30]">Identitas Sekolah</h2>
                            <p class="mt-1 text-sm text-[#434655]">Nama sekolah dan jam mulai operasional.</p>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="school_name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-[#434655]">Nama Sekolah</label>
                            <input id="school_name"
                                   type="text"
                                   name="school_name"
                                   value="{{ old('school_name', $setting->school_name) }}"
                                   required
                                   class="h-11 w-full rounded-lg border border-[#DCE4F0] bg-[#F8FAFF] px-3.5 text-sm text-[#0B1C30] focus:border-[#004AC6] focus:outline-none focus:ring-3 focus:ring-[#DBEAFE]">
                            <x-input-error :messages="$errors->get('school_name')" class="mt-1.5" />
                        </div>

                        <div>
                            <label for="school_start_time" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-[#434655]">Jam Mulai Sekolah</label>
                            <input id="school_start_time"
                                   type="time"
                                   name="school_start_time"
                                   value="{{ old('school_start_time', substr($setting->school_start_time ?? '07:00', 0, 5)) }}"
                                   required
                                   class="h-11 w-full rounded-lg border border-[#DCE4F0] bg-[#F8FAFF] px-3.5 text-sm text-[#0B1C30] focus:border-[#004AC6] focus:outline-none focus:ring-3 focus:ring-[#DBEAFE]">
                            <x-input-error :messages="$errors->get('school_start_time')" class="mt-1.5" />
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border border-[#E2E8F0] bg-white shadow-[0_2px_12px_rgba(15,35,75,0.03)]">
                    <div class="p-6 sm:p-7">
                        <div class="flex items-start gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#EFF4FF] text-[#004AC6]">
                                <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-semibold text-[#0B1C30]">Kebijakan Presensi</h2>
                                <p class="mt-1 text-sm text-[#434655]">Atur masa berlaku kode dan batas keterlambatan siswa.</p>
                            </div>
                        </div>

                        <div class="mt-6">
                            <h3 class="text-sm font-semibold text-[#0B1C30]">Durasi Kode Presensi</h3>
                            <p class="mt-1 text-sm text-[#434655]">Kode 4 digit aktif selama durasi yang dipilih setelah sesi dibuka atau kode dibuat ulang.</p>

                            @php
                                $selectedDuration = (int) old('passcode_expiration_seconds', $setting->passcode_expiration_seconds);
                                $selectedDuration = in_array($selectedDuration, [180, 300, 600, 900], true) ? $selectedDuration : 300;
                            @endphp

                            <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                @foreach ([180 => '3 Menit', 300 => '5 Menit', 600 => '10 Menit', 900 => '15 Menit'] as $seconds => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio"
                                               name="passcode_expiration_seconds"
                                               value="{{ $seconds }}"
                                               class="peer sr-only"
                                               @checked($selectedDuration === $seconds)>
                                        <span class="flex h-11 items-center justify-center rounded-lg border border-[#DCE4F0] bg-white text-sm font-semibold text-[#434655] transition peer-checked:border-[#004AC6] peer-checked:bg-[#004AC6] peer-checked:text-white peer-focus-visible:ring-3 peer-focus-visible:ring-[#DBEAFE]">
                                            {{ $label }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('passcode_expiration_seconds')" class="mt-2" />
                        </div>

                        <hr class="my-6 border-[#EFF4FF]">

                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="text-sm font-semibold text-[#0B1C30]">Toleransi Keterlambatan</h3>
                                <p class="mt-1 max-w-xl text-sm leading-6 text-[#434655]">
                                    Siswa yang check-in lebih dari {{ $setting->late_cutoff_minutes }} menit setelah sesi dibuka ditandai
                                    <span class="font-semibold text-[#B45309]">Terlambat</span>, tetapi tetap dihitung hadir.
                                </p>
                            </div>

                            <label class="relative mt-1 inline-flex shrink-0 cursor-pointer items-center">
                                <input type="hidden" name="late_tolerance_enabled" value="0">
                                <input type="checkbox"
                                       name="late_tolerance_enabled"
                                       value="1"
                                       class="peer sr-only"
                                       @checked(old('late_tolerance_enabled', $setting->late_tolerance_enabled))>
                                <span class="h-6 w-11 rounded-full bg-[#CBD5E1] transition peer-checked:bg-[#004AC6] peer-focus-visible:ring-3 peer-focus-visible:ring-[#DBEAFE]"></span>
                                <span class="pointer-events-none absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition peer-checked:translate-x-5"></span>
                            </label>
                        </div>
                        <x-input-error :messages="$errors->get('late_tolerance_enabled')" class="mt-2" />

                        <hr class="my-6 border-[#EFF4FF]">

                        <label class="flex cursor-pointer items-start gap-3 rounded-lg bg-[#F5F8FF] p-4 sm:p-5">
                            <input type="hidden" name="daily_recap_enabled" value="0">
                            <input type="checkbox"
                                   name="daily_recap_enabled"
                                   value="1"
                                   class="mt-0.5 h-4 w-4 shrink-0 rounded border-[#B8C4D8] text-[#004AC6] focus:ring-[#004AC6]"
                                   @checked(old('daily_recap_enabled', $setting->daily_recap_enabled))>
                            <span>
                                <span class="block text-sm font-semibold text-[#0B1C30]">Rekap Harian Email</span>
                                <span class="mt-1 block text-sm leading-6 text-[#434655]">
                                    Kirim ringkasan kehadiran dan lampiran spreadsheet ke email wali kelas setiap hari pukul
                                    <span class="font-semibold text-[#0B1C30]">16:30 WIB</span>.
                                </span>
                            </span>
                        </label>
                        <x-input-error :messages="$errors->get('daily_recap_enabled')" class="mt-2" />
                    </div>
                </section>
            </div>

            <div class="sticky bottom-4 z-10 mt-6 flex flex-col-reverse gap-3 rounded-xl border border-[#E2E8F0] bg-white/95 p-4 shadow-[0_8px_24px_rgba(15,35,75,0.08)] backdrop-blur sm:flex-row sm:items-center sm:justify-end sm:gap-4">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex h-10 items-center justify-center rounded-lg bg-[#EFF4FF] px-6 text-sm font-medium text-[#0B1C30] transition hover:bg-[#E4EDFB]">
                    Batal
                </a>

                <button type="submit"
                        class="inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#004AC6] px-6 text-sm font-medium text-white transition hover:bg-[#003EA8]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                    <span>Simpan Pengaturan</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
