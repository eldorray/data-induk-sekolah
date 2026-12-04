<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SiswaMi;
use App\Models\SiswaSmp;
use App\Services\DataSiswaBermasalah;
use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

class DataSiswaBermasalahTest extends TestCase
{
    /** Siswa valid secara default; NISN/NIK unik per $id supaya tidak saling ganda. */
    private function siswa(string $class, int $id, array $attr = []): Model
    {
        $s = new $class(array_merge([
            'nama_lengkap' => "Siswa $id",
            'nisn' => sprintf('%010d', $id),
            'nik' => '360301010108'.sprintf('%04d', $id),
            'tanggal_lahir' => '2008-01-01',
            'tingkat_rombel' => 'Kelas 4 - KELAS 4A',
            'status' => 'Aktif',
        ], $attr));
        $s->id = $id;

        return $s;
    }

    private function kode(array $hasil, string $jenjang, int $id): array
    {
        foreach ($hasil[$jenjang] as $temuan) {
            if ($temuan['id'] === $id) {
                $kode = array_column($temuan['masalah'], 'kode');
                sort($kode);

                return $kode;
            }
        }

        return [];
    }

    private function periksa(array $mi, array $smp = []): array
    {
        return (new DataSiswaBermasalah)->periksa(collect($mi), collect($smp));
    }

    public function test_nisn_dan_nik_kosong_atau_spasi_saja(): void
    {
        $hasil = $this->periksa([$this->siswa(SiswaMi::class, 1, ['nisn' => null, 'nik' => '  '])]);

        $this->assertSame(['nik_kosong', 'nisn_kosong'], $this->kode($hasil, 'mi', 1));
    }

    public function test_format_salah(): void
    {
        $hasil = $this->periksa([
            $this->siswa(SiswaMi::class, 1, ['nisn' => '123']),
            $this->siswa(SiswaMi::class, 2, ['nik' => '360300000000000']),
        ]);

        $this->assertSame(['nisn_format'], $this->kode($hasil, 'mi', 1));
        $this->assertSame(['nik_format'], $this->kode($hasil, 'mi', 2));
    }

    public function test_nol_di_depan_dan_spasi_tepi_valid(): void
    {
        $hasil = $this->periksa([$this->siswa(SiswaMi::class, 1, ['nisn' => '0011111111 '])]);

        $this->assertSame([], $hasil['mi']);
    }

    public function test_ganda_lintas_mi_dan_smp(): void
    {
        $hasil = $this->periksa(
            [$this->siswa(SiswaMi::class, 1, ['nisn' => '0000000009'])],
            [$this->siswa(SiswaSmp::class, 2, ['nisn' => '0000000009'])],
        );
        $this->assertSame(['nisn_ganda'], $this->kode($hasil, 'mi', 1));
        $this->assertSame(['nisn_ganda'], $this->kode($hasil, 'smp', 2));

        $hasil = $this->periksa(
            [$this->siswa(SiswaMi::class, 1, ['nisn' => '0000000009'])],
            [$this->siswa(SiswaSmp::class, 2, ['nisn' => '0000000009', 'status' => 'Lulus'])],
        );
        $this->assertSame([], $hasil['mi']);
        $this->assertSame([], $hasil['smp']);
    }

    public function test_nik_ganda(): void
    {
        $hasil = $this->periksa(
            [$this->siswa(SiswaMi::class, 1, ['nik' => '3603010101080009'])],
            [$this->siswa(SiswaSmp::class, 2, ['nik' => '3603010101080009'])],
        );

        $this->assertSame(['nik_ganda'], $this->kode($hasil, 'mi', 1));
        $this->assertSame(['nik_ganda'], $this->kode($hasil, 'smp', 2));
    }

    public function test_tanggal_lahir_kosong(): void
    {
        $hasil = $this->periksa([$this->siswa(SiswaMi::class, 1, ['tanggal_lahir' => null])]);

        $this->assertSame(['lahir_kosong'], $this->kode($hasil, 'mi', 1));
    }

    public function test_lahir_tidak_cocok_nik_adalah_peringatan(): void
    {
        // DD 55 = 15 + 40 (perempuan), bulan 01, tahun 08.
        $nik = '3603015501080001';
        $cocok = $this->periksa([$this->siswa(SiswaMi::class, 1, ['nik' => $nik, 'tanggal_lahir' => '2008-01-15'])]);
        $this->assertSame([], $cocok['mi']);

        $beda = $this->periksa([$this->siswa(SiswaMi::class, 1, ['nik' => $nik, 'tanggal_lahir' => '2008-01-16'])]);
        $this->assertSame(['lahir_nik'], $this->kode($beda, 'mi', 1));
        $this->assertSame('peringatan', $beda['mi'][0]['masalah'][0]['tingkat']);
    }

    public function test_siswa_tidak_aktif_diabaikan(): void
    {
        $hasil = $this->periksa([$this->siswa(SiswaMi::class, 1, ['nisn' => null, 'status' => 'Pindah'])]);

        $this->assertSame([], $hasil['mi']);
    }
}
