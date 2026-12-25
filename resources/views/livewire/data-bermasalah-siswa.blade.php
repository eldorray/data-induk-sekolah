<div class="animate-fade-up space-y-6">
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <p class="text-sm text-gray-600 mb-4">
            Siswa aktif yang NISN, NIK, atau tanggal lahirnya bermasalah. Halaman ini hanya menampilkan; perbaiki datanya lewat tombol Perbaiki di tiap baris.
        </p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1.5">Jenjang</label>
                <select wire:model.live="jenjang" class="w-full h-11 px-3 rounded-lg border border-gray-300 text-sm">
                    <option value="mi">MI</option>
                    <option value="smp">SMP</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1.5">Jenis masalah</label>
                <select wire:model.live="filter" class="w-full h-11 px-3 rounded-lg border border-gray-300 text-sm">
                    <option value="">Semua</option>
                    @foreach ($kodeMasalah as $kode => $label)
                        <option value="{{ $kode }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    @if ($temuan === [])
        <div class="rounded-xl border border-madrasah-200 bg-madrasah-50 px-5 py-4 text-sm font-medium text-madrasah-800">
            Tidak ada data bermasalah.
        </div>
    @else
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <h3 class="px-5 py-3 text-sm font-medium text-gray-900 border-b border-gray-200">{{ count($temuan) }} siswa bermasalah</h3>
            <ul class="divide-y divide-gray-100 text-sm">
                @foreach ($temuan as $t)
                    <li class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="font-medium text-gray-900">{{ $t['nama'] }}</span>
                            <span class="text-gray-500">· {{ $t['kelas'] }}</span>
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                @foreach ($t['masalah'] as $m)
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $m['tingkat'] === 'peringatan' ? 'bg-amber-50 text-amber-800' : 'bg-red-50 text-red-800' }}">{{ $m['label'] }}</span>
                                @endforeach
                            </div>
                        </div>
                        <a href="{{ route($rutePerbaiki, ['search' => $t['nama']]) }}" class="text-sm font-medium text-blue-600 hover:text-blue-700">Perbaiki</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
