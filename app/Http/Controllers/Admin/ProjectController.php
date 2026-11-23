<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    /**
     * Menampilkan daftar proyek.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                Rule::in(['active', 'inactive']),
            ],
            'per_page' => [
                'nullable',
                'integer',
                Rule::in([10, 20, 50]),
            ],
        ]);

        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? '';
        $perPage = (int) ($filters['per_page'] ?? 10);

        $projects = Project::query()
            ->select([
                'id',
                'name',
                'description',
                'is_active',
                'created_at',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere(
                            'description',
                            'like',
                            "%{$search}%"
                        );
                });
            })
            ->when($status === 'active', function ($query) {
                $query->where('is_active', true);
            })
            ->when($status === 'inactive', function ($query) {
                $query->where('is_active', false);
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('Admin/MasterData/Projects', [
            'projects' => $projects,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Menambahkan proyek baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('projects', 'name'),
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        Project::create([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with(
            'success',
            'Proyek berhasil ditambahkan.'
        );
    }

    /**
     * Memperbarui proyek.
     */
    public function update(Request $request, Project $project)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('projects', 'name')
                    ->ignore($project->id),
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $project->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with(
            'success',
            'Proyek berhasil diperbarui.'
        );
    }

    /**
     * Mengaktifkan atau menonaktifkan proyek.
     */
    public function toggleStatus(Project $project)
    {
        $project->update([
            'is_active' => ! $project->is_active,
        ]);

        return back()->with(
            'success',
            $project->is_active
                ? 'Proyek berhasil diaktifkan.'
                : 'Proyek berhasil dinonaktifkan.'
        );
    }

    /**
     * Menghapus proyek jika belum digunakan
     * dalam pengajuan pembayaran.
     */
    public function destroy(Project $project)
    {
        DB::transaction(function () use ($project) {
            $project = Project::query()
                ->lockForUpdate()
                ->findOrFail($project->id);

            $isUsed = DB::table('payment_requests')
                ->where('project_id', $project->id)
                ->exists();

            if ($isUsed) {
                throw ValidationException::withMessages([
                    'delete' => 'Proyek tidak dapat dihapus karena sudah digunakan dalam pengajuan pembayaran. Silakan nonaktifkan proyek tersebut.',
                ]);
            }

            $project->delete();
        });

        return back()->with(
            'success',
            'Proyek berhasil dihapus.'
        );
    }
}
