<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\RoleRequest;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $sort = in_array($request->query('sort'), ['name', 'users_count'], true) ? $request->query('sort') : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50, 100], true) ? (int) $request->query('per_page') : 10;

        $roles = Role::withCount('users')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy($sort, $dir)
            ->when($sort !== 'name', fn ($q) => $q->orderBy('name'))
            ->paginate($perPage)
            ->withQueryString();

        return view('settings.roles.index', [
            'roles' => $roles,
            'total' => count(Permissions::all()),
            'search' => $search,
            'sort' => $sort,
            'dir' => $dir,
            'perPage' => $perPage,
        ]);
    }

    /** Tambah peran dari dropdown di form pengguna. Peran baru belum punya izin; atur di halaman Peran & Izin. */
    public function quick(RoleRequest $request): JsonResponse
    {
        $role = Role::create(['name' => trim($request->input('name')), 'permissions' => []]);

        return response()->json(['value' => $role->id, 'label' => $role->name]);
    }

    private function form(Role $role): View
    {
        return view(request()->ajax() ? 'settings.roles._form' : 'settings.roles.form', [
            'role' => $role,
            'modules' => Permissions::modules(),
            'modal' => request()->ajax(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Role(['permissions' => []]));
    }

    public function store(RoleRequest $request): RedirectResponse|JsonResponse
    {
        Role::create($this->payload($request));

        return $this->done('Peran berhasil dibuat.');
    }

    public function edit(int $id): View|RedirectResponse|JsonResponse
    {
        $role = Role::findOrFail($id);

        return $role->isLocked() ? $this->locked() : $this->form($role);
    }

    public function update(RoleRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $role = Role::findOrFail($id);

        if ($role->isLocked()) {
            return $this->locked();
        }

        $role->update($this->payload($request));

        return $this->done('Peran berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $role = Role::withCount('users')->findOrFail($id);

        if ($error = $this->deleteError($role)) {
            return back()->with('error', $error);
        }

        $role->delete();

        return redirect()->route('settings.roles.index')->with('success', "Peran \"{$role->name}\" dihapus.");
    }

    /** Hapus banyak peran. Owner dan peran yang masih dipakai pengguna dilewati dan dilaporkan. */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = array_filter((array) $request->input('ids'), 'is_numeric');
        $deleted = 0;
        $skipped = [];

        foreach (Role::withCount('users')->whereKey($ids)->get() as $role) {
            if ($this->deleteError($role)) {
                $skipped[] = $role->name;
            } else {
                $role->delete();
                $deleted++;
            }
        }

        $redirect = redirect()->route('settings.roles.index');

        if ($skipped !== []) {
            $redirect->with('error', 'Tidak dihapus (peran Owner atau masih dipakai pengguna): '.implode(', ', $skipped).'.');
        }

        return $deleted > 0 ? $redirect->with('success', "{$deleted} peran dihapus.") : $redirect;
    }

    private function deleteError(Role $role): ?string
    {
        if ($role->isLocked()) {
            return 'Peran Owner selalu punya akses penuh dan tidak bisa diubah atau dihapus.';
        }

        return $role->users_count > 0
            ? "Peran \"{$role->name}\" masih dipakai {$role->users_count} pengguna. Pindahkan penggunanya ke peran lain dulu."
            : null;
    }

    private function done(string $message): RedirectResponse|JsonResponse
    {
        $url = route('settings.roles.index');
        session()->flash('success', $message);

        return request()->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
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

    private function locked(): RedirectResponse|JsonResponse
    {
        $message = 'Peran Owner selalu punya akses penuh dan tidak bisa diubah atau dihapus.';

        return request()->ajax() ? response()->json(['message' => $message], 403) : redirect()->route('settings.roles.index')->with('error', $message);
    }
}
