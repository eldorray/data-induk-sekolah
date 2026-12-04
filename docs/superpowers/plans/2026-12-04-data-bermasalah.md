# Data Bermasalah Siswa Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Halaman admin yang menampilkan siswa aktif MI/SMP dengan NISN/NIK/tanggal lahir bermasalah.

**Architecture:** Satu service murni (`DataSiswaBermasalah`) menerima koleksi siswa aktif MI dan SMP lalu mengembalikan temuan per siswa. Satu komponen Livewire memuat siswa aktif, memanggil service, memfilter, dan merender. Tautan "Perbaiki" memakai query string `?search=` di halaman siswa yang sudah ada.

**Tech Stack:** Laravel 12, Livewire 4, PHPUnit (kelas `Tests\TestCase`, `RefreshDatabase`), Blade + Tailwind.

**Spec:** `docs/superpowers/specs/2026-12-04-data-bermasalah-design.md`

## Global Constraints

- Hanya siswa dengan `status === 'Aktif'` (persis) yang diperiksa.
- NISN valid = tepat 10 digit angka; NIK valid = tepat 16 digit angka. Nilai di-`trim` sebelum dicek. NISN/NIK tetap string (ada nol di depan).
- NISN/NIK ganda dihitung di antara siswa aktif MI **dan** SMP digabung.
- Tanggal lahir vs NIK hanya peringatan: digit ke-7 s/d 12 NIK = DDMMYY, DD dikurangi 40 bila > 40 (perempuan), tahun dibandingkan dengan `tahun % 100`.
- Halaman hanya baca (tidak mengubah data). Hanya admin: middleware `['auth', 'role:admin']`.
- `declare(strict_types=1);` di file PHP baru. Jalankan Pint hanya pada file baru (Pint pada `SiswaMiManagement`/`SiswaSmpManagement` memformat ulang seluruh file).
- Jangan commit kecuali pemilik proyek memintanya.
- Menjalankan tes: `php artisan test --filter=<NamaTes>` (suite penuh punya kegagalan lama akibat Volt yang tidak terpasang).

## Review Focus

- NISN berisi spasi di tepi (`"0011111111 "`) dianggap valid; yang hanya spasi dianggap kosong. Dipin di Task 1.
- NISN berawal nol (`"0011111111"`) tidak dianggap salah format. Task 1.
- Nilai ganda yang pasangannya berstatus bukan Aktif tidak ditandai. Task 1.
- NIK perempuan (DD + 40) tidak menghasilkan peringatan palsu; tahun 2 digit dibandingkan lewat modulo 100. Task 1.
- Tidak ada masalah sama sekali: tampil pesan kosong, bukan tabel kosong. Task 2.

---

### Task 1: Service pemeriksaan

**Files:**
- Create: `app/Services/DataSiswaBermasalah.php`
- Test: `tests/Feature/DataSiswaBermasalahTest.php`

**Interfaces:**
- Produces: `DataSiswaBermasalah::periksa(Collection $mi, Collection $smp): array` dengan `Collection` = `Illuminate\Support\Collection` berisi model `SiswaMi` / `SiswaSmp` (hanya yang `status === 'Aktif'` yang diperiksa). Mengembalikan `array{mi: list<Temuan>, smp: list<Temuan>}`, `Temuan = array{id: int, nama: string, kelas: string, masalah: list<array{kode: string, label: string, tingkat: 'masalah'|'peringatan'}>}`. Hanya siswa dengan minimal satu masalah yang masuk. Konstanta publik `DataSiswaBermasalah::KODE` = peta kode => label: `nisn_kosong` "NISN kosong", `nisn_format` "NISN bukan 10 digit", `nik_kosong` "NIK kosong", `nik_format` "NIK bukan 16 digit", `nisn_ganda` "NISN dipakai siswa lain", `nik_ganda` "NIK dipakai siswa lain", `lahir_kosong` "Tanggal lahir kosong", `lahir_nik` "Tanggal lahir tidak cocok dengan NIK". Hanya `lahir_nik` bertingkat `peringatan`.

