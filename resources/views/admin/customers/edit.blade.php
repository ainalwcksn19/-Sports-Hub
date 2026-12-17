<x-admin-layout>
    <div class="max-w-lg mx-auto pb-8">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-6">Edit Pelanggan: {{ $customer->nama }}</h2>

            <form method="POST" action="{{ route('admin.customers.update', $customer->id) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="nama" class="block text-sm font-medium text-gray-700">Nama Lengkap</label>
                    <div class="mt-1">
                        <input id="nama" type="text" name="nama" value="{{ old('nama', $customer->nama) }}" required
                               class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                    @error('nama')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="no_hp" class="block text-sm font-medium text-gray-700">Nomor Handphone</label>
                    <div class="mt-1">
                        <input id="no_hp" type="tel" name="no_hp" value="{{ old('no_hp', $customer->no_hp) }}" required
                               class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                    @error('no_hp')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Alamat Email</label>
                    <div class="mt-1">
                        <input id="email" type="email" name="email" value="{{ old('email', $customer->email) }}" required
                               class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                    @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="alamat" class="block text-sm font-medium text-gray-700">Alamat</label>
                    <div class="mt-1">
                        <textarea id="alamat" name="alamat" rows="3"
                                  class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">{{ old('alamat', $customer->alamat) }}</textarea>
                    </div>
                    @error('alamat')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="tipe" class="block text-sm font-medium text-gray-700">Tipe Keanggotaan</label>
                    <div class="mt-1">
                        <select id="tipe" name="tipe" required
                                class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                            <option value="umum" {{ $customer->tipe === 'umum' ? 'selected' : '' }}>Umum</option>
                            <option value="member" {{ $customer->tipe === 'member' ? 'selected' : '' }}>Member</option>
                        </select>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $customer->user_id !== null ? 'Mengubah tipe akan mempengaruhi akun user terkait.' : 'Pelanggan walk-in tanpa akun login.' }}
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-6">
                    <a href="{{ route('admin.customers.index') }}"
                       class="px-4 py-2 text-gray-600 hover:text-gray-800 font-medium rounded-md hover:bg-gray-100 transition-colors">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-md transition-colors">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>