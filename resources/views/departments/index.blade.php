<x-layouts.app title="Department Management">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div><h1 class="text-2xl font-bold">Department Management</h1><p class="text-sm text-slate-500">Kelola departemen dan alokasi kelas.</p></div>
            <a href="{{ route('data-master.index') }}" class="inline-flex w-full items-center justify-center rounded-xl bg-[#004ac6] px-4 py-2 text-sm font-semibold text-white sm:w-auto">Data Siswa</a>
        </div>
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($departments as $department)
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="text-xs font-bold uppercase tracking-wider text-blue-600">{{ $department->code }}</p><h2 class="mt-1 text-lg font-bold">{{ $department->name }}</h2></div><span class="shrink-0 rounded-lg bg-slate-100 px-2 py-1 text-xs">{{ $department->total_classes }} kelas</span></div>
                    <p class="mt-2 text-sm text-slate-500">Kepala: {{ $department->head?->name ?? 'Belum ditentukan' }} · {{ $department->total_students }} siswa</p>
                    <div class="mt-4 space-y-2">
                        @foreach ($department->schoolClasses as $class)
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2 text-sm"><span class="min-w-0 truncate"><b>{{ $class->class_code }}</b><span class="ml-2 text-slate-500">{{ $class->students_count }} siswa</span></span><span class="shrink-0 text-xs text-slate-500">{{ $class->homeroomTeacher?->name ?? '—' }}</span></div>
                        @endforeach
                    </div>
                </section>
            @empty
                <p class="text-sm text-slate-500">Belum ada departemen.</p>
            @endforelse
        </div>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-bold">Tambah Kelas</h2><form method="POST" action="{{ route('departments.classes.store') }}" class="mt-4 grid gap-3 md:grid-cols-5">@csrf<input name="class_code" required placeholder="X RPL 1" class="rounded-xl border-slate-300"><select name="department_id" required class="rounded-xl border-slate-300"><option value="">Departemen</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->code }}</option>@endforeach</select><select name="grade_level" required class="rounded-xl border-slate-300"><option value="">Tingkat</option><option value="10">X</option><option value="11">XI</option><option value="12">XII</option></select><select name="homeroom_teacher_id" class="rounded-xl border-slate-300"><option value="">Wali kelas</option>@foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach</select><button class="rounded-xl bg-[#004ac6] px-4 py-2 font-semibold text-white">Simpan</button></form></section>
    </div>
</x-layouts.app>
