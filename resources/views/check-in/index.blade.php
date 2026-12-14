<x-layouts.kiosk title="Pass Absen">
    <section class="w-full max-w-4xl space-y-6"
             x-data="kioskCheckIn('{{ route('check-in.students') }}', {{ \Illuminate\Support\Js::from($initialStudent) }})"
             x-cloak>
        <div class="text-center">
            <div class="inline-flex items-center gap-2 rounded-full border border-[#bbf7d0] bg-[#e3fcef] px-3.5 py-1 text-[11px] font-semibold text-[#065f46]">
                <span class="h-1.5 w-1.5 rounded-full {{ $activeSessionCount > 0 ? 'bg-[#10b981]' : 'bg-[#94a3b8]' }}"></span>
                {{ $activeSessionCount > 0 ? $activeSessionCount.' sesi kelas aktif' : 'Belum ada sesi aktif' }}
            </div>

            <h1 class="mt-4 text-xl font-extrabold tracking-tight text-[#0b1c30] sm:text-2xl">
                Pass Absen
            </h1>
            <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-[#737686]">
                Tidak perlu login. Cari nama Anda, pilih kelas, lalu masukkan kode 4 digit dari guru untuk mencatat kehadiran.
            </p>
        </div>

        @if (session('success'))
            <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
        @endif

        @if ($errors->has('student_id') || $errors->has('passcode'))
            <div class="flex items-start gap-3 rounded-xl border border-[#F5D0D0] bg-[#FDE8E8] px-5 py-4 text-sm text-[#BA1A1A]">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div>
                    <p class="font-semibold">Absensi belum berhasil</p>
                    <p class="mt-0.5">{{ $errors->first('student_id') ?: $errors->first('passcode') }}</p>
                </div>
            </div>
        @endif

        <div class="grid gap-5 lg:grid-cols-[1.1fr_0.9fr]">
            <div class="rounded-2xl border border-[#e6ecf5] bg-white p-6 shadow-[0_12px_36px_rgba(15,35,75,0.06)] sm:p-7">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#EFF4FF] text-xs font-bold text-[#004ac6]">1</span>
                    <div>
                        <h2 class="text-sm font-bold text-[#0b1c30]">Cari dan pilih nama Anda</h2>
                        <p class="text-xs text-[#737686]">Gunakan nama lengkap atau NIS.</p>
                    </div>
                </div>

                <div class="relative mt-5">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#737686]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text"
                           x-model="query"
                           @input.debounce.300ms="selected = null; search()"
                           autocomplete="off"
                           placeholder="Contoh: Abiyan, 0082341001"
                           class="h-12 w-full rounded-xl border border-[#DCE4F0] bg-[#F8FAFF] py-2 pl-10 pr-4 text-sm text-[#0b1c30] placeholder-[#94a3b8] focus:border-[#004ac6] focus:outline-none focus:ring-3 focus:ring-[#DBEAFE]">
                    <span x-show="loading" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-[11px] font-medium text-[#737686]">Mencari...</span>
                </div>

                <p x-show="query.trim().length > 0 && query.trim().length < 2" class="mt-2 text-xs text-[#737686]">
                    Ketik minimal 2 karakter.
                </p>

                <div x-show="results.length > 0"
                     class="mt-2 max-h-64 overflow-y-auto rounded-xl border border-[#EFF4FF] bg-white shadow-lg">
                    <template x-for="student in results" :key="student.id">
                        <button type="button"
                                @click="select(student)"
                                class="flex w-full items-center justify-between gap-3 border-b border-[#F1F5F9] px-4 py-3 text-left transition last:border-b-0 hover:bg-[#F8FAFF]">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold text-[#0b1c30]" x-text="student.name"></span>
                                <span class="mt-0.5 block font-mono text-[11px] text-[#737686]" x-text="student.nis"></span>
                            </span>
                            <span class="shrink-0 rounded-md bg-[#EFF4FF] px-2 py-1 text-[11px] font-semibold text-[#004ac6]" x-text="student.class"></span>
                        </button>
                    </template>
                </div>

                <div x-show="query.trim().length >= 2 && !loading && results.length === 0" class="mt-3 rounded-xl bg-[#F8FAFF] px-4 py-3 text-xs text-[#737686]">
                    Nama tidak ditemukan. Periksa ejaan atau hubungi guru.
                </div>

                <div x-show="selected" class="mt-5 rounded-xl border border-[#bbf7d0] bg-[#F0FDF4] p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-[#065f46]">Siswa terpilih</p>
                            <p class="mt-1 truncate text-sm font-bold text-[#0b1c30]" x-text="selected?.name"></p>
                            <p class="mt-0.5 text-xs text-[#434655]">
                                <span x-text="selected?.nis"></span>
                                <span class="text-[#C3C6D7]"> &bull; </span>
                                <span x-text="selected?.class"></span>
                            </p>
                        </div>
                        <button type="button" @click="clear()" class="shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-[#065f46] hover:bg-[#DCFCE7]">
                            Ganti
                        </button>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-[#e6ecf5] bg-white p-6 shadow-[0_12px_36px_rgba(15,35,75,0.06)] sm:p-7">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#EFF4FF] text-xs font-bold text-[#004ac6]">2</span>
                    <div>
                        <h2 class="text-sm font-bold text-[#0b1c30]">Masukkan kode absen dari guru</h2>
                        <p class="text-xs text-[#737686]">Kode 4 digit yang tertera di papan tulis.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('check-in.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <input type="hidden" name="student_id" :value="selected?.id ?? ''">

                    <div>
                        <label for="passcode" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-[#434655]">Kode Absen</label>
                        <input id="passcode"
                               type="text"
                               name="passcode"
                               value="{{ old('passcode') }}"
                               required
                               maxlength="4"
                               inputmode="numeric"
                               pattern="[0-9]{4}"
                               autocomplete="one-time-code"
                               placeholder="0000"
                               class="h-14 w-full rounded-xl border-2 border-[#004ac6] bg-white text-center font-mono text-2xl font-bold tracking-[0.35em] text-[#0b1c30] placeholder-[#cbd5e1] uppercase focus:outline-none focus:ring-4 focus:ring-[#dce9ff]">
                    </div>

                    <button type="submit"
                            :disabled="!selected"
                            class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#004ac6] px-5 text-sm font-bold text-white transition hover:bg-[#003ea8] disabled:cursor-not-allowed disabled:bg-[#cbd5e1]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" />
                        </svg>
                        Kirim Absen
                    </button>

                    <p x-show="!selected" class="text-center text-xs text-[#737686]">
                        Pilih nama Anda terlebih dahulu.
                    </p>
                    <p x-show="selected" class="text-center text-xs text-[#737686]">
                        Kode berlaku sampai sesi ditutup oleh guru.
                    </p>
                </form>
            </div>
        </div>

        <p class="text-center text-[11px] leading-5 text-[#94a3b8]">
            Absensi hanya dapat dilakukan saat guru membuka sesi kelas. Kode dibagikan di dalam kelas untuk mencegah titip absen.
        </p>
    </section>

    <script>
        function kioskCheckIn(searchUrl, initialStudent = null) {
            return {
                searchUrl,
                query: initialStudent?.name ?? '',
                results: [],
                selected: initialStudent,
                loading: false,
                async search() {
                    const q = this.query.trim();
                    if (q.length < 2) {
                        this.results = [];
                        return;
                    }
                    this.loading = true;
                    try {
                        const response = await fetch(`${this.searchUrl}?q=${encodeURIComponent(q)}`, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        this.results = response.ok ? await response.json() : [];
                    } catch (error) {
                        this.results = [];
                    } finally {
                        this.loading = false;
                    }
                },
                select(student) {
                    this.selected = student;
                    this.query = student.name;
                    this.results = [];
                },
                clear() {
                    this.selected = null;
                    this.query = '';
                    this.results = [];
                },
            };
        }
    </script>
</x-layouts.kiosk>
