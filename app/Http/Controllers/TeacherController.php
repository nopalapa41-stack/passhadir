<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    /** "Data Master" -> Teachers / Admin TU tabs share the same users table. */
    public function index(Request $request)
    {
        $role = $request->string('role', 'teacher');

        $users = User::query()
            ->where('role', $role)
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('data-master.staff', [
            'users' => $users,
            'activeTab' => $role,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'string', 'unique:users,employee_id'],
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'nullable',
                'string',
                'max:255',
                'unique:users,username',
                'required_if:role,teacher',
                'regex:/^[A-Za-z0-9._-]+$/',
            ],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'teacher'])],
            'department' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $validated['password'] = Hash::make($validated['password']);
        User::create($validated);

        return back()->with('success', 'Akun baru berhasil dibuat.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->id === auth()->id(), 403, 'Tidak dapat menghapus akun Anda sendiri.');
        $user->delete();

        return back()->with('success', 'Akun berhasil dihapus.');
    }
}
