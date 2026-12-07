<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $sort = in_array($request->query('sort'), ['name', 'email', 'role', 'is_active'], true) ? $request->query('sort') : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50, 100], true) ? (int) $request->query('per_page') : 10;

        $users = User::with('role')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when($sort === 'role',
                fn ($q) => $q->orderBy(Role::select('name')->whereColumn('roles.id', 'users.role_id'), $dir),
                fn ($q) => $q->orderBy($sort, $dir))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return view('settings.users.index', compact('users', 'search', 'sort', 'dir', 'perPage'));
    }

    private function form(User $user): View
    {
        return view(request()->ajax() ? 'settings.users._form' : 'settings.users.form', [
            'user' => $user,
            'roles' => Role::orderBy('name')->get(),
            'modal' => request()->ajax(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new User(['is_active' => true]));
    }

    public function store(UserRequest $request): RedirectResponse|JsonResponse
    {
        User::create($request->safe()->only(['name', 'email', 'role_id', 'is_active', 'password']));

        return $this->done('Pengguna berhasil dibuat.');
    }

    public function edit(int $id): View
    {
        return $this->form(User::findOrFail($id));
    }

    public function update(UserRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $user = User::with('role')->findOrFail($id);
        $data = $request->safe()->only(['name', 'email', 'role_id', 'is_active']);

        if ($user->is($request->user()) && ! $data['is_active']) {
            return $this->fail('Anda tidak bisa menonaktifkan akun sendiri.');
        }

        $stillOwner = (bool) Role::find($data['role_id'])?->is_owner && $data['is_active'];

        if ($user->isOwner() && $user->is_active && ! $stillOwner && ! $this->otherActiveOwnerExists($user)) {
            return $this->fail('Harus ada minimal satu pemilik aktif. Jadikan pengguna lain pemilik dulu.');
        }

        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
        }

        $user->update($data);

        return $this->done('Pengguna berhasil diperbarui.');
    }

    /** Aktifkan atau nonaktifkan banyak akun sekaligus, dengan pengaman yang sama seperti ubah satu akun. */
    public function bulkStatus(Request $request): RedirectResponse
    {
        $active = $request->boolean('status');
        $ids = array_filter((array) $request->input('ids'), 'is_numeric');
        $changed = 0;
        $skipped = [];

        foreach (User::with('role')->whereKey($ids)->get() as $user) {
            if (! $active && $user->is($request->user())) {
                $skipped[] = "{$user->name} (akun Anda sendiri)";
            } elseif (! $active && $user->isOwner() && $user->is_active && ! $this->otherActiveOwnerExists($user)) {
                $skipped[] = "{$user->name} (pemilik aktif terakhir)";
            } else {
                $user->update(['is_active' => $active]);
                $changed++;
            }
        }

        $redirect = redirect()->route('settings.users.index');

        if ($skipped !== []) {
            $redirect->with('error', 'Tidak diubah: '.implode(', ', $skipped).'.');
        }

        return $changed > 0 ? $redirect->with('success', "{$changed} akun ".($active ? 'diaktifkan' : 'dinonaktifkan').'.') : $redirect;
    }

    private function done(string $message): RedirectResponse|JsonResponse
    {
        $url = route('settings.users.index');
        session()->flash('success', $message);

        return request()->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }

    private function fail(string $message): RedirectResponse|JsonResponse
    {
        return request()->expectsJson() ? response()->json(['message' => $message], 422) : back()->withInput()->with('error', $message);
    }

    private function otherActiveOwnerExists(User $user): bool
    {
        return User::whereKeyNot($user->id)->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('is_owner', true))->exists();
    }
}
