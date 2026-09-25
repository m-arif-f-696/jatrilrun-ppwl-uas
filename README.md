# Jatrilrun

Dokumentasi singkat untuk aplikasi web berbasis Laravel dengan REST API, autentikasi Sanctum, Blade, Alpine.js, dan Axios.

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
