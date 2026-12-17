<x-admin-layout>
    <div class="max-w-7xl mx-auto pb-8">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-lg font-semibold text-gray-900">Data Pelanggan</h2>
            <a href="{{ route('admin.customers.create') }}"
               class="flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-md transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Pelanggan
            </a>
        </div>

        @if (session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        <form method="GET" class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 mb-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Pencarian</label>
                    <input type="text" name="search" value="{{ $search ?? '' }}"
                           placeholder="Nama, No HP, atau Email"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Tipe</label>
                    <select name="tipe" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">Semua</option>
                        <option value="umum" {{ $tipe === 'umum' ? 'selected' : '' }}>Umum</option>
                        <option value="member" {{ $tipe === 'member' ? 'selected' : '' }}>Member</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Status Akun</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">Semua</option>
                        <option value="terdaftar" {{ $status === 'terdaftar' ? 'selected' : '' }}>Akun Terdaftar</option>
                        <option value="walkin" {{ $status === 'walkin' ? 'selected' : '' }}>Walk-In</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-medium">
                        Filter
                    </button>
                </div>
            </div>
        </form>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-xs font-medium text-gray-600 uppercase">Nama</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-600 uppercase">No HP</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-600 uppercase">Email</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-600 uppercase">Tipe</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-600 uppercase">Status Akun</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-600 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($customers as $customer)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $customer->nama }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $customer->no_hp }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $customer->email ?? '-' }}</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    {{ $customer->tipe === 'member' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }}">
                                    {{ ucfirst($customer->tipe) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="{{ $customer->user_id !== null ? 'text-green-600' : 'text-gray-500' }} font-medium">
                                    {{ $customer->user_id !== null ? 'Akun Terdaftar' : 'Walk-In' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <a href="{{ route('admin.customers.edit', $customer->id) }}"
                                   class="text-indigo-600 hover:text-indigo-800 font-medium">Ubah</a>
                                <form action="{{ route('admin.customers.destroy', $customer->id) }}" method="POST" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800 font-medium ml-3"
                                            onclick="return confirm('Yakin ingin menghapus pelanggan ini?')">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                Tidak ada data pelanggan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $customers->links() }}
    </div>
</x-admin-layout>