# Jatrilrun

Dokumentasi singkat untuk aplikasi web berbasis Laravel dengan REST API, autentikasi Sanctum, Blade, Alpine.js, dan Axios.

## Deskripsi domain

Jatrilrun adalah platform pendaftaran dan pengelolaan event lari (trail run). Tiga peran utama:

- **Runner**: mendaftar akun, melengkapi profil, memilih event dan kategori lari, membayar, mendapat tiket QR, dan melihat hasil lomba.
- **Admin event**: mengelola event, kategori, rute, checkpoint, peserta, check-in, dan hasil lomba.
- **Super admin**: mengelola organizer, admin, dan data master seperti tipe kategori.

Halaman publik menampilkan daftar event, detail event, galeri, hasil lomba, dan form kontak.

## Tech stack

- **Backend:** PHP 8.3 dan Laravel 13.
- **API:** REST API Laravel pada prefix `/api`.
- **Autentikasi:** Laravel Sanctum 4 dengan autentikasi stateful berbasis session cookie. Sanctum juga menyediakan dukungan personal access token bila dibutuhkan oleh client non-browser.
- **Session:** driver `database` secara default, dengan cookie `HTTP-only` aktif secara default.
- **Frontend:** Blade template dan Alpine.js 3.
- **Asset bundling:** Vite 8 dengan Laravel Vite Plugin.
- **CSS:** Tailwind CSS 4.
- **Dokumentasi API:** L5-Swagger; UI tersedia di `/api/documentation` ketika aplikasi berjalan.

## Prasyarat

- PHP 8.3 atau lebih baru
- Composer
- Node.js dan npm
- Database yang didukung Laravel

## Instalasi dan menjalankan aplikasi

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

Untuk pengembangan dengan watcher frontend, gunakan terminal terpisah:

```bash
npm run dev
```

Atau gunakan script gabungan yang tersedia di `composer.json`:

```bash
composer run dev
```

Konfigurasi penting di `.env`:

```dotenv
APP_URL=http://localhost:8000
SESSION_DRIVER=database
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

Jika frontend dan backend berjalan pada subdomain berbeda, atur juga `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN`, dan konfigurasi CORS sesuai domain frontend. Domain frontend harus terdaftar sebagai stateful agar cookie session dipakai oleh Sanctum.

## Struktur utama

```text
app/                 Kode aplikasi PHP
bootstrap/app.php    Registrasi routing dan middleware aplikasi
config/              Konfigurasi Laravel dan Sanctum
database/            Migration, factory, dan seeder
resources/views/     Blade template
resources/js/        Entry point Alpine.js dan Axios
resources/css/       Entry point Tailwind CSS
routes/api.php       Route REST API
routes/web.php       Route halaman web
storage/api-docs/    File spesifikasi OpenAPI
```

## Mekanisme autentikasi Sanctum berbasis cookie

Pada aplikasi first-party berbasis Blade, browser tidak perlu menerima atau menyimpan bearer token di JavaScript. Alurnya adalah:

1. Frontend memanggil `GET /sanctum/csrf-cookie`.
2. Laravel mengirim cookie `XSRF-TOKEN` dan cookie session.
3. User melakukan login melalui endpoint login aplikasi.
4. Laravel menyimpan identitas user di session dan mengirim session cookie.
5. Request berikutnya menyertakan cookie secara otomatis. Middleware `auth:sanctum` membaca session tersebut.
6. Untuk request yang mengubah data (`POST`, `PUT`, `PATCH`, atau `DELETE`), client mengirim nilai CSRF pada header `X-XSRF-TOKEN`.

Cookie session dikonfigurasi `HTTP-only`, sehingga tidak dapat dibaca oleh JavaScript. Ini memang diharapkan: Axios cukup mengirim cookie dengan `withCredentials: true`. Cookie `XSRF-TOKEN` bukan secret session dan dapat dibaca oleh Axios untuk dibuat menjadi header CSRF.

## Menyiapkan Axios

Axios belum menjadi dependency pada kondisi repository saat ini. Pasang terlebih dahulu:

```bash
npm install axios
```

Contoh konfigurasi `resources/js/app.js`:

```js
import Alpine from "alpinejs";
import axios from "axios";

window.Alpine = Alpine;
window.axios = axios;

axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;
axios.defaults.xsrfCookieName = "XSRF-TOKEN";
axios.defaults.xsrfHeaderName = "X-XSRF-TOKEN";
axios.defaults.headers.common.Accept = "application/json";

Alpine.start();
```

Untuk versi Axios yang tidak mendukung `withXSRFToken`, gunakan meta tag CSRF dari Blade dan set header secara eksplisit:

```blade
<meta name="csrf-token" content="{{ csrf_token() }}">
```

```js
const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    ?.getAttribute("content");