- [ ] **Step 1: Tulis tes yang gagal** di `tests/Feature/DataSiswaBermasalahTest.php` (kelas `DataSiswaBermasalahTest extends Tests\TestCase`, model dibuat dengan `new SiswaMi([...])` tanpa disimpan dan `$s->id` diisi manual). Satu method per perilaku, tiap tes memanggil `(new DataSiswaBermasalah)->periksa(collect([...]), collect([...]))` dan menegaskan daftar `kode` pada temuan siswa itu:
  - `test_nisn_dan_nik_kosong_atau_spasi_saja` → `['nisn_kosong','nik_kosong']` untuk `nisn=null, nik='  '`.
  - `test_format_salah` → `nisn='123'` memberi `nisn_format`; `nik='360300000000000'` (15 digit) memberi `nik_format`.
  - `test_nol_di_depan_dan_spasi_tepi_valid` → `nisn='0011111111 '`, `nik='3603010101080001'`, tanggal lahir `2008-01-01` tidak menghasilkan temuan (siswa tidak muncul).
  - `test_ganda_lintas_mi_dan_smp` → NISN sama di satu siswa MI aktif dan satu SMP aktif: keduanya `nisn_ganda`; bila yang SMP berstatus `Lulus`, tidak ada `nisn_ganda`.
  - `test_tanggal_lahir_kosong` → `tanggal_lahir=null` memberi `lahir_kosong` dan tidak memberi `lahir_nik`.
  - `test_lahir_tidak_cocok_nik_adalah_peringatan` → NIK `3603015501080001` (DD 55 = 15 + 40, perempuan, 01, 08) dengan tanggal lahir `2008-01-15` tidak ada temuan; dengan `2008-01-16` memberi `lahir_nik` bertingkat `peringatan`.
  - `test_siswa_tidak_aktif_diabaikan` → `status='Pindah'` dengan NISN kosong tidak muncul.

- [ ] **Step 2: Jalankan, pastikan gagal.** Run: `php artisan test --filter=DataSiswaBermasalahTest`. Expected: FAIL (kelas `DataSiswaBermasalah` tidak ditemukan).

- [ ] **Step 3: Implementasi `periksa()` di `app/Services/DataSiswaBermasalah.php`** sesuai Interfaces. Hitung peta kemunculan NISN/NIK (sudah di-trim, bukan kosong) atas gabungan siswa aktif MI+SMP satu kali, lalu periksa tiap siswa. Pesan tanggal lahir dibandingkan lewat `Carbon` dari atribut `tanggal_lahir` (cast `date` di model).

- [ ] **Step 4: Jalankan tes, pastikan lulus.** Run: `php artisan test --filter=DataSiswaBermasalahTest`. Expected: PASS semua. Lalu `./vendor/bin/pint app/Services/DataSiswaBermasalah.php tests/Feature/DataSiswaBermasalahTest.php`.

### Task 2: Halaman, route, sidebar

**Files:**
- Create: `app/Livewire/DataBermasalahSiswa.php`, `resources/views/livewire/data-bermasalah-siswa.blade.php`
- Modify: `routes/web.php` (setelah blok `cocokkan-emis`, sekitar baris 291-294), `resources/views/layouts/admin.blade.php` (baris 68, setelah item "Cocokkan dengan EMIS")
- Test: `tests/Feature/DataBermasalahSiswaTest.php`

**Interfaces:**
- Consumes: `DataSiswaBermasalah::periksa(Collection $mi, Collection $smp)` dan `DataSiswaBermasalah::KODE` dari Task 1.
- Produces: route `data-bermasalah.index` (GET `/data-bermasalah`, `DataBermasalahSiswa::class`); komponen dengan properti publik `string $jenjang = 'mi'` (`mi`|`smp`) dan `string $filter = ''` (kosong = semua, atau salah satu kunci `KODE`). Tautan "Perbaiki" menuju `route('siswa-mi.index', ['search' => $nama])` atau `route('siswa-smp.index', ...)` sesuai jenjang.

- [ ] **Step 1: Tulis tes yang gagal** di `tests/Feature/DataBermasalahSiswaTest.php` (pola sama dengan `CocokkanEmisSiswaTest`, `RefreshDatabase`, admin = `User::factory()->create(['role' => User::ROLE_ADMIN])`):
  - `test_halaman_hanya_untuk_admin`: admin `get('/data-bermasalah')->assertOk()`; guru (`User::ROLE_GURU`) `->assertRedirect(route('nilai-ijazah.index'))`.
  - `test_menampilkan_siswa_bermasalah_per_jenjang`: buat `SiswaMi` aktif dengan `nisn=null` dan `SiswaSmp` aktif dengan `nik=null`; komponen default (`mi`) `assertSee` nama siswa MI dan "NISN kosong", `assertDontSee` nama siswa SMP; `set('jenjang','smp')` kebalikannya.
  - `test_filter_jenis_masalah`: dua siswa MI dengan masalah berbeda; `set('filter','nik_kosong')` hanya menampilkan yang `nik`-nya kosong.
  - `test_pesan_bila_tidak_ada_masalah`: siswa MI aktif lengkap (`nisn` 10 digit, `nik` 16 digit, tanggal lahir cocok NIK) → `assertSee('Tidak ada data bermasalah')`.
  - `test_link_perbaiki_membawa_nama`: `assertSee` string `route('siswa-mi.index', ['search' => 'Budi Fulan'])` (HTML-escaped sesuai output Blade).

