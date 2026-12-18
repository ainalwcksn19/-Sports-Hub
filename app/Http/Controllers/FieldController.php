<?php

namespace App\Http\Controllers;

use App\Models\Field;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class FieldController extends Controller
{
    public function home()
    {
        $user = Auth::user();

        if ($user instanceof User && $user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $fields = Field::active()
            ->latest('id')
            ->take(3)
            ->get();

        return view('home', compact('fields'));
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'jenis' => [
                'nullable',
                Rule::in(config('fields.types'))
            ],
            'sort' => 'nullable|in:latest,price_low,price_high',
        ]);

        $query = Field::active()
            ->when(
                $filters['search'] ?? null,
                fn($q, $search) =>
                $q->where('nama', 'like', "%{$search}%")
            )
            ->when(
                $filters['jenis'] ?? null,
                fn($q, $jenis) =>
                $q->where('jenis', $jenis)
            );

        match ($filters['sort'] ?? 'latest') {
            'price_low' => $query
                ->orderBy('tarif_per_jam')
                ->orderBy('id'),

            'price_high' => $query
                ->orderByDesc('tarif_per_jam')
                ->orderBy('id'),

            default => $query->latest('id'),
        };

        $fields = $query
            ->paginate(9)
            ->withQueryString();

        return view('fields.index', compact('fields', 'filters'));
    }

    public function show(Field $field)
    {
        abort_unless($field->status === 'aktif', 404);

        return view('fields.show', compact('field'));
    }
}
