<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RequestType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RequestTypeController extends Controller
{
    /**
     * Menampilkan daftar jenis pengajuan.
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

        $requestTypes = RequestType::query()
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

        return Inertia::render('Admin/MasterData/RequestTypes', [
            'requestTypes' => $requestTypes,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Menambahkan jenis pengajuan baru.
     */
    public function store(Request $request)
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('request_types', 'name'),
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        RequestType::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with(
            'success',
            'Jenis pengajuan berhasil ditambahkan.'
        );
    }

    /**
     * Memperbarui jenis pengajuan.
     */
    public function update(Request $request, RequestType $requestType)
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('request_types', 'name')
                    ->ignore($requestType->id),
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $requestType->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with(
            'success',
            'Jenis pengajuan berhasil diperbarui.'
        );
    }

    /**
     * Mengaktifkan atau menonaktifkan jenis pengajuan.
     */
    public function toggleStatus(RequestType $requestType)
    {
        $requestType->update([
            'is_active' => ! $requestType->is_active,
        ]);

        return back()->with(
            'success',
            $requestType->is_active
                ? 'Jenis pengajuan berhasil diaktifkan.'
                : 'Jenis pengajuan berhasil dinonaktifkan.'
        );
    }

    /**
     * Menghapus jenis pengajuan jika belum digunakan.
     */
    public function destroy(RequestType $requestType)
    {
        DB::transaction(function () use ($requestType) {
            $requestType = RequestType::query()
                ->lockForUpdate()
                ->findOrFail($requestType->id);

            $isUsed = DB::table('payment_requests')
                ->where('request_type_id', $requestType->id)
                ->exists();

            if ($isUsed) {
                throw ValidationException::withMessages([
                    'delete' => 'Jenis pengajuan tidak dapat dihapus karena sudah digunakan dalam pengajuan pembayaran. Silakan nonaktifkan jenis pengajuan tersebut.',
                ]);
            }

            $requestType->delete();
        });

        return back()->with(
            'success',
            'Jenis pengajuan berhasil dihapus.'
        );
    }
}
