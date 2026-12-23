<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Field;
use App\Services\FieldSlotService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class FieldController extends Controller
{
    // Menampilkan daftar lapangan yang tersedia dalam format JSON
    public function index()
    {
        $fields = Field::active()->orderBy('nama')->get()->map(fn(Field $field) => [
            'id' => $field->id,
            'nama' => $field->nama,
            'jenis' => $field->jenis,
            'tarif_per_jam' => $field->tarif_per_jam,
            'foto' => $field->photo_url,
            'status' => $field->status,
        ]);
        return response()->json(['data' => $fields]);
    }

    // Menampilkan daftar slot waktu yang tersedia untuk lapangan tertentu pada tanggal tertentu dalam format JSON
    public function slots(Request $request, Field $field, FieldSlotService $service)
    {
        abort_unless($field->status === 'aktif', 404);
        $today = CarbonImmutable::now(config('fields.timezone'))->toDateString();
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $today]]);

        return response()->json([
            'field_id' => $field->id,
            'tanggal' => $data['date'],
            'tarif_per_jam' => $field->tarif_per_jam,
            'slots' => $service->forDate($field, $data['date']),
        ])->header('Cache-Control', 'no-store');
    }
}
