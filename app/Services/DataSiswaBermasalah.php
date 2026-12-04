<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Cari siswa aktif MI/SMP yang NISN/NIK/tanggal lahirnya bermasalah.
 * Murni membaca koleksi yang diberikan; tidak menyentuh database.
 */
class DataSiswaBermasalah
{
    public const KODE = [
        'nisn_kosong' => 'NISN kosong',
        'nisn_format' => 'NISN bukan 10 digit',
        'nik_kosong' => 'NIK kosong',
        'nik_format' => 'NIK bukan 16 digit',
        'nisn_ganda' => 'NISN dipakai siswa lain',
        'nik_ganda' => 'NIK dipakai siswa lain',
        'lahir_kosong' => 'Tanggal lahir kosong',
        'lahir_nik' => 'Tanggal lahir tidak cocok dengan NIK',
    ];

    private const PERINGATAN = ['lahir_nik'];

    /**
     * @param  Collection<int, Model>  $mi
     * @param  Collection<int, Model>  $smp
     * @return array{mi: list<array{id: int, nama: string, kelas: string, masalah: list<array{kode: string, label: string, tingkat: string}>}>, smp: list<array{id: int, nama: string, kelas: string, masalah: list<array{kode: string, label: string, tingkat: string}>}>}
     */
    public function periksa(Collection $mi, Collection $smp): array
    {
        $mi = $mi->filter(fn (Model $s): bool => $s->status === 'Aktif');
        $smp = $smp->filter(fn (Model $s): bool => $s->status === 'Aktif');

        $pakai = ['nisn' => [], 'nik' => []];
        foreach ($mi->concat($smp) as $siswa) {
            foreach (['nisn', 'nik'] as $kolom) {
                $nilai = $this->bersih($siswa->{$kolom});
                if ($nilai !== '') {
                    $pakai[$kolom][$nilai] = ($pakai[$kolom][$nilai] ?? 0) + 1;
                }
            }
        }

        return ['mi' => $this->temuan($mi, $pakai), 'smp' => $this->temuan($smp, $pakai)];
    }

    /**
     * @param  Collection<int, Model>  $siswas
     * @param  array{nisn: array<string, int>, nik: array<string, int>}  $pakai
     * @return list<array{id: int, nama: string, kelas: string, masalah: list<array{kode: string, label: string, tingkat: string}>}>
     */
    private function temuan(Collection $siswas, array $pakai): array
    {
        $hasil = [];
        foreach ($siswas as $siswa) {
            $masalah = array_map(fn (string $kode): array => [
                'kode' => $kode,
                'label' => self::KODE[$kode],
                'tingkat' => in_array($kode, self::PERINGATAN, true) ? 'peringatan' : 'masalah',
            ], $this->kodeMasalah($siswa, $pakai));

            if ($masalah !== []) {
                $hasil[] = ['id' => (int) $siswa->id, 'nama' => (string) $siswa->nama_lengkap, 'kelas' => (string) $siswa->tingkat_rombel, 'masalah' => $masalah];
            }
        }

        return $hasil;
    }

    /**
     * @param  array{nisn: array<string, int>, nik: array<string, int>}  $pakai
     * @return list<string>
     */
    private function kodeMasalah(Model $siswa, array $pakai): array
    {
        $kode = [];
        $nisn = $this->bersih($siswa->nisn);
        $nik = $this->bersih($siswa->nik);

        if ($nisn === '') {
            $kode[] = 'nisn_kosong';
        } elseif (! preg_match('/^\d{10}$/', $nisn)) {
            $kode[] = 'nisn_format';
        }
        if ($nik === '') {
            $kode[] = 'nik_kosong';
        } elseif (! preg_match('/^\d{16}$/', $nik)) {
            $kode[] = 'nik_format';
        }
        if ($nisn !== '' && $pakai['nisn'][$nisn] > 1) {
            $kode[] = 'nisn_ganda';
        }
        if ($nik !== '' && $pakai['nik'][$nik] > 1) {
            $kode[] = 'nik_ganda';
        }

        if ($siswa->tanggal_lahir === null) {
            $kode[] = 'lahir_kosong';
        } elseif (preg_match('/^\d{16}$/', $nik) && ! $this->lahirCocokNik($nik, Carbon::parse($siswa->tanggal_lahir))) {
            $kode[] = 'lahir_nik';
        }

        return $kode;
    }

    /** NIK digit 7-12 = DDMMYY; DD ditambah 40 untuk perempuan. */
    private function lahirCocokNik(string $nik, Carbon $lahir): bool
    {
        $hari = (int) substr($nik, 6, 2);
        if ($hari > 40) {
            $hari -= 40;
        }

        return $hari === $lahir->day
            && (int) substr($nik, 8, 2) === $lahir->month
            && (int) substr($nik, 10, 2) === $lahir->year % 100;
    }

    private function bersih(mixed $nilai): string
    {
        return trim((string) $nilai);
    }
}
