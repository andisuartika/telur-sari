<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\RoleRequest;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('settings.roles.index', [
            'roles' => Role::withCount('users')->orderByDesc('is_owner')->orderBy('name')->get(),
            'total' => count(Permissions::all()),
        ]);
    }

    public function create(): View
    {
        return view('settings.roles.form', ['role' => new Role(['permissions' => []]), 'modules' => Permissions::modules()]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        Role::create($this->payload($request));

        return redirect()->route('settings.roles.index')->with('success', 'Peran berhasil dibuat.');
    }

    public function edit(int $id): View|RedirectResponse
    {
        $role = Role::findOrFail($id);

        if ($role->isLocked()) {
            return $this->locked();
        }

        return view('settings.roles.form', ['role' => $role, 'modules' => Permissions::modules()]);
    }

    public function update(RoleRequest $request, int $id): RedirectResponse
    {
        $role = Role::findOrFail($id);

        if ($role->isLocked()) {
            return $this->locked();
        }

        $role->update($this->payload($request));

        return redirect()->route('settings.roles.index')->with('success', 'Peran berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $role = Role::withCount('users')->findOrFail($id);

        if ($role->isLocked()) {
            return $this->locked();
        }

        if ($role->users_count > 0) {
            return back()->with('error', "Peran \"{$role->name}\" masih dipakai {$role->users_count} pengguna. Pindahkan penggunanya ke peran lain dulu.");
        }

        $role->delete();

        return redirect()->route('settings.roles.index')->with('success', "Peran \"{$role->name}\" dihapus.");
    }

    /** @return array{name:string,description:?string,permissions:list<string>} */
    private function payload(RoleRequest $request): array
    {
        return [
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'permissions' => Permissions::normalize($request->input('permissions', [])),
        ];
    }

    private function locked(): RedirectResponse
    {
        return redirect()->route('settings.roles.index')->with('error', 'Peran Owner selalu punya akses penuh dan tidak bisa diubah atau dihapus.');
    }
}
