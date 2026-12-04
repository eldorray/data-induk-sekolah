<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\DataBermasalahSiswa;
use App\Livewire\SiswaMiManagement;
use App\Livewire\SiswaSmpManagement;
use App\Models\SiswaMi;
use App\Models\SiswaSmp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DataBermasalahSiswaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_halaman_hanya_untuk_admin(): void
    {
        $this->actingAs($this->admin())->get('/data-bermasalah')->assertOk();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_GURU]))
            ->get('/data-bermasalah')->assertRedirect(route('nilai-ijazah.index'));
    }

    public function test_menampilkan_siswa_bermasalah_per_jenjang(): void
    {
        SiswaMi::create(['nama_lengkap' => 'Budi Fulan', 'nisn' => null, 'nik' => '3603010101080001', 'tanggal_lahir' => '2008-01-01', 'status' => 'Aktif']);
        SiswaSmp::create(['nama_lengkap' => 'Citra Fulanah', 'nisn' => '0022222222', 'nik' => null, 'tanggal_lahir' => '2008-01-01', 'status' => 'Aktif']);

        Livewire::actingAs($this->admin())->test(DataBermasalahSiswa::class)
            ->assertSee('Budi Fulan')->assertSee('NISN kosong')->assertDontSee('Citra Fulanah')
            ->set('jenjang', 'smp')
            ->assertSee('Citra Fulanah')->assertSee('NIK kosong')->assertDontSee('Budi Fulan');
    }

    public function test_filter_jenis_masalah(): void
    {
        SiswaMi::create(['nama_lengkap' => 'Budi Fulan', 'nisn' => null, 'nik' => '3603010101080001', 'tanggal_lahir' => '2008-01-01', 'status' => 'Aktif']);
        SiswaMi::create(['nama_lengkap' => 'Ani Fulanah', 'nisn' => '0011111111', 'nik' => null, 'tanggal_lahir' => '2008-01-01', 'status' => 'Aktif']);

        Livewire::actingAs($this->admin())->test(DataBermasalahSiswa::class)
            ->set('filter', 'nik_kosong')
            ->assertSee('Ani Fulanah')->assertDontSee('Budi Fulan');
    }

    public function test_pesan_bila_tidak_ada_masalah(): void
    {
        SiswaMi::create(['nama_lengkap' => 'Budi Fulan', 'nisn' => '0011111111', 'nik' => '3603010101080001', 'tanggal_lahir' => '2008-01-01', 'status' => 'Aktif']);

        Livewire::actingAs($this->admin())->test(DataBermasalahSiswa::class)
            ->assertSee('Tidak ada data bermasalah')->assertDontSee('Budi Fulan');
    }

    public function test_halaman_siswa_membaca_search_dari_url(): void
    {
        foreach ([SiswaMiManagement::class, SiswaSmpManagement::class] as $komponen) {
            Livewire::withQueryParams(['search' => 'Budi Fulan'])->actingAs($this->admin())
                ->test($komponen)->assertSet('search', 'Budi Fulan');
        }
    }

    public function test_link_perbaiki_membawa_nama(): void
    {
        SiswaMi::create(['nama_lengkap' => 'Budi Fulan', 'nisn' => null, 'nik' => '3603010101080001', 'tanggal_lahir' => '2008-01-01', 'status' => 'Aktif']);

        Livewire::actingAs($this->admin())->test(DataBermasalahSiswa::class)
            ->assertSee(route('siswa-mi.index', ['search' => 'Budi Fulan']));
    }
}