if (csrfToken) {
    axios.defaults.headers.common["X-CSRF-TOKEN"] = csrfToken;
}
```

Meta tag tersebut sebaiknya diletakkan di `<head>` layout Blade utama. Untuk request lintas origin, `withCredentials: true` tetap wajib agar cookie dapat dikirim.

## Contoh request dari frontend

### Inisialisasi CSRF sebelum login

```js
await axios.get("/sanctum/csrf-cookie");

await axios.post("/login", {
    email: "user@example.com",
    password: "password",
});
```

### Mengakses endpoint yang dilindungi

```js
const { data: user } = await axios.get("/api/user");
console.log(user);
```

### Request mutasi data

```js
await axios.post("/api/events", {
    name: "Demo event",
});
```

Jika API dan halaman Blade berada pada host yang sama, URL relatif seperti `/api/user` adalah pilihan yang paling sederhana. Jika berbeda host, gunakan `baseURL` pada Axios dan pastikan CORS mengizinkan origin frontend, credentials, serta header `X-XSRF-TOKEN`.

## Contoh penggunaan dengan Alpine.js

```html
<div
    x-data="{ user: null, loading: false }"
    x-init="
	loading = true;
	axios.get('/api/user')
		.then(response => user = response.data)
		.finally(() => loading = false)
"
>
    <span x-show="loading">Memuat...</span>
    <span x-show="!loading && user" x-text="user.name"></span>
