<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\SiswaMi;
use App\Models\SiswaSmp;
use App\Services\DataSiswaBermasalah;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class DataBermasalahSiswa extends Component
{
    public string $jenjang = 'mi';

    /** Kosong = semua jenis masalah; selain itu salah satu kunci DataSiswaBermasalah::KODE. */
    public string $filter = '';

    public function updatedJenjang(): void
    {
        $this->filter = '';
    }

    public function render(): View
    {
        $jenjang = $this->jenjang === 'smp' ? 'smp' : 'mi';

        $hasil = (new DataSiswaBermasalah)->periksa(
            SiswaMi::where('status', 'Aktif')->get(),
            SiswaSmp::where('status', 'Aktif')->get(),
        );

        // ponytail: tanpa paginasi, hanya siswa bermasalah yang tampil; tambahkan bila daftarnya ratusan.
        $temuan = $hasil[$jenjang];
        if (isset(DataSiswaBermasalah::KODE[$this->filter])) {
            $temuan = array_values(array_filter(
                $temuan,
                fn (array $t): bool => in_array($this->filter, array_column($t['masalah'], 'kode'), true),
            ));
        }

        return view('livewire.data-bermasalah-siswa', [
            'temuan' => $temuan,
            'kodeMasalah' => DataSiswaBermasalah::KODE,
            'rutePerbaiki' => $jenjang === 'smp' ? 'siswa-smp.index' : 'siswa-mi.index',
        ])->layout('layouts.admin', ['header' => 'Data Bermasalah Siswa']);
    }
}
