# Ruang Magang — Portal Rekrutmen Magang PT INKA (Persero)

Portal resmi pengelolaan pendaftaran dan seleksi program magang PT INKA (Persero) berbasis Laravel 10, PostgreSQL 16 (schema `recruitment`), Blade, dan Tailwind CSS.

## Fitur Utama

### Portal Publik
- **Beranda (`/`) & Katalog Posisi (`/posisi`)**: Menampilkan lowongan `published` langsung dari database PostgreSQL dengan pencarian kata kunci, filter unit kerja, dan filter status pendaftaran.
- **Detail Posisi (`/posisi/{slug}`)**: Menampilkan deskripsi, persyaratan, dokumen wajib, periode, kuota, dan status lamaran pelamar yang sedang login.
- **Alur Seleksi (`/alur-seleksi`)**: Ringkasan tahapan seleksi, dokumen wajib aktif, dan daftar unit kerja langsung dari database.

### Ruang Kerja Pelamar
- **Dashboard (`/dashboard`)**: KPI profil & status lamaran, progres tracker 5 tahap, ringkasan profil, dan rekomendasi lowongan terbuka.
- **Profil & Pendidikan (`/profil`)**: Pengelolaan nama, nomor telepon, serta riwayat pendidikan (termasuk tambah institusi baru) yang otomatis tersinkron ke draf lamaran.
- **Lamaran (`/posisi/{slug}/lamar`, `/lamaran`, `/lamaran/{id}`)**: Draf lamaran dengan optimistic locking (`lock_version`), unggah PDF maks. 5 MB per jenis dokumen, perbaikan saat diminta revisi SDM, pengiriman dengan nomor referensi `APP-XXXXXXXX`, pelacakan progres, dan penarikan lamaran.

### Ruang Kerja Staf (`/staf`)
- **Admin / HR**:
  - Menyaring berkas administrasi, meminta revisi ke pelamar (`needs_revision`), atau meneruskan kandidat ke Manager & Senior Manager unit.
  - Memantau seluruh tahapan lamaran dengan filter tahap, unit kerja, dan pencarian.
  - Memublikasikan keputusan akhir Senior Manager beserta pesan resmi ke pelamar.
  - Memproses, menerbitkan lowongan, atau menolak permintaan kebutuhan magang dari Manager.
  - Mengelola akun & penugasan staf internal (`/staf/pengguna`).
- **Manager Unit**:
  - Menilai kandidat lolos administrasi pada unitnya, menambahkan catatan internal, dan meneruskan rekomendasi ke Senior Manager.
  - Mengajukan permintaan kebutuhan magang baru ke HR / SDM (`/staf/permintaan/create`).
- **Senior Manager (SM) Unit**:
  - Meninjau rekomendasi Manager, memeriksa kuota unit, dan menetapkan keputusan approval akhir (`accepted` / `rejected`).

## Setup & Database

Jalankan layanan Docker Compose:

```sh
docker compose up -d
```

Reset bersih & migrasi + seeder awal:

```sh
docker compose exec -T postgres psql -U internship -d internship_portal -c "DROP SCHEMA IF EXISTS recruitment CASCADE;"
docker compose exec -T app php artisan migrate:fresh --seed --force
```

Build aset frontend:

```sh
npm run build
```

## Akun Awal (Seeder)

Semua akun awal dari `PortalSeeder` menggunakan kata sandi awal `Inka@2026` (segera ubah di lingkungan produksi):

- **Admin / HR (2 akun)**: `admin1` (`admin1@inka.co.id`), `admin2` (`admin2@inka.co.id`)
- **Manager Unit (2 per unit)**:
  - Teknologi Informasi: `manager.it1`, `manager.it2`
  - Engineering: `manager.eng1`, `manager.eng2`
  - Keuangan: `manager.fin1`, `manager.fin2`
- **Senior Manager Unit (2 per unit)**:
  - Teknologi Informasi: `sm.it1`, `sm.it2`
  - Engineering: `sm.eng1`, `sm.eng2`
  - Keuangan: `sm.fin1`, `sm.fin2`
- **Pelamar (3 akun)**: `pelamar1` (`ahmad.fauzi@pelamar.inka.co.id`), `pelamar2` (`nadia.putri@pelamar.inka.co.id`), `pelamar3` (`dimas.pratama@pelamar.inka.co.id`)