- [ ] **Step 2: Jalankan, pastikan gagal.** Run: `php artisan test --filter=DataBermasalahSiswaTest`. Expected: FAIL (route tidak ada).

- [ ] **Step 3: Buat komponen `App\Livewire\DataBermasalahSiswa`** (pola `CocokkanEmisSiswa`: `render(): View` dengan `->layout('layouts.admin', ['header' => 'Data Bermasalah Siswa'])`). `render()` memuat `SiswaMi` dan `SiswaSmp` berstatus `Aktif`, memanggil service, mengambil hasil jenjang terpilih, menyaring `masalah` dengan `$filter` bila terisi (siswa yang tidak punya masalah itu dibuang), dan mengirim ke view: daftar temuan, jumlah siswa, `DataSiswaBermasalah::KODE` untuk dropdown filter. `updatedJenjang()` mereset `$filter`. Tambahkan komentar `// ponytail: tanpa paginasi, hanya siswa bermasalah yang tampil; tambahkan bila ratusan.`

- [ ] **Step 4: Buat view `data-bermasalah-siswa.blade.php`** meniru gaya kartu/tabel `cocokkan-emis-siswa.blade.php`: pilihan jenjang dan filter (`wire:model.live`), ringkasan "N siswa bermasalah", tabel Nama / Kelas / Masalah (label; `peringatan` diberi warna kuning, `masalah` merah) / tautan "Perbaiki", pesan "Tidak ada data bermasalah" bila kosong.

- [ ] **Step 5: Daftarkan route dan sidebar.** Di `routes/web.php`: `Route::get('data-bermasalah', DataBermasalahSiswa::class)->middleware(['auth', 'role:admin'])->name('data-bermasalah.index');` plus `use App\Livewire\DataBermasalahSiswa;`. Di `layouts/admin.blade.php` tambah item `['label' => 'Data bermasalah', 'route' => 'data-bermasalah.index', 'match' => ['data-bermasalah.*'], 'icon' => 'check', 'admin' => true]` setelah item EMIS.

- [ ] **Step 6: Jalankan tes, pastikan lulus.** Run: `php artisan test --filter=DataBermasalahSiswaTest`. Expected: PASS (kecuali `test_link_perbaiki_membawa_nama` yang baru dipakai penuh setelah Task 3; link-nya sudah harus tampil di sini). Lalu Pint untuk dua file PHP baru saja.

### Task 3: Tautan "Perbaiki" mengisi pencarian

**Files:**
- Modify: `app/Livewire/SiswaMiManagement.php:21`, `app/Livewire/SiswaSmpManagement.php:21` (properti `$search`)
- Test: `tests/Feature/DataBermasalahSiswaTest.php`

**Interfaces:**
- Consumes: query string `?search=<nama>` dari tautan Task 2.
- Produces: `SiswaMiManagement` dan `SiswaSmpManagement` mengikat `$search` ke URL (`#[Url]`).

- [ ] **Step 1: Tulis tes yang gagal** `test_halaman_siswa_membaca_search_dari_url`: `Livewire::withQueryParams(['search' => 'Budi Fulan'])->actingAs($admin)->test(SiswaMiManagement::class)->assertSet('search', 'Budi Fulan')`, dan hal sama untuk `SiswaSmpManagement`.

- [ ] **Step 2: Jalankan, pastikan gagal.** Run: `php artisan test --filter=test_halaman_siswa_membaca_search_dari_url`. Expected: FAIL (`search` kosong).

- [ ] **Step 3: Tambahkan `use Livewire\Attributes\Url;` dan `#[Url]` di atas `public string $search = '';`** pada kedua komponen. Jangan jalankan Pint pada dua file ini.

- [ ] **Step 4: Jalankan tes terkait.** Run: `php artisan test --filter='DataBermasalahSiswaTest|DataSiswaBermasalahTest'`. Expected: PASS semua. Cek manual cepat: buka `/data-bermasalah` di preview, klik "Perbaiki", pastikan kolom pencarian halaman siswa terisi nama.