</div>
```

Untuk kode yang lebih besar, pindahkan request ke modul JavaScript khusus agar komponen Alpine tetap fokus pada state dan interaksi UI.

## Penanganan error request

```js
try {
    const response = await axios.get("/api/user");
    console.log(response.data);
} catch (error) {
    if (error.response?.status === 401) {
        // User belum login atau session sudah kedaluwarsa.
    } else if (error.response?.status === 419) {
        // CSRF token tidak ada atau sudah tidak valid.
    } else {
        console.error(error);
    }
}
```

## Dokumentasi OpenAPI

Jalankan aplikasi, lalu buka:

```text
http://localhost:8000/api/documentation
```

Spesifikasi API tersimpan di `storage/api-docs/`. Pastikan endpoint baru juga didokumentasikan dengan anotasi atau konfigurasi OpenAPI yang digunakan project.

## Aturan branch dan push ke GitHub

Repository menggunakan alur branch berikut:

| Branch                 | Fungsi                                               | Sumber perubahan                              |
| ---------------------- | ---------------------------------------------------- | --------------------------------------------- |
| `main`                 | Production dan kode yang siap dirilis                | Hanya dari `dev` melalui pull request release |
| `dev`                  | Integrasi development dan testing sebelum production | Pull request dari branch kerja                |
| `feature/{nama-fitur}` | Pengembangan fitur baru                              | Dibuat dari `dev`                             |
| `hotfix/{nama-bug}`    | Perbaikan bug yang ditemukan saat development        | Dibuat dari `dev`                             |

Gunakan nama branch yang singkat, lowercase, dan menggunakan tanda hubung. Contoh:

```text
feature/event-registration
feature/user-profile
hotfix/invalid-csrf-response
hotfix/event-date-validation
```

### Alur kerja fitur atau hotfix

1. Pastikan branch lokal sudah terbaru.

    ```bash
    git switch dev
    git pull origin dev
    ```

2. Buat branch kerja dari `dev`.

    ```bash
    git switch -c feature/nama-fitur
    # atau
    git switch -c hotfix/nama-bug
    ```

3. Kerjakan perubahan secara terfokus. Commit hanya perubahan yang berkaitan dengan fitur atau bug tersebut.

    ```bash
    git add .
    git commit -m "feat: add event registration"
    ```

4. Push branch kerja ke GitHub.

    ```bash
    git push -u origin feature/nama-fitur
    ```

5. Buat pull request dari branch kerja menuju `dev`. Pull request harus menjelaskan perubahan, cara pengujian, dan dampak yang mungkin muncul.

6. Setelah review disetujui dan pemeriksaan CI lulus, lakukan merge ke `dev`. Hapus branch kerja setelah merge selesai.

### Release ke production

1. Pastikan seluruh perubahan di `dev` sudah diuji.
2. Buat pull request dari `dev` menuju `main`.
3. Pastikan review release dan seluruh pemeriksaan CI lulus.
4. Merge ke `main` setelah disetujui.
5. Deploy `main` ke production dan buat tag versi bila diperlukan.

### Peraturan wajib

- Jangan melakukan push langsung ke `main` atau `dev`.
- Semua perubahan masuk melalui pull request.
- `main` harus selalu dalam kondisi siap production.
- `dev` digunakan untuk integrasi, bukan untuk pekerjaan fitur langsung.
- Jangan menggabungkan branch kerja langsung ke `main`.
- Jangan melakukan force push pada `main` atau `dev`.
- Sebelum membuat pull request, jalankan test yang relevan dan pastikan tidak ada perubahan yang tidak terkait.
- Setelah branch digabung, hapus branch kerja lokal dan remote bila sudah tidak diperlukan.

### Format commit yang disarankan

Gunakan prefix singkat agar tujuan commit mudah dikenali:

```text
feat: menambahkan endpoint event
fix: memperbaiki validasi tanggal event
refactor: merapikan service autentikasi
docs: memperbarui dokumentasi API
test: menambahkan test untuk login
chore: memperbarui dependency
```

## Pengujian

```bash
php artisan test
```

## Catatan keamanan

- Jangan menonaktifkan `SESSION_HTTP_ONLY` untuk membaca session cookie dari JavaScript.
- Jangan menyimpan password atau session cookie di `localStorage`.
- Selalu gunakan HTTPS di production dan aktifkan secure cookie.
- Validasi dan otorisasi setiap endpoint yang mengubah data.
- Jangan menganggap status `401` sebagai masalah CSRF; `401` berarti autentikasi tidak valid, sedangkan `419` umumnya berarti token CSRF tidak valid.

## Akun admin contoh

Dibuat oleh seeder (`php artisan migrate:fresh --seed`). Password semua akun: `password`.

| Peran       | Email                   |
| ----------- | ----------------------- |
| Super admin | `superadmin@example.com` |
| Admin event | `admin@example.com`     |
| Runner      | `runner@example.com`    |

Ganti password akun ini sebelum aplikasi dipakai di luar demo.

## Daftar endpoint API

Semua endpoint berada di bawah prefix `/api`. Endpoint bertanda 🔒 butuh login (`auth:sanctum`). Dokumentasi lengkap ada di `/api/documentation`.

| Grup | Endpoint utama |
| ---- | -------------- |
| Auth | `POST /auth/signup`, `POST /auth/signin`, `POST /auth/signout` 🔒, `GET /auth/session` 🔒, `POST /auth/forgot-password`, `POST /auth/reset-password` |
| Profil | `GET/POST/PATCH /profiles/me` 🔒, `GET /profiles/{id}` 🔒 |
| Event | `GET /events`, `GET /events/schedule`, `GET /events/{slug}`, `GET /events/{slug}/runners`, `GET /events/{slug}/results`, `POST /events` 🔒, `PUT/DELETE /events/{id}` 🔒, `PATCH /events/{id}/publish` 🔒, `PATCH /events/{id}/cancel` 🔒 |
| Kategori | `GET /categories/{id}`, `GET /categories/{id}/gpx`, `POST/PUT/DELETE /categories` 🔒, `GET /categories-type`, `POST/PATCH/DELETE /categories-type` 🔒 |
| Organizer | `GET /organizers`, `GET /organizers/{id}`, `POST/PATCH/DELETE /organizers` 🔒 |
| Admin | `GET/POST /admin` 🔒, `GET/PATCH /admin/{id}` 🔒 |
| Registrasi | `GET/POST /registrations` 🔒, `GET/PATCH /registrations/{id}` 🔒, `POST /registrations/{id}/check-in` 🔒, `GET /registrations/{id}/ticket` 🔒, `POST /registrations/{id}/cancel` 🔒 |
| Transaksi | `GET /transactions` 🔒, `POST /transactions/{id}/pay` 🔒, `PATCH /transactions/{id}/approve` 🔒, `PATCH /transactions/{id}/reject` 🔒 |
| Refund | `GET/POST /refund-requests` 🔒, `PATCH /refund-requests/{id}` 🔒 |
| Notifikasi | `GET /notifications` 🔒, `PATCH /notifications/{id}/read` 🔒 |
| Dashboard | `GET /dashboard/admin/stats` 🔒, `GET /dashboard/superadmin/stats` 🔒, `GET /dashboard/runner/stats` 🔒 |
| Media | `POST /media/upload` 🔒 (dibatasi rate limit `uploads`) |

Rate limit memakai `RateLimiter` Laravel (lihat `app/Providers/AppServiceProvider.php`). Jika batas terlewati, API membalas HTTP `429`.

## ERD

Diagram di bawah menampilkan tabel utama beserta relasinya (primary key dan foreign key saja). Detail kolom ada di folder `database/migrations/`.

```mermaid
erDiagram
    users ||--o| runners : "punya profil"
    runners ||--o{ emergency_contacts : "punya"
    users ||--o{ accounts : "punya"
    users ||--o{ device_tokens : "punya"
    users ||--o{ notifications : "menerima"
    notifications ||--o{ notification_deliveries : "dikirim lewat"

    organizers ||--o{ events : "menyelenggarakan"
    organizers ||--o{ organizer_admins : "punya"
    users ||--o{ organizer_admins : "menjadi"
    events ||--o{ event_admins : "punya"
    users ||--o{ event_admins : "menjadi"

    events ||--o{ categories : "punya"
    category_types ||--o{ categories : "jenis"
    events ||--o{ mandatory_gears : "mewajibkan"
    categories ||--o{ mandatory_gears : "mewajibkan"
    categories ||--o{ route_profiles : "punya rute"
    route_profiles ||--o{ checkpoints : "punya"
    events ||--o| galleries : "punya"
    galleries ||--o{ gallery_images : "berisi"

    users ||--o{ registrations : "mendaftar (runner_id)"
    events ||--o{ registrations : "dituju"
    categories ||--o{ registrations : "dipilih"
    registrations ||--o{ tickets : "menghasilkan"
    registrations ||--o{ transactions : "dibayar lewat"
    registrations ||--o{ refund_requests : "diajukan"
    registrations ||--o{ race_results : "menghasilkan"
    registrations ||--o{ registration_logs : "dicatat"
    registrations ||--o{ category_change_requests : "mengajukan"
    refund_requests ||--o{ transactions : "refund"
    category_change_requests ||--o{ transactions : "biaya pindah"
    categories ||--o{ category_change_requests : "dari / ke"

    users {
        uuid id PK
        string role
    }
    runners {
        uuid id PK, FK
    }
    organizers {
        uuid id PK
    }
    events {
        uuid id PK
        uuid organizer_id FK
        uuid created_by FK
    }
    categories {
        uuid id PK
        uuid event_id FK
        uuid category_type_id FK
    }
    registrations {
        uuid id PK
        uuid runner_id FK
        uuid event_id FK
        uuid category_id FK
    }
    tickets {
        uuid id PK
        uuid registration_id FK
        uuid checked_by FK
    }
    transactions {
        uuid id PK
        uuid registration_id FK
        uuid refund_request_id FK
        uuid category_change_request_id FK
    }
    contact_messages {
        uuid id PK
    }
```

Tabel `contact_messages` berdiri sendiri (tidak punya foreign key). Tabel bawaan Laravel (`sessions`, `cache`, `jobs`, `failed_jobs`, `personal_access_tokens`) tidak digambar.

## Deployment dengan Docker Compose

`docker-compose.yml` menjalankan tiga service:

| Service | Image / Dockerfile | Peran |
| ------- | ------------------ | ----- |
| `app`   | `Dockerfile` (Nginx + PHP-FPM) | Melayani web dan API di port 8080 |
| `queue` | `Dockerfile.worker` (`APP_ROLE=worker`) | Menjalankan `php artisan queue:work` untuk memproses job |
| `db`    | `mysql:8.4` | Database; datanya disimpan di volume `db_data` |

Service `app` dan `queue` memakai volume `app_storage` yang sama untuk folder `storage`. Jika container `queue` mati, web tetap jalan, tetapi job (misalnya notifikasi) menumpuk di tabel `jobs` sampai worker hidup lagi.

### Langkah deploy

```bash
git clone <url-repository> && cd <folder-repository>

# 1. Siapkan .env untuk Docker
cp .env.docker.example .env
#    isi DB_PASSWORD dan DB_ROOT_PASSWORD, lalu isi APP_URL dengan IP server

# 2. Buat APP_KEY, lalu tempel hasilnya ke APP_KEY di .env
docker compose build
docker compose run --rm app php artisan key:generate --show

# 3. Jalankan semua service
docker compose up -d

# 4. Siapkan database dan storage (sekali saat pertama deploy)
docker compose exec app php artisan migrate --force --seed
docker compose exec app php artisan storage:link

# 5. Cek status
docker compose ps
```

Aplikasi bisa dibuka di `http://IP-SERVER:8080`.

### Perintah berguna

```bash
docker compose logs -f queue                 # lihat log worker
docker compose exec app php artisan queue:failed
docker compose exec app php artisan queue:retry all
docker compose down                          # hentikan (data tetap aman di volume)
```

Catatan production: `APP_ENV=production`, `APP_DEBUG=false`, `QUEUE_CONNECTION=database`, dan `CACHE_STORE=database`. Jangan commit file `.env`.

## Video UAS

- Video demo kelompok: <link>
- Video bedah kode <Nama Anggota 1>: <link>
- Video bedah kode <Nama Anggota 2>: <link>

## Pembagian Kerja

| Anggota | NIM | Fitur yang dikerjakan | File utama |
| ------- | --- | --------------------- | ---------- |
|         |     |                       |            |
