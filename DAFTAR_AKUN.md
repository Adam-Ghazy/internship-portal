# Daftar Akun Login (Seeder)

Daftar akun bawaan dari `database/seeders/PortalSeeder.php` untuk Portal Rekrutmen Magang PT INKA (Persero).

- **URL Login:** `/login`
- **Metode Login:** Bisa menggunakan **Username** atau **Email**
- **Password Default (Semua Akun):** `Inka@2026`

> **Catatan:** Segera ganti password bawaan di lingkungan produksi. Jika database belum berisi akun di bawah ini, jalankan `php artisan db:seed` (atau `php artisan migrate:fresh --seed`).

---

## 1. Admin / HR (Seluruh Unit)

| Username | Email | Nama | Role | Password |
| :--- | :--- | :--- | :--- | :--- |
| `admin1` | `admin1@inka.co.id` | Rina Kusuma | Admin / HR | `Inka@2026` |
| `admin2` | `admin2@inka.co.id` | Hendra Wijaya | Admin / HR | `Inka@2026` |

## 2. Manager Unit

| Username | Email | Nama | Unit | Password |
| :--- | :--- | :--- | :--- | :--- |
| `manager.it1` | `manager.it1@inka.co.id` | Budi Santoso | Teknologi Informasi (`IT`) | `Inka@2026` |
| `manager.it2` | `manager.it2@inka.co.id` | Dewi Lestari | Teknologi Informasi (`IT`) | `Inka@2026` |
| `manager.eng1` | `manager.eng1@inka.co.id` | Agus Prasetyo | Engineering (`ENG`) | `Inka@2026` |
| `manager.eng2` | `manager.eng2@inka.co.id` | Fajar Nugroho | Engineering (`ENG`) | `Inka@2026` |
| `manager.fin1` | `manager.fin1@inka.co.id` | Siti Rahmawati | Keuangan (`FIN`) | `Inka@2026` |
| `manager.fin2` | `manager.fin2@inka.co.id` | Dian Purnama | Keuangan (`FIN`) | `Inka@2026` |

## 3. Senior Manager (SM) Unit

| Username | Email | Nama | Unit | Password |
| :--- | :--- | :--- | :--- | :--- |
| `sm.it1` | `sm.it1@inka.co.id` | Irwan Setiawan | Teknologi Informasi (`IT`) | `Inka@2026` |
| `sm.it2` | `sm.it2@inka.co.id` | Ratna Wulandari | Teknologi Informasi (`IT`) | `Inka@2026` |
| `sm.eng1` | `sm.eng1@inka.co.id` | Bambang Suryadi | Engineering (`ENG`) | `Inka@2026` |
| `sm.eng2` | `sm.eng2@inka.co.id` | Eko Wibowo | Engineering (`ENG`) | `Inka@2026` |
| `sm.fin1` | `sm.fin1@inka.co.id` | Tri Wahyuni | Keuangan (`FIN`) | `Inka@2026` |
| `sm.fin2` | `sm.fin2@inka.co.id` | Yusuf Hidayat | Keuangan (`FIN`) | `Inka@2026` |

## 4. Pelamar

| Username | Email | Nama | Password |
| :--- | :--- | :--- | :--- |
| `pelamar1` | `ahmad.fauzi@pelamar.inka.co.id` | Ahmad Fauzi | `Inka@2026` |
| `pelamar2` | `nadia.putri@pelamar.inka.co.id` | Nadia Putri | `Inka@2026` |
| `pelamar3` | `dimas.pratama@pelamar.inka.co.id` | Dimas Pratama | `Inka@2026` |
