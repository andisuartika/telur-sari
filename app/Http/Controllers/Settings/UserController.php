<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('settings.users.index', ['users' => User::with('role')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('settings.users.form', ['user' => new User(['is_active' => true]), 'roles' => Role::orderBy('name')->get()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::create($request->safe()->only(['name', 'email', 'role_id', 'is_active', 'password']));

        return redirect()->route('settings.users.index')->with('success', 'Pengguna berhasil dibuat.');
    }

    public function edit(int $id): View
    {
        return view('settings.users.form', ['user' => User::findOrFail($id), 'roles' => Role::orderBy('name')->get()]);
    }

    public function update(UserRequest $request, int $id): RedirectResponse
    {
        $user = User::with('role')->findOrFail($id);
        $data = $request->safe()->only(['name', 'email', 'role_id', 'is_active']);

        if ($user->is($request->user()) && ! $data['is_active']) {
            return back()->withInput()->with('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }

        $stillOwner = (bool) Role::find($data['role_id'])?->is_owner && $data['is_active'];

        if ($user->isOwner() && $user->is_active && ! $stillOwner && ! $this->otherActiveOwnerExists($user)) {
            return back()->withInput()->with('error', 'Harus ada minimal satu pemilik aktif. Jadikan pengguna lain pemilik dulu.');
        }

        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
        }

        $user->update($data);

        return redirect()->route('settings.users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    private function otherActiveOwnerExists(User $user): bool
    {
        return User::whereKeyNot($user->id)->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('is_owner', true))->exists();
    }
}
