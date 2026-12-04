<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SiswaMi;
use App\Models\SiswaSmp;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Statistik siswa AKTIF untuk dashboard: laki-laki/perempuan per kelas, per jenjang,
 * keseluruhan, dan per umur. Umur dihitung dari tanggal lahir pada tanggal acuan.
 */
class StatistikSiswa
{
    private const JENJANG = ['MI' => SiswaMi::class, 'SMP' => SiswaSmp::class];

    /**
     * @return array{
     *     total: array{L: int, P: int, n: int},
     *     jenjang: array<string, array{L: int, P: int, n: int}>,
     *     kelas: list<array{jenjang: string, kelas: string, L: int, P: int, n: int}>,
     *     umur: array<int, array<string, array{L: int, P: int, n: int}>>,
     *     tanpa_tanggal_lahir: int
     * }
     */
    public function hitung(?int $umurMin, ?int $umurMax, CarbonInterface $per): array
    {
        // ponytail: semua siswa aktif dimuat lalu dihitung di PHP (umur lintas-database tanpa SQL khusus).
        // Aman untuk skala sekolah; pindah ke agregat SQL kalau siswa aktif sudah puluhan ribu.
        $siswa = collect(self::JENJANG)->flatMap(fn (string $model, string $jenjang): Collection => $model::query()
            ->where('status', 'Aktif')
            ->get(['jenis_kelamin', 'tanggal_lahir', 'tingkat_rombel'])
            ->toBase()
            ->map(fn ($s): array => [
                'jenjang' => $jenjang,
                'jk' => $s->jenis_kelamin,
                'kelas' => $this->singkat((string) $s->tingkat_rombel),
                'umur' => $this->umur($s->tanggal_lahir, $per),
            ]));

        $tanpaTanggalLahir = $siswa->whereNull('umur')->count();

        if ($umurMin !== null || $umurMax !== null) {
            $siswa = $siswa->filter(fn (array $s): bool => $s['umur'] !== null
                && $s['umur'] >= ($umurMin ?? 0)
                && $s['umur'] <= ($umurMax ?? PHP_INT_MAX));
        }

        $jumlah = fn (Collection $c): array => [
            'L' => $c->where('jk', 'L')->count(),
            'P' => $c->where('jk', 'P')->count(),
            'n' => $c->count(),
        ];
        $perJenjang = fn (Collection $c): array => collect(self::JENJANG)
            ->map(fn (string $model, string $jenjang): array => $jumlah($c->where('jenjang', $jenjang)))
            ->all();

        return [
            'total' => $jumlah($siswa),
            'jenjang' => $perJenjang($siswa),
            'kelas' => $siswa
                ->groupBy(fn (array $s): string => $s['jenjang'].'|'.$s['kelas'])
                ->map(fn (Collection $c): array => ['jenjang' => $c->first()['jenjang'], 'kelas' => $c->first()['kelas']] + $jumlah($c))
                ->sortKeys(SORT_NATURAL)
                ->values()
                ->all(),
            'umur' => $siswa->whereNotNull('umur')->groupBy('umur')->sortKeys()->map($perJenjang)->all(),
            'tanpa_tanggal_lahir' => $tanpaTanggalLahir,
        ];
    }

    private function umur(?CarbonInterface $lahir, CarbonInterface $per): ?int
    {
        if ($lahir === null || $lahir->gt($per)) {
            return null;
        }

        return $per->year - $lahir->year - ($per->format('md') < $lahir->format('md') ? 1 : 0);
    }

    /** "Kelas 1 - KELAS 1A" -> "1A"; kosong -> "Tanpa rombel". */
    private function singkat(string $rombel): string
    {
        $singkat = (string) str($rombel)->afterLast('-')->trim()->replaceMatches('/^kelas\s*/i', '');

        return $singkat !== '' ? $singkat : 'Tanpa rombel';
    }
}
