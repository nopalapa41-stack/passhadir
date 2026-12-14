@props(['session' => null, 'students', 'hadirCount' => 0, 'search' => null, 'classId' => null, 'searchAction' => null])

<section class="rounded-xl border border-[#EFF4FF] bg-white p-6 shadow-[0_2px_12px_rgba(15,35,75,0.03)] sm:p-8"
         x-data="{ editModal: false, editAction: '', editName: '', editStatus: 'hadir', editNote: '' }">
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-normal leading-7 tracking-[-0.2px] text-[#0B1C30]">Data Kehadiran</h2>
            <p class="mt-0.5 text-xs text-[#434655]">Presensi terkini sesi pelajaran ini</p>
        </div>

        <div class="flex w-full items-center gap-2 sm:w-auto">
            <form method="GET" action="{{ $searchAction ?? route('dashboard') }}" class="relative flex-1 sm:flex-initial">
                @if ($classId)
                    <input type="hidden" name="class_id" value="{{ $classId }}">
                @endif
                <button type="submit"
                        title="Cari siswa"
                        class="absolute inset-y-0 left-0 flex w-9 cursor-pointer items-center justify-center text-[#737686] transition hover:text-[#004AC6]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </button>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari siswa / NIS..."
                       class="h-8 w-full rounded-lg border-0 bg-[#EFF4FF] py-1.5 pl-9 pr-8 text-xs text-[#0B1C30] placeholder-[#737686] focus:outline-none focus:ring-2 focus:ring-[#004AC6]/30 sm:w-64">
                @if ($search)
                    <a href="{{ $searchAction ?? route('dashboard', ['class_id' => $classId]) }}"
                       title="Hapus pencarian"
                       class="absolute inset-y-0 right-0 flex w-8 items-center justify-center text-[#737686] transition hover:text-[#BA1A1A]">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </a>
                @endif
            </form>

            @if ($session)
                <a href="{{ route('class-sessions.export', $session) }}"
                   title="Export Data Kehadiran"
                   class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#EFF4FF] text-[#434655] transition hover:text-[#004AC6]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                </a>
            @else
                <span title="Belum ada sesi aktif"
                      class="flex h-8 w-8 shrink-0 cursor-not-allowed items-center justify-center rounded-lg bg-[#EFF4FF] text-[#AAB2C0]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                </span>
            @endif
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg border border-[#EFF4FF]">
        <table class="w-full min-w-[760px] table-fixed text-left">
            <thead class="bg-[#F5F8FF] text-xs font-bold uppercase tracking-[0.6px] text-[#434655]">
                <tr>
                    <th class="h-11 w-[72px] px-4 font-bold">No</th>
                    <th class="h-11 px-4 font-bold">Nama Siswa</th>
                    <th class="h-11 w-[158px] px-4 font-bold">Nis</th>
                    <th class="h-11 w-[160px] px-4 font-bold">Jam Presensi</th>
                    <th class="h-11 w-[259px] px-4 text-right font-bold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#EFF4FF]">
                @forelse ($students as $index => $student)
                    @php
                        $att = $session ? $student->attendances->firstWhere('class_session_id', $session->id) : null;
                        $status = $att?->status ?? ($session ? 'alpa' : 'belum');
                        $rowNumber = ($students->firstItem() ?? 1) + $index;
                    @endphp
                    <tr class="student-row h-[57px] transition hover:bg-[#F8F9FF]">
                        <td class="px-4 font-mono text-xs text-[#434655]">
                            {{ sprintf('%02d', $rowNumber) }}
                        </td>
                        <td class="truncate px-4 text-xs font-medium text-[#0B1C30]">
                            {{ $student->name }}
                        </td>
                        <td class="px-4 font-mono text-xs text-[#434655]">
                            {{ $student->nis }}
                        </td>
                        <td class="px-4 font-mono text-xs text-[#434655]">
                            {{ $att?->checked_in_at?->format('H:i:s') ?? '—' }}
                        </td>
                        <td class="px-4 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                @if ($att?->is_late)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FEF0DB] px-2.5 py-1 text-xs font-semibold text-[#784B00]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#D97706]"></span>
                                        Terlambat
                                    </span>
                                @elseif ($status === 'hadir')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#DFFAEA] px-2.5 py-1 text-xs font-semibold text-[#005236]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#10B981]"></span>
                                        Hadir
                                    </span>
                                @elseif (in_array($status, ['izin', 'sakit'], true))
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FEF0DB] px-2.5 py-1 text-xs font-semibold text-[#784B00]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#D97706]"></span>
                                        {{ ucfirst($status) }}
                                    </span>
                                @elseif ($status === 'belum')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F1F5F9] px-2.5 py-1 text-xs font-semibold text-[#434655]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#94A3B8]"></span>
                                        Menunggu
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FDE8E8] px-2.5 py-1 text-xs font-semibold text-[#BA1A1A]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#DC2626]"></span>
                                        Alpa
                                    </span>
                                @endif

                                @if ($session && $att)
                                    <button type="button"
                                            data-action="{{ route('class-sessions.attendance.update', [$session, $att]) }}"
                                            data-name="{{ $student->name }}"
                                            data-status="{{ $att->is_late ? 'terlambat' : $att->status }}"
                                            data-note="{{ $att->note }}"
                                            @click="editAction = $el.dataset.action; editName = $el.dataset.name; editStatus = $el.dataset.status; editNote = $el.dataset.note; editModal = true"
                                            title="Koreksi status kehadiran"
                                            class="rounded-md p-1.5 text-[#737686] transition hover:bg-[#EFF4FF] hover:text-[#004AC6]">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                        </svg>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-xs text-[#737686]">
                            {{ $search ? 'Tidak ada siswa yang cocok dengan pencarian.' : 'Belum ada data siswa untuk kelas ini.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-11 flex flex-col gap-4 text-xs text-[#434655] sm:flex-row sm:items-center sm:justify-between">
        <div>
            Menampilkan {{ $students->count() }} dari {{ $hadirCount }} siswa hadir
        </div>

        <x-pagination :paginator="$students" labels="short" />
    </div>

    @if ($session)
        <div x-show="editModal"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B1C30]/40 p-4 backdrop-blur-[2px]"
             style="display: none;">
            <div @click.outside="editModal = false" class="w-full max-w-md space-y-4 rounded-xl border border-[#EFF4FF] bg-white p-6 shadow-2xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-[#0B1C30]">Koreksi Status Kehadiran</h3>
                        <p class="mt-0.5 text-xs text-[#737686]" x-text="editName"></p>
                    </div>
                    <button type="button" @click="editModal = false" class="cursor-pointer text-[#737686] hover:text-[#0B1C30]" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form :action="editAction" method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="attendance-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-[#434655]">Status</label>
                        <select id="attendance-status"
                                name="status"
                                x-model="editStatus"
                                required
                                class="h-11 w-full rounded-lg border border-[#DCE4F0] bg-[#F8FAFF] px-3.5 text-sm text-[#0B1C30] focus:border-[#004AC6] focus:outline-none focus:ring-3 focus:ring-[#DBEAFE]">
                            <option value="hadir">Hadir</option>
                            <option value="terlambat">Terlambat</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="alpa">Alpa</option>
                        </select>
                    </div>

                    <div>
                        <label for="attendance-note" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-[#434655]">Catatan (opsional)</label>
                        <input id="attendance-note"
                               type="text"
                               name="note"
                               x-model="editNote"
                               maxlength="255"
                               placeholder="Contoh: surat izin dari orang tua"
                               class="h-11 w-full rounded-lg border border-[#DCE4F0] bg-[#F8FAFF] px-3.5 text-sm text-[#0B1C30] placeholder-[#94A3B8] focus:border-[#004AC6] focus:outline-none focus:ring-3 focus:ring-[#DBEAFE]">
                    </div>

                    <div class="flex justify-end gap-3 pt-1">
                        <button type="button" @click="editModal = false" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#EFF4FF] px-4 text-sm font-medium text-[#0B1C30] transition hover:bg-[#E4EDFB]">
                            Batal
                        </button>
                        <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#004AC6] px-4 text-sm font-semibold text-white transition hover:bg-[#003EA8]">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</section>
