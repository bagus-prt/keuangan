<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50])],
        ]);

        $search = trim($filters['search'] ?? '');
        $roleId = $filters['role_id'] ?? null;
        $status = $filters['status'] ?? null;
        $perPage = (int) ($filters['per_page'] ?? 10);

        $users = User::query()
            ->select([
                'id', 'name', 'email', 'role_id',
                'is_active', 'created_at',
            ])
            ->with('role:id,name')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($roleId, fn ($q) => $q->where('role_id', $roleId))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'roles' => Role::query()
                ->select('id', 'name')
                ->orderBy('name')
                ->get(),
            'filters' => [
                'search' => $search,
                'role_id' => $roleId,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'password' => $data['password'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($request, $user, $data) {
            $target = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $newRole = Role::findOrFail($data['role_id']);

            if (
                $target->id === $request->user()->id &&
                $newRole->name !== 'Administrator Sistem'
            ) {
                throw ValidationException::withMessages([
                    'role_id' => 'Anda tidak dapat mengubah role akun sendiri.',
                ]);
            }

            $this->ensureAdminRemains(
                $target,
                $newRole->name !== 'Administrator Sistem'
            );

            $target->name = $data['name'];
            $target->email = $data['email'];
            $target->role_id = $data['role_id'];

            if (! empty($data['password'])) {
                $target->password = $data['password'];
            }

            $target->save();
        });

        return back()->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user) {
            $target = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            if ($target->id === $request->user()->id) {
                throw ValidationException::withMessages([
                    'account' => 'Anda tidak dapat menonaktifkan akun sendiri.',
                ]);
            }

            $this->ensureAdminRemains(
                $target,
                (bool) $target->is_active
            );

            $target->is_active = ! $target->is_active;
            $target->save();
        });

        return back()->with('success', 'Status pengguna berhasil diubah.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages([
                'account' => 'Anda tidak dapat menghapus akun sendiri.',
            ]);
        }

        try {
            DB::transaction(function () use ($user) {
                $target = User::query()
                    ->lockForUpdate()
                    ->findOrFail($user->id);

                $this->ensureAdminRemains($target, true);

                $target->delete();
            });
        } catch (QueryException $exception) {
            if (in_array(
                (string) $exception->getCode(),
                ['23000', '23503'],
                true
            )) {
                throw ValidationException::withMessages([
                    'account' => 'Pengguna memiliki data terkait dan tidak dapat dihapus. Nonaktifkan akun sebagai gantinya.',
                ]);
            }

            throw $exception;
        }

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    private function ensureAdminRemains(
        User $target,
        bool $removingAdminAccess
    ): void {
        if (! $removingAdminAccess || ! $target->is_active) {
            return;
        }

        $adminRole = Role::where('name', 'Administrator Sistem')->first();

        if (! $adminRole || $target->role_id !== $adminRole->id) {
            return;
        }

        // Kunci baris admin aktif agar pemeriksaan dan perubahan
        // tidak saling mendahului saat ada permintaan bersamaan.
        $activeAdmins = User::query()
            ->where('role_id', $adminRole->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);

        if ($activeAdmins->count() <= 1) {
            throw ValidationException::withMessages([
                'account' => 'Minimal satu Administrator Sistem harus tetap aktif.',
            ]);
        }
    }
}
