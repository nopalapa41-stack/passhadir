<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSchoolClassRequest;
use App\Models\Department;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $departments = Department::withLedgerCounts()
            ->with([
                'head',
                'schoolClasses' => fn ($query) => $query->with('homeroomTeacher')->withCount('students')->orderBy('class_code'),
            ])
            ->orderBy('name')
            ->get();

        return view('departments.index', [
            'departments' => $departments,
            'teachers' => User::teachers()->active()->orderBy('name')->get(),
            'selectedDepartment' => $request->integer('department'),
        ]);
    }

    public function storeClass(StoreSchoolClassRequest $request): RedirectResponse
    {
        SchoolClass::create($request->validated());

        return back()->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function destroyClass(SchoolClass $schoolClass): RedirectResponse
    {
        if ($schoolClass->students()->exists() || $schoolClass->classSessions()->exists()) {
            return back()->with('error', 'Kelas tidak dapat dihapus karena sudah memiliki siswa atau riwayat sesi.');
        }

        $schoolClass->delete();

        return back()->with('success', 'Kelas berhasil dihapus.');
    }
}
