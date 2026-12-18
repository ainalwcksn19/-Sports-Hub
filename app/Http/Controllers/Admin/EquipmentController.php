<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class EquipmentController extends Controller
{
    // READ: menampilkan daftar peralatan
    public function index(Request $request)
    {
        // Memeriksa input pencarian dan filter dari URL
        $filters = $request->validate([
            'search'   => 'nullable|string|max:100',
            'kategori' => ['nullable', Rule::in(config('equipment.categories'))],
            'menipis'  => 'nullable|boolean',
        ]);

        $equipments = Equipment::query()
            // Jika kolom pencarian diisi, cari berdasarkan nama
            ->when($filters['search'] ?? null, fn($q, $search) => $q->where('nama', 'like', "%{$search}%"))
            // Jika kategori dipilih, saring berdasarkan kategori
            ->when($filters['kategori'] ?? null, fn($q, $kategori) => $q->where('kategori', $kategori))
            // Jika "hanya stok menipis" dicentang, pakai scope lowStock
            ->when($filters['menipis'] ?? false, fn($q) => $q->lowStock())
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString(); // agar filter tetap ada saat pindah halaman

        return view('admin.equipments.index', compact('equipments', 'filters'));
    }

    // CREATE: menampilkan form tambah
    public function create()
    {
        // Objek kosong dengan nilai awal agar form bisa dipakai bersama halaman edit
        return view('admin.equipments.create', [
            'equipment' => new Equipment(['stok' => 0, 'tarif' => 0, 'kondisi' => 'baik']),
        ]);
    }

    // STORE: menyimpan data baru
    public function store(Request $request)
    {
        Equipment::create($this->validated($request));

        return redirect()
            ->route('admin.equipments.index')
            ->with('success', 'Peralatan berhasil ditambahkan.');
    }

    // EDIT: menampilkan form ubah
    public function edit(Equipment $equipment)
    {
        return view('admin.equipments.edit', compact('equipment'));
    }

    // UPDATE: menyimpan perubahan
    public function update(Request $request, Equipment $equipment)
    {
        $equipment->update($this->validated($request, $equipment));

        return redirect()
            ->route('admin.equipments.index')
            ->with('success', 'Data peralatan berhasil diperbarui.');
    }

    // DELETE: menghapus peralatan
        // DELETE: hanya peralatan yang belum pernah dipakai reservasi
    public function destroy(Equipment $equipment)
    {
        // Cek apakah peralatan ini pernah tercatat di reservasi
        $used = DB::table('equipment_reservation')
            ->where('equipment_id', $equipment->id)
            ->exists();

        if ($used) {
            return back()->with(
                'error',
                'Peralatan tidak dapat dihapus karena pernah dipakai pada reservasi. ' .
                'Ubah kondisinya menjadi rusak berat atau atur stok menjadi 0.'
            );
        }

        $equipment->delete();

        return redirect()
            ->route('admin.equipments.index')
            ->with('success', 'Peralatan berhasil dihapus.');
    }

    // Aturan validasi, dipakai bersama oleh store dan update
    private function validated(Request $request, ?Equipment $equipment = null): array
    {
        // Nama harus unik
        $nameRule = Rule::unique('equipment', 'nama');

        // Saat edit, abaikan data milik sendiri agar tidak dianggap duplikat
        if ($equipment) {
            $nameRule->ignore($equipment->id);
        }

        return $request->validate([
            'nama'     => ['required', 'string', 'max:100', $nameRule],
            'kategori' => ['required', Rule::in(config('equipment.categories'))],
            'stok'     => 'required|integer|min:0|max:100000',
            'tarif'    => 'required|integer|min:0|max:9999999999',
            'kondisi'  => ['required', Rule::in(array_keys(config('equipment.conditions')))],
        ]);
    }
}