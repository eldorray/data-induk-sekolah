<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\DashboardStatistikSiswa;
use App\Models\SiswaMi;
use App\Models\SiswaSmp;
use App\Models\User;
use App\Services\StatistikSiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardStatistikSiswaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Umur per 1 Juli 2026: Adi 10, Bela 8 (belum ulang tahun), Cahyo 9, Dina 13.
        SiswaMi::create(['nama_lengkap' => 'Adi', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2016-03-01', 'tingkat_rombel' => 'Kelas 4 - KELAS 4A', 'status' => 'Aktif']);
        SiswaMi::create(['nama_lengkap' => 'Bela', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2017-08-01', 'tingkat_rombel' => 'Kelas 4 - KELAS 4A', 'status' => 'Aktif']);
        SiswaMi::create(['nama_lengkap' => 'Cahyo', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2016-12-31', 'tingkat_rombel' => 'Kelas 4 - KELAS 4B', 'status' => 'Aktif']);
        SiswaMi::create(['nama_lengkap' => 'Tanpa Data', 'tingkat_rombel' => 'Kelas 4 - KELAS 4B', 'status' => 'Aktif']);
        SiswaMi::create(['nama_lengkap' => 'Sudah Pindah', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2016-01-01', 'tingkat_rombel' => 'Kelas 4 - KELAS 4A', 'status' => 'Pindah']);
        SiswaSmp::create(['nama_lengkap' => 'Dina', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2013-05-05', 'tingkat_rombel' => 'Kelas 7 - KELAS 7A', 'status' => 'Aktif']);
    }

    public function test_hitung_laki_perempuan_per_kelas_keseluruhan_dan_per_umur(): void
    {
        $s = (new StatistikSiswa)->hitung(null, null, Carbon::parse('2026-07-01'));

        $this->assertSame(['L' => 2, 'P' => 2, 'n' => 5], $s['total']); // siswa pindah tidak dihitung
        $this->assertSame(['L' => 2, 'P' => 1, 'n' => 4], $s['jenjang']['MI']);
        $this->assertSame(['L' => 0, 'P' => 1, 'n' => 1], $s['jenjang']['SMP']);
        $this->assertSame([
            ['jenjang' => 'MI', 'kelas' => '4A', 'L' => 1, 'P' => 1, 'n' => 2],
            ['jenjang' => 'MI', 'kelas' => '4B', 'L' => 1, 'P' => 0, 'n' => 2],
            ['jenjang' => 'SMP', 'kelas' => '7A', 'L' => 0, 'P' => 1, 'n' => 1],
        ], $s['kelas']);
        $this->assertSame([8, 9, 10, 13], array_keys($s['umur']));
        $this->assertSame(['L' => 0, 'P' => 1, 'n' => 1], $s['umur'][8]['MI']);
        $this->assertSame(['L' => 0, 'P' => 1, 'n' => 1], $s['umur'][13]['SMP']);
        $this->assertSame(1, $s['tanpa_tanggal_lahir']);
    }

    public function test_filter_rentang_umur_dan_tanggal_acuan(): void
    {
        $stat = new StatistikSiswa;

        $s = $stat->hitung(9, 10, Carbon::parse('2026-07-01'));
        $this->assertSame(['L' => 2, 'P' => 0, 'n' => 2], $s['total']); // Adi & Cahyo; tanpa tanggal lahir ikut tersaring
        $this->assertSame(['4A', '4B'], array_column($s['kelas'], 'kelas'));

        // Sehari sebelum ulang tahun Bela vs tepat di hari ulang tahunnya
        $this->assertSame(0, $stat->hitung(9, 9, Carbon::parse('2026-07-31'))['total']['P']);
        $this->assertSame(1, $stat->hitung(9, 9, Carbon::parse('2026-08-01'))['total']['P']);
    }

    public function test_dashboard_menampilkan_statistik_dan_filter_bekerja(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get('/dashboard')->assertOk()->assertSee('Laki-laki dan perempuan per kelas');

        Livewire::test(DashboardStatistikSiswa::class)
            ->set('perTanggal', '2026-07-01')
            ->set('umurMin', '13')
            ->assertSee('7A')
            ->assertDontSee('4A')
            ->set('umurMin', 'abc') // input ngawur: filter diabaikan, bukan error
            ->assertSee('4A')
            ->assertSee('Filter tidak valid');
    }
}
