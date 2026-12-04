@php
    $angka = fn (int $n): string => number_format($n, 0, ',', '.');
    $rentang = match (true) {
        $min !== null && $max !== null => $min === $max ? "umur {$min} tahun" : "umur {$min}–{$max} tahun",
        $min !== null => "umur {$min} tahun ke atas",
        $max !== null => "umur sampai {$max} tahun",
        default => null,
    };
    $filterDiubah = $umurMin !== '' || $umurMax !== '' || $perTanggal !== today()->toDateString();
    $tanpaJk = $stat['total']['n'] - $stat['total']['L'] - $stat['total']['P'];
    $th = 'px-3 py-2 font-medium text-right';
    $td = 'px-3 py-2 text-right tabular-nums';
@endphp

<section class="bg-white rounded-xl border border-gray-900/[0.08] p-6 flex flex-col gap-6 min-w-0">
    <div class="flex flex-col gap-1">
        <h3 class="text-base font-medium text-gray-900">Statistik siswa aktif</h3>
        <span class="text-[13px] text-gray-600">
            {{ $rentang ? ucfirst($rentang) : 'Semua umur' }}, umur dihitung per {{ $per->locale('id')->translatedFormat('j F Y') }}
        </span>
    </div>

    {{-- Filter lanjutan: rentang umur + tanggal acuan --}}
    <details wire:ignore.self class="group rounded-lg border border-gray-900/[0.08]">
        <summary class="px-4 h-11 flex items-center justify-between text-sm text-gray-900 cursor-pointer select-none list-none [&::-webkit-details-marker]:hidden">
            Filter lanjutan (umur)
            <svg class="w-4 h-4 text-gray-400 transition-transform duration-150 group-open:rotate-90" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                <path d="m9 6 6 6-6 6" />
            </svg>
        </summary>
        <div class="px-4 pb-4 grid grid-cols-2 sm:grid-cols-4 gap-4 items-end">
            <div>
                <label for="stat-umur-min" class="block text-xs font-medium text-gray-700 mb-1.5">Umur minimal</label>
                <input id="stat-umur-min" type="number" min="0" max="30" inputmode="numeric" wire:model.live.debounce.400ms="umurMin"
                    class="w-full h-11 px-3 rounded-lg border border-gray-300 text-sm" />
            </div>
            <div>
                <label for="stat-umur-max" class="block text-xs font-medium text-gray-700 mb-1.5">Umur maksimal</label>
                <input id="stat-umur-max" type="number" min="0" max="30" inputmode="numeric" wire:model.live.debounce.400ms="umurMax"
                    class="w-full h-11 px-3 rounded-lg border border-gray-300 text-sm" />
            </div>
            <div>
                <label for="stat-per-tanggal" class="block text-xs font-medium text-gray-700 mb-1.5">Umur dihitung per tanggal</label>
                <input id="stat-per-tanggal" type="date" wire:model.live="perTanggal"
                    class="w-full h-11 px-3 rounded-lg border border-gray-300 text-sm" />
            </div>
            @if ($filterDiubah)
                <button type="button" wire:click="resetFilter"
                    class="h-11 px-4 rounded-lg border border-gray-300 text-sm text-gray-900 hover:bg-gray-50">Hapus filter</button>
            @endif
            @unless ($sah)
                <p class="col-span-full text-xs text-red-600" role="alert">Filter tidak valid: umur harus angka 0–30 dan tanggal harus diisi. Statistik ditampilkan tanpa filter.</p>
            @endunless
        </div>
    </details>

    {{-- Keseluruhan --}}
    <div class="grid grid-cols-3 gap-4">
        @foreach ([['Laki-laki', 'L'], ['Perempuan', 'P'], ['Jumlah', 'n']] as [$label, $k])
            <div class="flex flex-col gap-1.5">
                <span class="text-[13px] text-gray-600">{{ $label }}</span>
                <span class="text-[28px] leading-none font-medium tabular-nums text-gray-900">{{ $angka($stat['total'][$k]) }}</span>
                <span class="text-xs text-gray-500">MI {{ $angka($stat['jenjang']['MI'][$k]) }} · SMP {{ $angka($stat['jenjang']['SMP'][$k]) }}</span>
            </div>
        @endforeach
    </div>

    @if ($stat['total']['n'] === 0)
        <p class="py-10 text-center text-sm text-gray-500">Tidak ada siswa aktif {{ $rentang ? "dengan {$rentang}" : '' }}.</p>
    @else
        <div class="grid xl:grid-cols-2 gap-6">
            {{-- Per kelas --}}
            <div class="flex flex-col gap-3 min-w-0">
                <h4 class="text-sm font-medium text-gray-900">Laki-laki dan perempuan per kelas</h4>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-xs text-gray-500 border-b border-gray-900/[0.08]">
                            <tr>
                                <th scope="col" class="px-3 py-2 font-medium text-left">Kelas</th>
                                <th scope="col" class="{{ $th }}">Laki-laki</th>
                                <th scope="col" class="{{ $th }}">Perempuan</th>
                                <th scope="col" class="{{ $th }}">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-900/[0.06]">
                            @foreach ($stat['jenjang'] as $jenjang => $j)
                                @foreach (collect($stat['kelas'])->where('jenjang', $jenjang) as $kelas)
                                    <tr>
                                        <th scope="row" class="px-3 py-2 font-normal text-left text-gray-900">{{ $jenjang }} {{ $kelas['kelas'] }}</th>
                                        <td class="{{ $td }} text-gray-700">{{ $angka($kelas['L']) }}</td>
                                        <td class="{{ $td }} text-gray-700">{{ $angka($kelas['P']) }}</td>
                                        <td class="{{ $td }} text-gray-900">{{ $angka($kelas['n']) }}</td>
                                    </tr>
                                @endforeach
                                @if ($j['n'] > 0)
                                    <tr class="bg-gray-50">
                                        <th scope="row" class="px-3 py-2 font-medium text-left text-gray-900">Jumlah {{ $jenjang }}</th>
                                        <td class="{{ $td }} font-medium text-gray-900">{{ $angka($j['L']) }}</td>
                                        <td class="{{ $td }} font-medium text-gray-900">{{ $angka($j['P']) }}</td>
                                        <td class="{{ $td }} font-medium text-gray-900">{{ $angka($j['n']) }}</td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-gray-900/[0.16]">
                            <tr>
                                <th scope="row" class="px-3 py-2 font-medium text-left text-gray-900">Keseluruhan</th>
                                <td class="{{ $td }} font-medium text-gray-900">{{ $angka($stat['total']['L']) }}</td>
                                <td class="{{ $td }} font-medium text-gray-900">{{ $angka($stat['total']['P']) }}</td>
                                <td class="{{ $td }} font-medium text-gray-900">{{ $angka($stat['total']['n']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                @if ($tanpaJk > 0)
                    <p class="text-xs text-gray-500">{{ $angka($tanpaJk) }} siswa belum diisi jenis kelaminnya; tetap dihitung di kolom Jumlah.</p>
                @endif
            </div>

            {{-- Per umur --}}
            <div class="flex flex-col gap-3 min-w-0">
                <h4 class="text-sm font-medium text-gray-900">Siswa per umur</h4>
                @if ($stat['umur'] === [])
                    <p class="py-10 text-center text-sm text-gray-500">Belum ada siswa aktif dengan tanggal lahir.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="text-xs text-gray-500 border-b border-gray-900/[0.08]">
                                <tr>
                                    <th scope="col" class="px-3 py-2 font-medium text-left">Umur</th>
                                    <th scope="col" class="{{ $th }}">MI L</th>
                                    <th scope="col" class="{{ $th }}">MI P</th>
                                    <th scope="col" class="{{ $th }}">SMP L</th>
                                    <th scope="col" class="{{ $th }}">SMP P</th>
                                    <th scope="col" class="{{ $th }}">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-900/[0.06]">
                                @foreach ($stat['umur'] as $umur => $u)
                                    <tr>
                                        <th scope="row" class="px-3 py-2 font-normal text-left text-gray-900">{{ $umur }} tahun</th>
                                        <td class="{{ $td }} text-gray-700">{{ $angka($u['MI']['L']) }}</td>
                                        <td class="{{ $td }} text-gray-700">{{ $angka($u['MI']['P']) }}</td>
                                        <td class="{{ $td }} text-gray-700">{{ $angka($u['SMP']['L']) }}</td>
                                        <td class="{{ $td }} text-gray-700">{{ $angka($u['SMP']['P']) }}</td>
                                        <td class="{{ $td }} text-gray-900">{{ $angka($u['MI']['n'] + $u['SMP']['n']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if ($stat['tanpa_tanggal_lahir'] > 0)
                    <p class="text-xs text-gray-500">{{ $angka($stat['tanpa_tanggal_lahir']) }} siswa aktif tanpa tanggal lahir tidak masuk tabel umur maupun filter umur.</p>
                @endif
            </div>
        </div>
    @endif
</section>
