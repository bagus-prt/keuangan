<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegionController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50])],
        ]);

        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? '';
        $perPage = (int) ($filters['per_page'] ?? 10);

        $regions = Region::query()
            ->select([
                'id',
                'name',
                'is_active',
                'created_at',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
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

        return Inertia::render('Admin/MasterData/Regions', [
            'regions' => $regions,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('regions', 'name'),
            ],
        ]);

        Region::create([
            'name' => trim($validated['name']),
            'is_active' => true,
        ]);

        return back()->with(
            'success',
            'Regional berhasil ditambahkan.'
        );
    }

    public function update(Request $request, Region $region)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('regions', 'name')
                    ->ignore($region->id),
            ],
        ]);

        $region->update([
            'name' => trim($validated['name']),
        ]);

        return back()->with(
            'success',
            'Regional berhasil diperbarui.'
        );
    }

    public function toggleStatus(Region $region)
    {
        $region->update([
            'is_active' => ! $region->is_active,
        ]);

        return back()->with(
            'success',
            $region->is_active
                ? 'Regional berhasil diaktifkan.'
                : 'Regional berhasil dinonaktifkan.'
        );
    }

    public function destroy(Region $region)
    {
        DB::transaction(function () use ($region) {
            $region = Region::query()
                ->lockForUpdate()
                ->findOrFail($region->id);

            $isUsed = DB::table('payment_requests')
                ->where('region_id', $region->id)
                ->exists();

            if ($isUsed) {
                throw ValidationException::withMessages([
                    'delete' => 'Regional tidak dapat dihapus karena sudah digunakan dalam pengajuan pembayaran. Silakan nonaktifkan regional tersebut.',
                ]);
            }

            $region->delete();
        });

        return back()->with(
            'success',
            'Regional berhasil dihapus.'
        );
    }
}
