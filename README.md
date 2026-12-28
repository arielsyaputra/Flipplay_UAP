# FlipPlay — Backend REST API & Frontend

Proyek FlipPlay untuk Praktikum Pemrograman Web (Modul 1–6) dan persiapan Ujian Akhir Praktikum (UAP). FlipPlay adalah platform katalog media (film, series, game, musik) dengan autentikasi JWT, manajemen koleksi pengguna, Creator Studio untuk role `creator`, serta frontend JavaScript murni.

## Teknologi

- **Backend:** Laravel 12, PHP 8.3, MySQL 8.4, `php-open-source-saver/jwt-auth`
- **Frontend:** HTML, CSS, JavaScript murni (`fetch`, `localStorage`, `FormData`)
- **Pengujian API:** Postman Collection (`postman/FlipPlay_Modul5.postman_collection.json`)
- **Pengujian otomatis:** PHPUnit (`tests/Feature/FlipPlayApiTest.php`)

## Struktur Proyek

```text
flipplay-api/
├── app/
│   ├── Http/Controllers/Api/   Auth, User, Collection, Media
│   ├── Http/Middleware/        CheckRole (alias role)
│   ├── Http/Requests/          Register, Login, SaveMedia, AddMediaToCollection
│   ├── Http/Resources/         UserResource, MediaResource
│   └── Models/                 User (JWTSubject), Media
├── bootstrap/app.php           alias middleware role + JSON error API
├── config/auth.php             guard web (session) dan api (jwt)
├── config/cors.php             origin frontend 127.0.0.1:5500 / localhost:5500
├── database/migrations/        users, media, media_user, role, thumbnail_path
├── database/seeders/           DatabaseSeeder, CreatorSeeder
├── routes/api.php              seluruh route /api
├── tests/Feature/FlipPlayApiTest.php
├── frontend/                   Beranda, Login, Register, Creator Studio
├── postman/                    koleksi Postman Modul 5
├── API.md                      dokumentasi endpoint
├── PANDUAN_PENGUJIAN.md        skenario pengujian manual
└── CHECKLIST_RUBRIK.md         checklist kesesuaian rubrik
```

## Fitur

1. **JWT Authentication** — register, login, me, logout. Logout memasukkan token ke blacklist (JWT tidak dapat dipakai ulang).
2. **Middleware & RBAC** — route publik dan protected dipisah dengan `auth:api`; role `user` (default) dan `creator`; middleware `role:creator`; `401` untuk belum login/token tidak valid dan `403` untuk role tidak sesuai.
3. **Katalog Media** — publik dapat melihat daftar dan detail media (`GET /api/media`, `GET /api/media/{media}`).
4. **Koleksi Pengguna** — pengguna dapat melihat, menambah, dan menghapus media pada koleksinya sendiri.
5. **Creator Studio** — CRUD media khusus role `creator` (`/api/creator/media`) dengan upload thumbnail (JPG/JPEG/PNG/WEBP, maks 10 MB) yang disimpan di `storage/app/public/media/thumbnails/` dan URL publik dikembalikan di `thumbnail_url`.
6. **Frontend** — Beranda (katalog dengan pagination), Login, Register, dan Creator Studio (tambah/edit/hapus konten, upload thumbnail, validasi per field, penanganan 401). Menu Creator Studio hanya tampil untuk role `creator`.
7. **Keamanan konfigurasi** — kredensial database dan `JWT_SECRET` disimpan di `.env` (tidak ditulis di source code, tidak di-commit).
8. **Postman Collection** — seluruh endpoint dapat diuji dengan koleksi di folder `postman/`.

## Akun Demo (Seeder)

| Role | Email | Password |
|---|---|---|
| user | `alif@example.test` | `demo12345` |
| user | `nisrina@example.test` | `demo12345` |
| creator | `creator@flipplay.test` | `creator12345` |

## Prasyarat

- PHP >= 8.2 dengan ekstensi `pdo_mysql`, `zip`, `mbstring`, `openssl`, `fileinfo`
- Composer
- MySQL (Laragon/XAMPP) berjalan di `127.0.0.1:3306`, user `root` tanpa password (default Laragon)
- Python 3 atau Live Server VS Code untuk menyajikan frontend
- Postman (opsional, untuk pengujian API)

## Instalasi

