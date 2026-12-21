<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Services\EquipmentStockService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class EquipmentController extends Controller
{
    // READ: Menampilkan daftar peralatan
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'kategori' => [
                'nullable',
                Rule::in(config('equipment.categories')),
            ],
            'menipis' => 'nullable|boolean',
        ]);

        $equipments = Equipment::query()
            ->when(
                $filters['search'] ?? null,
                fn($query, $search) =>
                $query->where(
                    'nama',
                    'like',
                    "%{$search}%"
                )
            )
            ->when(
                $filters['kategori'] ?? null,
                fn($query, $kategori) =>
                $query->where('kategori', $kategori)
            )
            ->when(
                $filters['menipis'] ?? false,
                fn($query) => $query->lowStock()
            )
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view(
            'admin.equipments.index',
            compact('equipments', 'filters')
        );
    }

    // CREATE: Menampilkan form tambah peralatan
    public function create()
    {
        return view('admin.equipments.create', [
            'equipment' => new Equipment([
                'stok' => 0,
                'tarif' => 0,
                'kondisi' => 'baik',
            ]),
        ]);
    }

    // STORE: Menyimpan peralatan baru
    public function store(Request $request)
    {
        Equipment::create(
            $this->validated($request)
        );

        return redirect()
            ->route('admin.equipments.index')
            ->with(
                'success',
                'Peralatan berhasil ditambahkan.'
            );
    }

    // EDIT: Menampilkan data peralatan yang akan diperbarui
    public function edit(Equipment $equipment)
    {
        return view(
            'admin.equipments.edit',
            compact('equipment')
        );
    }

    // UPDATE: Memperbarui data dan memvalidasi perubahan stok
    public function update(
        Request $request,
        Equipment $equipment,
        EquipmentStockService $stock
    ) {

        $data = $this->validated(
            $request,
            $equipment
        );

        DB::transaction(function () use (
            $equipment,
            $data,
            $stock
        ) {

            // Mengunci data peralatan selama proses perubahan
            $equipment = Equipment::query()
                ->lockForUpdate()
                ->findOrFail($equipment->id);

            // Memastikan pemesanan aktif tetap dapat dilayani
            $stock->validateInventoryChange(
                $equipment,
                (int) $data['stok'],
                $data['kondisi']
            );

            $equipment->update($data);
        }, 3);

        return redirect()
            ->route('admin.equipments.index')
            ->with(
                'success',
                'Data peralatan berhasil diperbarui.'
            );
    }

    // DELETE: Menghapus peralatan yang tidak memiliki riwayat
    public function destroy(Equipment $equipment)
    {
        $deleted = DB::transaction(
            function () use ($equipment) {

                $equipment = Equipment::query()
                    ->lockForUpdate()
                    ->findOrFail($equipment->id);

                $used = DB::table('equipment_reservation')
                    ->where(
                        'equipment_id',
                        $equipment->id
                    )
                    ->exists();

                if ($used) {
                    return false;
                }

                $equipment->delete();

                return true;
            },
            3
        );

        if (!$deleted) {
            return back()->with(
                'error',
                'Peralatan tidak dapat dihapus karena memiliki riwayat reservasi.'
            );
        }

        return redirect()
            ->route('admin.equipments.index')
            ->with(
                'success',
                'Peralatan berhasil dihapus.'
            );
    }

    // Memvalidasi input tambah dan edit peralatan
    private function validated(
        Request $request,
        ?Equipment $equipment = null
    ): array {

        $nameRule = Rule::unique(
            'equipment',
            'nama'
        );

        if ($equipment) {
            $nameRule->ignore($equipment->id);
        }

        return $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',
                $nameRule,
            ],

            'kategori' => [
                'required',
                Rule::in(
                    config('equipment.categories')
                ),
            ],

            'stok' =>
            'required|integer|min:0|max:100000',

            'tarif' =>
            'required|integer|min:0|max:9999999999',

            'kondisi' => [
                'required',
                Rule::in(
                    array_keys(
                        config('equipment.conditions')
                    )
                ),
            ],
        ]);
    }
}
