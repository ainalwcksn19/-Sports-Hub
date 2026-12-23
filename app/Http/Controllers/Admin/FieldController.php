<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Field;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FieldController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'jenis' => ['nullable', Rule::in(config('fields.types'))],
            'status' => 'nullable|in:aktif,nonaktif',
        ]);

        $fields = Field::query()
            ->when($filters['search'] ?? null, fn($q, $search) => $q->where('nama', 'like', "%{$search}%"))
            ->when($filters['jenis'] ?? null, fn($q, $jenis) => $q->where('jenis', $jenis))
            ->when($filters['status'] ?? null, fn($q, $status) => $q->where('status', $status))
            ->latest('id')->paginate(10)->withQueryString();

        return view('admin.fields.index', compact('fields', 'filters'));
    }

    public function create()
    {
        return view('admin.fields.create', ['field' => new Field(['status' => 'aktif'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        unset($data['foto']);
        $path = $request->file('foto')?->store('fields', 'public');

        try {
            Field::create($data + ['foto' => $path]);
        } catch (\Throwable $e) {
            if ($path) Storage::disk('public')->delete($path);
            throw $e;
        }

        return redirect()->route('admin.fields.index')->with('success', 'Lapangan berhasil ditambahkan.');
    }

    public function show(Field $field)
    {
        $reservationCount = Schema::hasTable('reservations')
            ? DB::table('reservations')->where('field_id', $field->id)->count()
            : null;

        return view('admin.fields.show', compact('field', 'reservationCount'));
    }

    public function edit(Field $field)
    {
        return view('admin.fields.edit', compact('field'));
    }

    // Menyimpan perubahan data lapangan
    public function update(Request $request, Field $field)
    {
        $data = $this->validated($request, $field);
        unset($data['foto']);
        $oldPhoto = $field->foto;
        $newPhoto = $request->file('foto')?->store('fields', 'public');
        if ($newPhoto) $data['foto'] = $newPhoto;

        try {
            $field->update($data);
        } catch (\Throwable $e) {
            if ($newPhoto) Storage::disk('public')->delete($newPhoto);
            throw $e;
        }

        if ($newPhoto && $oldPhoto) Storage::disk('public')->delete($oldPhoto);

        return redirect()->route('admin.fields.index')->with('success', 'Data lapangan berhasil diperbarui.');
    }

    // Menghapus lapangan, hanya jika tidak ada reservasi terkait
    public function destroy(Field $field)
    {
        try {
            $deleted = DB::transaction(function () use ($field) {
                $locked = Field::query()->lockForUpdate()->findOrFail($field->id);
                if (Schema::hasTable('reservations') && DB::table('reservations')->where('field_id', $locked->id)->exists()) {
                    return false;
                }
                $locked->delete();
                return true;
            });
        } catch (QueryException $e) {
            report($e);
            $deleted = false;
        }

        if (! $deleted) {
            return back()->with('error', 'Lapangan tidak dapat dihapus karena memiliki data terkait. Gunakan status nonaktif.');
        }

        if ($field->foto) Storage::disk('public')->delete($field->foto);

        return redirect()->route('admin.fields.index')->with('success', 'Lapangan berhasil dihapus.');
    }

    // Aturan validasi, dipakai bersama oleh store dan update
    private function validated(Request $request, ?Field $field = null): array
    {
        $nameRule = Rule::unique('fields', 'nama');

        if ($field) {
            $nameRule->ignore($field->id);
        }

        $request->merge([
            'fasilitas' => $request->input('fasilitas', []),
        ]);

        return $request->validate([
            'nama' => ['required', 'string', 'max:100', $nameRule],
            'jenis' => ['required', Rule::in(config('fields.types'))],
            'tarif_per_jam' => 'required|integer|min:1|max:9999999999',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'deskripsi' => 'nullable|string|max:2000',
            'fasilitas' => 'array',
            'fasilitas.*' => [
                'required',
                'string',
                'distinct',
                Rule::in(config('fields.facilities')),
            ],
            'status' => 'required|in:aktif,nonaktif',
        ]);
    }
}
