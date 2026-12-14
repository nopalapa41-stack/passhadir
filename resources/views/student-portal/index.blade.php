<x-layouts.app :title="'Portal Siswa'">
    @php
        $todayBadge = match ($todayAttendance?->status) {
            'hadir' => [
                'class' => 'border-[#A7F3D0] bg-[#DFFAEA] text-[#005236]',
                'dot' => 'bg-[#10B981]',
                'label' => 'Hadir Hari Ini'.($todayAttendance?->checked_in_at ? ' ('.$todayAttendance->checked_in_at->format('H:i').' WIB)' : ''),
            ],
            'sakit' => [
                'class' => 'border-[#FDE68A] bg-[#FEF0DB] text-[#784B00]',
                'dot' => 'bg-[#D97706]',
                'label' => 'Sakit Hari Ini',
            ],
            'izin' => [
                'class' => 'border-[#FDE68A] bg-[#FEF0DB] text-[#784B00]',
                'dot' => 'bg-[#D97706]',
                'label' => 'Izin Hari Ini',
            ],
            'alpa' => [
                'class' => 'border-[#F5D0D0] bg-[#FDE8E8] text-[#BA1A1A]',
                'dot' => 'bg-[#BA1A1A]',
                'label' => 'Alpa Hari Ini',
            ],
            default => [
                'class' => 'border-[#E2E8F0] bg-white text-[#434655]',
                'dot' => 'bg-[#94A3B8]',
                'label' => 'Belum Ada Catatan Hari Ini',
            ],
        };

        $subjectName = $student->schoolClass?->department?->name ?? 'Mata Pelajaran';
    @endphp

    <div class="space-y-6" x-data="{ leaveOpen: {{ $errors->hasAny(['leave_date', 'type', 'reason']) ? 'true' : 'false' }} }">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl font-extrabold tracking-tight text-[#0B1C30]">Halo, {{ $student->name }}</h1>
                <p class="mt-1 text-sm text-[#434655]">
                    NIS: <span class="font-medium">{{ $student->nis }}</span>
                    <span class="px-1 text-[#C3C6D7]">&bull;</span>
                    Kelas {{ $student->schoolClass?->class_code ?? '-' }}
                </p>
            </div>

            <div class="flex shrink-0 flex-col items-end gap-2">
                <span class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-semibold {{ $todayBadge['class'] }}">
                    <span class="h-2 w-2 rounded-full {{ $todayBadge['dot'] }}"></span>
                    {{ $todayBadge['label'] }}
                </span>

                <form method="GET" action="{{ route('student-portal.index') }}" class="flex items-center gap-2">
                    <label for="student_id" class="text-[11px] font-medium text-[#737686]">Pratinjau siswa</label>
                    <select id="student_id"
                            name="student_id"
                            onchange="this.form.submit()"
                            class="h-8 max-w-[250px] rounded-lg border border-[#DCE4F0] bg-white px-2 text-[11px] font-medium text-[#434655] focus:border-[#004AC6] focus:outline-none focus:ring-2 focus:ring-[#DBEAFE]">
                        @foreach ($students as $option)
                            <option value="{{ $option->id }}" @selected($option->is($student))>
                                {{ $option->name }} &mdash; {{ $option->schoolClass?->class_code ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <div class="rounded-2xl border border-[#E6ECF5] bg-white p-6 shadow-[0_12px_36px_rgba(15,35,75,0.04)]">
            <div class="flex flex-wrap items-start justify-between gap-5">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-[#0B1C30]">Token Presensi:</p>

                    @if ($activeSession)
                        <div class="mt-3 inline-flex max-w-full items-center gap-2 rounded-full border border-[#A7F3D0] bg-[#DFFAEA] px-4 py-2 text-xs font-semibold text-[#005236]">
                            <span class="h-2 w-2 shrink-0 rounded-full bg-[#10B981]"></span>
                            <span class="truncate">Sesi Aktif: {{ $subjectName }} ({{ $activeSession->teacher?->name ?? 'Guru' }})</span>
                        </div>
                    @else
                        <div class="mt-3 inline-flex items-center gap-2 rounded-full border border-[#E2E8F0] bg-[#F8FAFF] px-4 py-2 text-xs font-medium text-[#737686]">
                            <span class="h-2 w-2 rounded-full bg-[#94A3B8]"></span>
                            Belum ada sesi absensi aktif
                        </div>
                    @endif
                </div>

                <div class="flex w-full flex-col items-stretch gap-2 sm:w-auto sm:items-end">
                    <form method="POST" action="{{ route('student-portal.check-in') }}" class="flex items-center gap-2">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <label for="portal-passcode" class="sr-only">Kode token presensi</label>
                        <input id="portal-passcode"
                               type="text"
                               name="passcode"
                               value="{{ old('passcode') }}"
                               maxlength="4"
                               inputmode="numeric"
                               pattern="[0-9]{4}"
                               autocomplete="one-time-code"
                               placeholder="KODE TOKEN"
                               @disabled(! $activeSession)
                               class="h-10 w-36 rounded-lg border border-transparent bg-[#F1F4FB] text-center font-mono text-sm font-semibold tracking-[0.15em] text-[#0B1C30] placeholder:font-sans placeholder:text-xs placeholder:font-medium placeholder:tracking-normal placeholder:text-[#8A93A6] focus:border-[#004AC6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#DBEAFE] disabled:cursor-not-allowed disabled:text-[#94A3B8]">
                        <button type="submit"
                                @disabled(! $activeSession)
                                class="inline-flex h-10 items-center justify-center rounded-lg bg-[#004AC6] px-5 text-sm font-semibold text-white transition hover:bg-[#003EA8] disabled:cursor-not-allowed disabled:bg-[#CBD5E1]">
                            Kirim
                        </button>
                    </form>

                    @error('passcode')
                        <p class="max-w-xs text-right text-xs font-medium text-[#BA1A1A]">{{ $message }}</p>
                    @enderror

                    <button type="button"
                            @click="leaveOpen = true"
                            class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border border-[#DCE9FF] bg-[#EFF4FF] px-4 text-xs font-semibold text-[#004AC6] transition hover:bg-[#DCE9FF]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" d="M12 8v8M8 12h8" />
                        </svg>
                        Ajukan Izin / Sakit
                    </button>
                </div>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-[#EFF1F5] bg-white p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-[#434655]">Hadir</p>
                        <p class="mt-1.5 text-lg font-bold text-[#0B1C30]">{{ $stats['hadir'] }} Hari</p>
                    </div>
                    <svg class="h-6 w-6 text-[#16A34A]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.5 2.5 4.5-5" />
                    </svg>
                </div>
            </div>

            <div class="rounded-xl border border-[#EFF1F5] bg-white p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-[#434655]">Sakit / Izin</p>
                        <p class="mt-1.5 text-lg font-bold text-[#0B1C30]">{{ $stats['izin_sakit'] }} Hari</p>
                    </div>
                    <svg class="h-6 w-6 text-[#B45309]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3.5" y="5" width="17" height="15" rx="2" />
                        <path stroke-linecap="round" d="M8 3v4M16 3v4M3.5 10h17M9 14h2M13 14h2M9 17h2" />
                    </svg>
                </div>
            </div>

            <div class="rounded-xl border border-[#EFF1F5] bg-white p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-[#434655]">Alpa</p>
                        <p class="mt-1.5 text-lg font-bold text-[#0B1C30]">{{ $stats['alpa'] }} Hari</p>
                    </div>
                    <svg class="h-6 w-6 text-[#737686]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" d="M8 12h8" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-[#E6ECF5] bg-white p-6 shadow-[0_12px_36px_rgba(15,35,75,0.04)]">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-[#0B1C30]">Riwayat Log Presensi Siswa</h2>
                        <span class="rounded-full bg-[#EFF4FF] px-2.5 py-1 text-[11px] font-semibold text-[#434655]">5 Terakhir</span>
                    </div>
                    <p class="mt-1 text-xs text-[#737686]">Catatan kehadiran tervalidasi melalui sistem sinkronisasi kode token Pass Hadir.</p>
                </div>

                <form method="GET" action="{{ route('student-portal.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-[#8A93A6]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                            </svg>
                        </span>
                        <input type="search"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Cari mapel / guru..."
                               class="h-9 w-52 rounded-lg border border-transparent bg-[#F1F4FB] py-2 pl-9 pr-3 text-xs text-[#0B1C30] placeholder-[#8A93A6] focus:border-[#004AC6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#DBEAFE]">
                    </div>

                    <select name="status"
                            aria-label="Filter status kehadiran"
                            onchange="this.form.submit()"
                            class="h-9 rounded-lg border border-transparent bg-[#F1F4FB] px-2 text-xs font-medium text-[#434655] focus:border-[#004AC6] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#DBEAFE]">
                        <option value="" @selected(! $status)>Semua status</option>
                        <option value="hadir" @selected($status === 'hadir')>Hadir</option>
                        <option value="izin_sakit" @selected($status === 'izin_sakit')>Sakit / Izin</option>
                        <option value="alpa" @selected($status === 'alpa')>Alpa</option>
                    </select>

                    <button type="submit"
                            aria-label="Terapkan filter"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-[#F1F4FB] text-[#434655] transition hover:bg-[#E4EDFB]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10M10 18h4" />
                        </svg>
                    </button>
                </form>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[760px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#EFF4FF] text-[11px] font-semibold uppercase tracking-wide text-[#434655]">
                            <th class="rounded-l-lg px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Mata Pelajaran</th>
                            <th class="px-4 py-3">Guru</th>
                            <th class="px-4 py-3">Jam</th>
                            <th class="rounded-r-lg px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFF4FF]">
                        @forelse ($history as $record)
                            @php
                                $openedAt = $record->classSession?->opened_at;
                                $recordSubject = $record->classSession?->schoolClass?->department?->name ?? $subjectName;
                            @endphp
                            <tr class="text-sm text-[#434655]">
                                <td class="px-4 py-4 font-medium text-[#0B1C30]">
                                    {{ $openedAt?->isToday() ? 'Hari Ini, ' : '' }}{{ $openedAt?->translatedFormat('d M Y') ?? '-' }}
                                </td>
                                <td class="px-4 py-4 font-medium text-[#004AC6]">{{ $recordSubject }}</td>
                                <td class="px-4 py-4">{{ $record->classSession?->teacher?->name ?? '-' }}</td>
                                <td class="px-4 py-4">
                                    {{ $record->checked_in_at ? $record->checked_in_at->format('H:i').' WIB' : '&mdash;' }}
                                </td>
                                <td class="px-4 py-4">
                                    @if ($record->status === 'hadir' && $record->is_late)
                                        <span class="inline-flex items-center rounded-full bg-[#FEF0DB] px-3 py-1 text-[11px] font-semibold text-[#784B00]">Terlambat</span>
                                    @elseif ($record->status === 'hadir')
                                        <span class="inline-flex items-center rounded-full bg-[#DFFAEA] px-3 py-1 text-[11px] font-semibold text-[#005236]">Hadir</span>
                                    @elseif (in_array($record->status, ['sakit', 'izin'], true))
                                        <span class="inline-flex items-center rounded-full bg-[#FEF0DB] px-3 py-1 text-[11px] font-semibold text-[#784B00]">Sakit / Izin</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-[#FDE8E8] px-3 py-1 text-[11px] font-semibold text-[#BA1A1A]">Alpa</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-sm text-[#737686]">
                                    Belum ada riwayat presensi yang sesuai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs text-[#737686]">
                <p>
                    Menampilkan {{ $history->count() }} data dari total {{ $history->total() }} riwayat kegiatan presensi
                </p>
                <x-pagination :paginator="$history" labels="long" />
            </div>
        </div>

        <div x-show="leaveOpen"
             style="display: none;"
             class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4 sm:items-center">
            <div class="absolute inset-0 bg-[#0B1C30]/40 backdrop-blur-[2px]" @click="leaveOpen = false"></div>

            <div class="relative w-full max-w-md rounded-2xl border border-[#E6ECF5] bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-[#0B1C30]">Ajukan Izin / Sakit</h2>
                        <p class="mt-1 text-xs text-[#737686]">Pengajuan untuk {{ $student->name }} akan diteruskan ke admin.</p>
                    </div>
                    <button type="button" @click="leaveOpen = false" class="rounded-lg p-1 text-[#737686] transition hover:bg-[#EFF4FF]" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('student-portal.leave') }}" class="mt-5 space-y-4">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $student->id }}">

                    <div>
                        <label for="leave_date" class="mb-1.5 block text-xs font-semibold text-[#434655]">Tanggal</label>
                        <input id="leave_date"
                               type="date"
                               name="leave_date"
                               value="{{ old('leave_date', today()->toDateString()) }}"
                               required
                               class="h-10 w-full rounded-lg border border-[#DCE4F0] bg-[#F8FAFF] px-3 text-sm text-[#0B1C30] focus:border-[#004AC6] focus:outline-none focus:ring-2 focus:ring-[#DBEAFE]">
                        @error('leave_date')
                            <p class="mt-1 text-xs text-[#BA1A1A]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="leave_type" class="mb-1.5 block text-xs font-semibold text-[#434655]">Jenis</label>
                        <select id="leave_type"
                                name="type"
                                class="h-10 w-full rounded-lg border border-[#DCE4F0] bg-[#F8FAFF] px-3 text-sm text-[#0B1C30] focus:border-[#004AC6] focus:outline-none focus:ring-2 focus:ring-[#DBEAFE]">
                            <option value="sakit" @selected(old('type', 'sakit') === 'sakit')>Sakit</option>
                            <option value="izin" @selected(old('type') === 'izin')>Izin</option>
                        </select>
                        @error('type')
                            <p class="mt-1 text-xs text-[#BA1A1A]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reason" class="mb-1.5 block text-xs font-semibold text-[#434655]">Keterangan</label>
                        <textarea id="reason"
                                  name="reason"
                                  rows="3"
                                  maxlength="1000"
                                  placeholder="Contoh: demam, keperluan keluarga"
                                  class="w-full rounded-lg border border-[#DCE4F0] bg-[#F8FAFF] px-3 py-2 text-sm text-[#0B1C30] placeholder-[#8A93A6] focus:border-[#004AC6] focus:outline-none focus:ring-2 focus:ring-[#DBEAFE]">{{ old('reason') }}</textarea>
                        @error('reason')
                            <p class="mt-1 text-xs text-[#BA1A1A]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="leaveOpen = false" class="inline-flex h-10 items-center justify-center rounded-lg bg-[#EFF4FF] px-4 text-sm font-semibold text-[#434655] transition hover:bg-[#DCE9FF]">
                            Batal
                        </button>
                        <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-[#004AC6] px-4 text-sm font-semibold text-white transition hover:bg-[#003EA8]">
                            Kirim Pengajuan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
