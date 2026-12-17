<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::with('user');

        // Pencarian
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('no_hp', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter tipe
        if ($tipe = $request->get('tipe')) {
            $query->where('tipe', $tipe);
        }

        // Filter status akun
        $status = $request->get('status');
        if ($status === 'terdaftar') {
            $query->whereNotNull('user_id');
        } elseif ($status === 'walkin') {
            $query->whereNull('user_id');
        }

        $customers = $query->latest()->paginate(10)->withQueryString();

        return view('admin.customers.index', compact('customers', 'search', 'tipe', 'status'));
    }

    public function create()
    {
        return view('admin.customers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama'   => 'required|string|max:100',
            'no_hp'  => 'required|string|max:20|unique:customers,no_hp',
            'email'  => 'nullable|string|email|max:150|unique:customers,email',
            'alamat' => 'nullable|string',
            'tipe'   => 'required|string|in:umum,member',
        ]);

        Customer::create([
            'user_id' => null,
            'nama'    => $request->nama,
            'no_hp'   => $request->no_hp,
            'email'   => $request->email,
            'alamat'  => $request->alamat,
            'tipe'    => $request->tipe,
        ]);

        return redirect()->route('admin.customers.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function edit(Customer $customer)
    {
        return view('admin.customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $rules = [
            'nama'   => 'required|string|max:100',
            'no_hp'  => 'required|string|max:20|unique:customers,no_hp,' . $customer->id,
            'alamat' => 'nullable|string',
            'tipe'   => 'required|string|in:umum,member',
        ];

        if ($customer->user_id !== null) {
            $rules['email'] = [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('customers', 'email')->ignore($customer->id),
                Rule::unique('users', 'email')->ignore($customer->user_id),
            ];
        } else {
            $rules['email'] = 'nullable|string|email|max:150|unique:customers,email,' . $customer->id;
        }

        $request->validate($rules);

        try {
            DB::transaction(function () use ($request, $customer) {
                $customer->update([
                    'nama'   => $request->nama,
                    'no_hp'  => $request->no_hp,
                    'email'  => $request->email,
                    'alamat' => $request->alamat,
                    'tipe'   => $request->tipe,
                ]);

                if ($customer->user_id !== null) {
                    $user = User::find($customer->user_id);
                    if ($user) {
                        $user->update([
                            'name'  => $request->nama,
                            'email' => $request->email,
                        ]);
                    }
                }
            });
        } catch (QueryException $e) {
            return back()
                ->withErrors(['email' => 'Email atau nomor handphone sudah digunakan.'])
                ->onlyInput('nama', 'no_hp', 'email', 'alamat', 'tipe');
        }

        return redirect()->route('admin.customers.index')->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        // Pengecekan relasi reservations sebelum hapus (hindari error jika model Reservation belum ada)
        if (class_exists(\App\Models\Reservation::class) && $customer->reservations()->exists()) {
            return back()->with('error', 'Pelanggan tidak dapat dihapus karena memiliki riwayat reservasi.');
        }

        try {
            $customer->delete();
            return back()->with('success', 'Pelanggan berhasil dihapus.');
        } catch (QueryException $e) {
            return back()->with('error', 'Pelanggan tidak dapat dihapus karena memiliki riwayat reservasi atau data terkait lainnya.');
        }
    }
}