<x-layouts.app title="Log Passcode">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Log Audit Passcode</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-xl">
                Catatan kronologis passcode presensi yang dibuat, durasi berlaku, dan status penebusan di semua jurusan.
            </p>
        </div>
        <button class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm hover:bg-slate-900 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            <span>Export Laporan</span>
        </button>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5">
            <div class="flex items-center gap-3 mb-3">
                <div class="h-10 w-10 rounded-xl bg-emerald-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Valid Redemptions</p>
            </div>
            <p class="text-2xl sm:text-3xl font-bold text-slate-800">{{ number_format($summary['valid_redemptions']) }}</p>
            <p class="text-xs text-slate-400 mt-1">minggu ini</p>
        </div>

        <div class="bg-white rounded-2xl border border-red-100 shadow-sm p-4 sm:p-5">
            <div class="flex items-center gap-3 mb-3">
                <div class="h-10 w-10 rounded-xl bg-red-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Percobaan Ditolak</p>
            </div>
            <p class="text-2xl sm:text-3xl font-bold text-red-500">{{ $summary['flagged_attempts'] }}</p>
            <p class="text-xs text-slate-400 mt-1">minggu ini</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5">
            <div class="flex items-center gap-3 mb-3">
                <div class="h-10 w-10 rounded-xl bg-blue-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Rata-rata Waktu Absen</p>
            </div>
            <p class="text-2xl sm:text-3xl font-bold text-slate-800">{{ $avgRedemptionMinutes }}</p>
            <p class="text-xs text-slate-400 mt-1">menit</p>
        </div>
    </div>

    {{-- Search/Filter --}}
    <form method="GET" class="flex flex-col sm:flex-row gap-2.5 sm:gap-3 mb-5">
        <div class="relative flex-1">
            <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kelas atau nama guru..."
                   class="w-full pl-10 pr-4 py-2 sm:py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="status" class="w-full sm:w-auto rounded-xl border border-slate-200 bg-white px-3.5 py-2 sm:py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">Semua Status</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
            <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Ditutup</option>
            <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Kadaluarsa</option>
        </select>
        <button type="submit" class="w-full sm:w-auto px-4 py-2 sm:py-2.5 rounded-xl bg-blue-600 text-white text-xs sm:text-sm font-semibold hover:bg-blue-700 transition-colors cursor-pointer">Filter</button>
    </form>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-sm">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 whitespace-nowrap">
                    <th class="px-4 sm:px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Waktu Dibuat</th>
                    <th class="px-4 sm:px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Kelas</th>
                    <th class="px-4 sm:px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Guru</th>
                    <th class="px-4 sm:px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Passcode</th>
                    <th class="px-4 sm:px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Durasi Aktif</th>
                    <th class="px-4 sm:px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($sessions as $session)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                            <p class="text-slate-700 font-medium">{{ $session->opened_at->format('d M Y') }}</p>
                            <p class="text-xs text-slate-400">{{ $session->opened_at->format('H:i') }} WIB</p>
                        </td>
                        <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700">
                                {{ $session->schoolClass->class_code }}
                            </span>
                        </td>
                        <td class="px-4 sm:px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $session->teacher->name }}</td>
                        <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                            <div class="flex gap-1">
                                @foreach(str_split($session->passcode) as $digit)
                                    <span class="inline-flex items-center justify-center h-7 w-7 rounded-lg bg-slate-100 text-slate-800 text-sm font-mono font-bold border border-slate-200">
                                        {{ $digit }}
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                            <p class="text-slate-600">Berlaku harian</p>
                            <p class="text-xs text-slate-400">
                                @if ($session->status === 'active')
                                    ⏱ s.d. {{ $session->passcode_expires_at->format('H:i') }}
                                @elseif ($session->closed_at)
                                    Ditutup ({{ $session->closed_at->format('H:i') }})
                                @else
                                    Berakhir {{ $session->passcode_expires_at->format('H:i') }}
                                @endif
                            </p>
                        </td>
                        <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                            @if($session->status === 'active')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    Aktif
                                </span>
                            @elseif($session->status === 'expired')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-500">
                                    Kadaluarsa
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-red-50 text-red-600">
                                    Ditutup
                                </span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 sm:px-5 py-3.5 border-t border-slate-100 text-xs text-slate-500">
            <span>Menampilkan {{ $sessions->firstItem() }}–{{ $sessions->lastItem() }} dari {{ $sessions->total() }} entri</span>
            {{ $sessions->links() }}
        </div>
    </div>
</x-layouts.app>