Jika project Laravel belum ada (clone baru):

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Untuk project yang sudah disiapkan ini, dependency sudah terpasang dan `.env` sudah berisi `APP_KEY` serta `JWT_SECRET` lokal. Buat database lalu jalankan migration:

```sql
CREATE DATABASE flipplay_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan config:clear
php artisan migrate --seed
php artisan storage:link
```

Isi `.env` penting:

```dotenv
APP_NAME=FlipPlay
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=flipplay_db
DB_USERNAME=root
DB_PASSWORD=
JWT_BLACKLIST_ENABLED=true
```

Guard `api` pada `config/auth.php`:

```php
'api' => [
    'driver' => 'jwt',
    'provider' => 'users',
],
```

CORS pada `config/cors.php` mengizinkan `http://127.0.0.1:5500` dan `http://localhost:5500`.

## Cara Menjalankan

1. Pastikan MySQL berjalan (Laragon) dan database `flipplay_db` ada.
2. Jalankan backend dari folder project:

```bash
php artisan serve
```

Backend berjalan di `http://127.0.0.1:8000`.

3. Jalankan frontend dari folder `frontend` di terminal lain:

```bash
python -m http.server 5500 --bind 127.0.0.1
```

Buka `http://127.0.0.1:5500` di browser. Alternatif: buka folder `frontend` di VS Code dan jalankan `index.html` dengan Live Server. Jangan membuka halaman dengan `file://`.

## Cara Penggunaan

1. **Beranda** — katalog media dimuat dari `GET /api/media`.
2. **Daftar** — membuat akun baru (role otomatis `user`).
3. **Login** — token dan role disimpan di `localStorage`; menu Creator Studio hanya muncul untuk creator.
4. **Creator Studio** — login dengan `creator@flipplay.test`, lalu tambah/edit/hapus konten dan upload thumbnail. Coba kosongkan judul untuk melihat validasi per field.
5. **Logout** — token diblacklist di server dan dihapus di browser.
6. **Pengujian API** — import `postman/FlipPlay_Modul5.postman_collection.json` ke Postman, pastikan `base_url` = `http://127.0.0.1:8000`, lalu jalankan request login user/creator untuk mengisi token otomatis. Pada request **13 - Creator membuat konten + thumbnail**, pilih file `postman/sample-thumbnail.png` (atau gambar lain JPG/JPEG/PNG/WEBP maks 10 MB) pada key `thumbnail`.

Untuk menjalankan seluruh koleksi dari terminal (Newman, Postman CLI runner) dari folder project:

```bash
newman run postman/FlipPlay_Modul5.postman_collection.json
```

Hasil: 25 request, 32 assertion, 0 gagal.

## Daftar Endpoint

### Publik

| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/auth/register` | Registrasi pengguna (role otomatis `user`) |
| POST | `/api/auth/login` | Login dan memperoleh JWT |
| GET | `/api/media` | Katalog media |
| GET | `/api/media/{media}` | Detail media |

### Protected (Bearer Token)

| Method | Endpoint | Hak akses |
|---|---|---|
| GET | `/api/auth/me` | user, creator |
| POST | `/api/auth/logout` | user, creator |
| GET | `/api/users/{user}` | pemilik akun atau creator |
| GET/POST | `/api/users/{user}/collection` | pemilik koleksi atau creator |
| DELETE | `/api/users/{user}/collection/{media}` | pemilik koleksi atau creator |
| GET | `/api/users` | creator |
| GET/POST/PUT/PATCH/DELETE | `/api/creator/media` | creator |

## Pengujian Otomatis

`phpunit.xml` sudah memakai SQLite in-memory sehingga database utama tidak tersentuh:

```bash
php artisan test --filter=FlipPlayApiTest
```

Hasil: 8 test lulus (34 assertion).

## Fitur yang Belum Selesai / Catatan Pasca-UAP

- Fitur Development Challenge UAP belum diimplementasikan karena paket soal diberikan saat UAP berlangsung. Bagian ini akan diperbarui setelah fitur challenge dikerjakan.
- Belum ada halaman frontend untuk fitur koleksi pengguna dan daftar seluruh pengguna (role creator); endpoint backend sudah tersedia dan dapat diuji lewat Postman.
- Frontend belum memakai build tool (Vite); konfigurasi API memakai `frontend/config.js`.

## Keamanan

- Jangan meng-commit `.env`, `APP_KEY`, `JWT_SECRET`, atau password database ke repository publik.
- `.env.example` hanya berisi contoh variabel tanpa secret.
