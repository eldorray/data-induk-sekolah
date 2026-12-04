# Desain Halaman Data Bermasalah (Siswa MI/SMP)

Tanggal: 4 Desember 2026
Status: Menunggu persetujuan

## Tujuan

Admin ingin tahu siswa mana yang datanya bermasalah sebelum diajukan atau dicek di Verval PD: NISN/NIK kosong, formatnya salah, ganda, atau tidak cocok dengan tanggal lahir. Halaman ini menampilkan daftar itu supaya bisa diperbaiki satu per satu.

Latar belakang: awalnya diminta tombol "sync ke Verval PD" dengan login langsung dari app. Itu ditolak karena Verval PD memakai SSO dengan kode OTP, tidak ada API resmi, dan kata sandi akun resmi harus lewat server (lihat percakapan). Keputusan: mulai dari pengecekan internal.

## Tujuan / Bukan Tujuan

Tujuan:
- Menemukan siswa aktif MI dan SMP dengan masalah NISN/NIK/tanggal lahir.
- Tiap baris punya tautan untuk memperbaikinya di halaman siswa yang sudah ada.

Bukan tujuan (sengaja ditunda):
- Mengakses atau login ke Verval PD, dan mengunggah/membandingkan file Verval PD (menyusul bila contoh file sudah ada, memakai pola `EmisSiswaSync`).
- Memperbaiki data otomatis. Halaman ini hanya membaca.
- Ekspor, paginasi, simpan riwayat hasil cek.

Anti-tujuan: halaman yang menandai siswa bermasalah padahal datanya benar (terlalu banyak peringatan palsu) sehingga diabaikan admin.

## Perilaku

Route baru `data-bermasalah` (nama `data-bermasalah.index`), hanya admin (`auth` + `role:admin`), item baru di sidebar dekat "Cocokkan dengan EMIS".

Pemeriksaan hanya untuk siswa berstatus `Aktif`, per jenjang (pilihan MI / SMP):

| Masalah | Aturan | Tingkat |
|---|---|---|
| NISN kosong | kosong / hanya spasi | Masalah |
| NISN salah format | bukan tepat 10 digit angka | Masalah |
| NIK kosong | kosong / hanya spasi | Masalah |
| NIK salah format | bukan tepat 16 digit angka | Masalah |
| NISN ganda | nilai sama dipakai siswa aktif lain, di MI maupun SMP | Masalah |
| NIK ganda | sama seperti NISN ganda | Masalah |
| Tanggal lahir kosong | `tanggal_lahir` null | Masalah |
| Tanggal lahir tidak cocok NIK | digit 7-12 NIK (DDMMYY; DD dikurangi 40 untuk perempuan) tidak sama dengan tanggal lahir siswa. Hanya dicek bila NIK sudah 16 digit dan tanggal lahir ada | Peringatan |

Tampilan: ringkasan jumlah siswa bermasalah, filter jenis masalah, tabel (nama, kelas, daftar masalah sebagai label, tautan "Perbaiki" ke halaman siswa jenjang itu dengan pencarian nama). Siswa tanpa masalah tidak ditampilkan. Bila tidak ada masalah, tampil pesan "Tidak ada data bermasalah".

## Struktur

- `App\Services\DataSiswaBermasalah`: satu method yang menerima kumpulan siswa aktif MI dan SMP lalu mengembalikan daftar masalah per siswa. Tanpa akses database di dalam aturan supaya mudah diuji.
- `App\Livewire\DataBermasalahSiswa`: pilih jenjang, filter, render. Ikut pola `CocokkanEmisSiswa` (layout `layouts.admin`).
- View `resources/views/livewire/data-bermasalah-siswa.blade.php`, memakai gaya kartu/tabel halaman EMIS.

## Pendekatan yang dipertimbangkan

1. **Login langsung ke Verval PD dari app** — ditolak: OTP tiap login, tanpa API resmi, rapuh, kata sandi akun resmi lewat server.
2. **Cek internal (dipilih oleh pemilik)** — tanpa ketergantungan ke pihak luar, bisa dipakai hari ini.
3. **Cek internal + unggah file Verval PD** — menyusul sebagai tambahan di halaman yang sama bila contoh file tersedia.

## Dibiarkan ke pembangun

- Teks label dan warna label, urutan kolom.
- Cara tautan "Perbaiki" mengisi pencarian (sesuai properti pencarian halaman siswa yang ada).
- Tanpa paginasi karena hanya siswa bermasalah yang ditampilkan: batas ini dicatat di komentar `ponytail:`; tambahkan paginasi bila daftarnya ratusan.

## Pengujian

- Uji service: tiap aturan di tabel di atas (kasus bermasalah dan kasus aman), termasuk NIK perempuan (DD + 40) dan duplikat lintas MI/SMP.
- Uji halaman: admin bisa membuka dan melihat siswa bermasalah; pengguna non-admin ditolak.
