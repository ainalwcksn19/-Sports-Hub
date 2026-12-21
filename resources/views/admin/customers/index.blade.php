<x-admin-layout>
    <div class="mb-7 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <span class="w-1 h-12 rounded-full bg-[#FACC15] shrink-0 mt-0.5" aria-hidden="true"></span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#0A0A0A]">Data Pelanggan</h1>
                <p class="mt-0.5 text-sm text-gray-500">Kelola daftar pelanggan dan status keanggotaan.</p>
            </div>
        </div>

        <a href="{{ route('admin.customers.create') }}"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-[#FACC15] hover:bg-[#EAB308] text-[#0A0A0A] text-sm font-semibold whitespace-nowrap transition-colors shadow-xs">
            + Tambah Pelanggan
        </a>
    </div>

    <div class="mb-6 bg-white border border-gray-200 rounded-2xl p-5 shadow-xs">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
            <div class="lg:col-span-4">
                <label for="search" class="block text-xs font-semibold text-neutral-800 mb-1.5">Pencarian</label>
                <input id="search" type="text" name="search" value="{{ $search ?? '' }}"
                    placeholder="Nama, No HP, atau Email"
                    class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
            </div>

            <div class="lg:col-span-3">
                <label for="tipe" class="block text-xs font-semibold text-neutral-800 mb-1.5">Tipe</label>
                <select id="tipe" name="tipe"
                    class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                    <option value="">Semua</option>
                    <option value="umum" {{ $tipe === 'umum' ? 'selected' : '' }}>Umum</option>
                    <option value="member" {{ $tipe === 'member' ? 'selected' : '' }}>Member</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="status" class="block text-xs font-semibold text-neutral-800 mb-1.5">Status Akun</label>
                <select id="status" name="status"
                    class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                    <option value="">Semua</option>
                    <option value="terdaftar" {{ $status === 'terdaftar' ? 'selected' : '' }}>Akun Terdaftar</option>
                    <option value="walkin" {{ $status === 'walkin' ? 'selected' : '' }}>Walk-In</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <button type="submit"
                    class="w-full px-4 py-2.5 rounded-lg bg-[#0A0A0A] hover:bg-neutral-800 text-white text-sm font-semibold transition-colors cursor-pointer">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="h-1.5 w-full bg-[#FACC15]"></div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#FAFAFA] border-b border-gray-200">
                    <tr>
                        <th
                            class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-gray-500 whitespace-nowrap">
                            Nama</th>
                        <th
                            class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-gray-500 whitespace-nowrap">
                            No HP</th>
                        <th
                            class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-gray-500 whitespace-nowrap">
                            Email</th>
                        <th
                            class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-gray-500 whitespace-nowrap">
                            Tipe</th>
                        <th
                            class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-gray-500 whitespace-nowrap">
                            Status Akun</th>
                        <th
                            class="px-6 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-gray-500 whitespace-nowrap">
                            Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-[#FAFAFA]/70 transition-colors">
                            <td class="px-6 py-4 text-sm font-semibold text-[#0A0A0A] whitespace-nowrap">
                                {{ $customer->nama }}
                            </td>
                            <td class="px-6 py-4 text-sm text-neutral-700 whitespace-nowrap">{{ $customer->no_hp }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">{{ $customer->email ?? '-' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $customer->tipe === 'member' ? 'bg-[#0A0A0A] text-[#FACC15] border-[#0A0A0A]' : 'bg-[#FEF9C3] text-[#854D0E] border-[#FDE047]' }}">
                                    {{ ucfirst($customer->tipe) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if ($customer->user_id !== null)
                                    <span
                                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-600 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                        Akun Terdaftar
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400" aria-hidden="true"></span>
                                        Walk-In
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.customers.edit', $customer->id) }}"
                                        class="px-3 py-1 rounded-md bg-white border border-gray-300 hover:border-[#0A0A0A] text-[#0A0A0A] text-xs font-semibold transition-colors">
                                        Ubah
                                    </a>
                                    <form action="{{ route('admin.customers.destroy', $customer->id) }}" method="POST"
                                        class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                            onclick="return confirm('Yakin ingin menghapus pelanggan ini? Akun login pelanggan yang terhubung juga akan dihapus apabila tersedia.')"
                                            class="px-3 py-1 rounded-md bg-[#FEF2F2] border border-[#FECACA] hover:bg-red-100 text-[#DC2626] text-xs font-semibold transition-colors cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500">
                                Tidak ada data pelanggan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div
            class="px-6 py-3.5 bg-[#FAFAFA] border-t border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-xs text-gray-500">
                @if (method_exists($customers, 'total') && $customers->total() > $customers->count())
                    Menampilkan {{ $customers->count() }} dari {{ $customers->total() }} pelanggan
                @else
                    Menampilkan {{ $customers->count() }} pelanggan
                @endif
            </p>

            @if (method_exists($customers, 'hasPages') && $customers->hasPages())
                <div>
                    {{ $customers->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
</x-admin-layout>