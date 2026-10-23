# Jatrilrun — Frontend Project Context

## 1. Project Overview

Jatrilrun adalah aplikasi web untuk manajemen event trail running dan tiket. Aplikasi ini bertujuan memfasilitasi proses registrasi peserta, pengelolaan event, pembayaran, tiket, dan kebutuhan operasional terkait.

Fokus pengerjaan saat ini adalah frontend, terutama halaman dan komponen runner.

## 2. Technology Stack

- PHP 8.3
- Laravel 13
- Laravel Blade
- REST API dengan prefix `/api`
- Laravel Sanctum 4
- Vite 8 dan Laravel Vite Plugin
- Tailwind CSS 4
- Alpine.js 3
- Axios
- Phosphor Icons Web
- L5-Swagger untuk dokumentasi API

Gunakan teknologi dan pola yang sudah tersedia dalam repository. Jangan mengubah framework, menambahkan dependensi, atau mengganti arsitektur tanpa kebutuhan yang jelas.

## 3. Frontend Architecture

Frontend menggunakan Blade untuk struktur halaman, Tailwind CSS untuk styling, dan Alpine.js untuk interaksi ringan.

Axios digunakan untuk komunikasi HTTP dengan backend. Periksa utilitas API yang sudah ada sebelum membuat konfigurasi atau mekanisme request baru.

File JavaScript yang teridentifikasi:

- `resources/js/app.js`
- `resources/js/lib/api.js`
- `resources/js/lib/http-error.js`

Komponen JavaScript yang sudah teridentifikasi:

- `explore-events.js`
- `login-form.js`
- `profile-setup.js`
- `public-navbar.js`
- `race-results.js`
- `register-form.js`
- `results-archive.js`

Jangan mengasumsikan isi atau tanggung jawab setiap file hanya berdasarkan namanya. Periksa kode aktual sebelum menggunakannya.

## 4. Repository Structure

Struktur frontend yang relevan:

```text
resources/
├── css/
│   └── app.css
├── js/
│   ├── app.js
│   ├── components/
│   └── lib/
│       ├── api.js
│       └── http-error.js
└── views/
    ├── components/
    │   ├── auth/
    │   ├── event/
    │   ├── navbar/
    │   ├── runner/
    │   ├── social/
    │   └── ui/
    ├── layouts/
    │   ├── auth.blade.php
    │   ├── guest.blade.php
    │   ├── public.blade.php
    │   └── runner.blade.php
    ├── auth/
    ├── events/
    ├── results/
    └── runner/
        └── overview.blade.php
```

Komponen runner yang sudah teridentifikasi:

- `resources/views/components/runner/button.blade.php`
- `resources/views/components/runner/icon.blade.php`
- `resources/views/components/runner/navbar.blade.php`
- `resources/views/components/runner/sidebar-item.blade.php`
- `resources/views/components/runner/sidebar.blade.php`
- `resources/views/components/runner/stat-card.blade.php`

Layout runner:

- `resources/views/layouts/runner.blade.php`

Halaman runner:

- `resources/views/runner/overview.blade.php`

File routing dan styling:

- `routes/web.php`
- `resources/css/app.css`

Daftar di atas berdasarkan struktur yang telah diperiksa. Periksa repository kembali jika membutuhkan informasi terbaru.

## 5. API and Authentication Constraints

Backend menggunakan REST API Laravel dengan prefix `/api` dan Laravel Sanctum 4.

Untuk autentikasi browser first-party, aplikasi mendukung mekanisme session cookie Sanctum. Jangan mengasumsikan aplikasi harus menggunakan bearer token.

Ketika mengerjakan integrasi frontend:

- Periksa endpoint dan kontrak API yang benar-benar tersedia.
- Periksa implementasi Axios dan utilitas API yang sudah ada.
- Jangan mengarang endpoint, format respons, atau field data.
- Jangan mengubah backend, database, middleware, autentikasi, atau kontrak API tanpa instruksi eksplisit.
- Jangan membuat sistem autentikasi baru jika mekanisme yang ada sudah mencukupi.
- Pertahankan penanganan error dan alur autentikasi yang sudah digunakan aplikasi.

Dokumentasi Swagger tersedia di `/api/documentation` ketika aplikasi berjalan.

## 6. Git Workflow

Aturan branch yang berlaku:

- `main`: production dan kode siap rilis.
- `dev`: integrasi development dan testing.
- `feature/{nama-fitur}`: pengembangan fitur.
- `hotfix/{nama-bug}`: perbaikan bug.

Branch kerja dibuat dari `dev` dan diajukan melalui pull request menuju `dev`. Release dilakukan melalui pull request dari `dev` menuju `main`.

Jangan melakukan push langsung ke `main` atau `dev`. Jangan melakukan force push pada kedua branch tersebut.

Gunakan commit message yang menjelaskan tujuan perubahan, misalnya:

- `feat: add runner overview`
- `fix: correct runner navigation`
- `refactor: simplify runner sidebar`
- `docs: update project context`

### Current Git State

Branch aktif terakhir yang telah diperiksa:

`feature/runner-pages`

Perubahan lokal yang teridentifikasi dan belum di-commit:

- Modified: `resources/css/app.css`
- Modified: `routes/web.php`
- Untracked: `resources/views/components/runner/`
- Untracked: `resources/views/layouts/runner.blade.php`
- Untracked: `resources/views/runner/`

Status tersebut menggambarkan kondisi ketika pemeriksaan terakhir dilakukan dan bisa berubah setelahnya.

**Wajib menjaga perubahan lokal tersebut.**

- Jangan menghapus, menimpa, atau mereset perubahan yang belum di-commit.
- Jangan menjalankan `git reset --hard`, `git clean`, atau operasi Git destruktif tanpa instruksi eksplisit.
- Jangan berpindah branch tanpa memastikan perubahan lokal aman.
- Jangan menggunakan `git add .` secara otomatis; pilih file yang memang berkaitan dengan tugas.
- Periksa `git diff` sebelum mengubah kode yang sudah ada.
- Jangan menganggap file untracked boleh dihapus.

## 7. Frontend Coding Rules

## 8. Design System

### Design source of truth
- Gunakan Hi-Fi Figma sebagai acuan visual utama.
- Gunakan `resources/css/app.css` sebagai sumber token desain yang telah diimplementasikan.
- Periksa komponen Blade yang sudah tersedia sebelum membuat komponen baru.
- Jangan mengubah token global atau desain yang sudah ada tanpa kebutuhan yang jelas.

### Typography
- Font utama: `Plus Jakarta Sans`.
- Font tombol: `DM Sans`.
- Gunakan type scale yang sudah didefinisikan di `app.css`, seperti `text-body`, `text-body-sm`, `text-title`, `text-section`, `text-heading`, dan `text-display`.
- Jangan menetapkan skala tipografi baru jika token yang tersedia sudah sesuai.

### Brand and colors
- Brand: `#D83D00`
- Brand hover: `#C33500`
- Brand pressed: `#A82C00`
- Brand soft: `#F3CEB7`
- Surface: `#F2F2F2`
- Surface subtle: `#E8E5E2`
- Ink: `#171717`
- Ink soft: `#5B5551`
- Border: `#D6D2CF`
- Strong border: `#918B86`
- Success background: `#3E7652`
- Warning background: `#ECD99F`
- Error background: `#F8D5D1`
- Error text: `#B52424`

Gunakan token warna dari `app.css` jika tersedia. Jangan mengganti palet brand secara sembarangan.

### Radius and layout tokens
- Small radius: `8px`
- Control radius: `12px`
- Card radius: `20px`
- Panel radius: `24px`
- Editorial radius: `16px`
- Navbar height token: `72px`

Periksa implementasi aktual sebelum menentukan ukuran layout halaman baru.

### Existing reusable components

UI components in `resources/views/components/ui/`:
- alert, badge, breadcrumb, button, checkbox, event-status
- icon, input, link-pill, notice, page-header, select, step-pill

Runner components in `resources/views/components/runner/`:
- button, icon, navbar, sidebar-item, sidebar, stat-card

Runner layout:
- `resources/views/layouts/runner.blade.php`

Before creating or modifying a component:
1. Inspect the existing implementation and its supported props.
2. Reuse it when appropriate.
3. Avoid duplicating UI components with the same responsibility.
4. Preserve existing behavior and styling unless the task explicitly requires a change.

### Global styling
- Global styles and Tailwind CSS v4 theme tokens are defined in `resources/css/app.css`.
- The base font, text color, and page background are set globally.
- `:focus-visible` uses the brand color for keyboard focus.
- `[x-cloak]` hides Alpine.js elements before initialization.

### Implementation rules
- Treat Figma Hi-Fi as the visual reference and existing code as the implementation reference.
- Verify both before changing a page.
- Do not assume every existing component or page already follows every design token consistently.
- Avoid broad changes to `app.css` for a page-specific task.
- Preserve responsive behavior and accessibility.


1. Fokus hanya pada tugas yang diminta.
2. Baca file yang relevan, bukan seluruh repository.
3. Ikuti pola Blade, komponen, dan styling yang sudah ada.
4. Gunakan Tailwind CSS 4 sesuai konfigurasi project.
5. Gunakan Alpine.js untuk interaksi ringan sesuai pola yang sudah digunakan.
6. Gunakan Axios dan utilitas API yang sudah tersedia jika diperlukan.
7. Hindari duplikasi komponen dan refactor yang tidak berkaitan.
8. Jangan menambahkan dependensi baru tanpa alasan yang jelas.
9. Jangan menulis ulang file secara keseluruhan jika perubahan kecil sudah cukup.
10. Jangan mengubah halaman atau fitur yang tidak berkaitan.
11. Pertahankan perilaku dan tampilan yang sudah benar.
12. Jangan mengasumsikan implementasi sudah sesuai Figma sebelum memeriksa hasilnya.

## ## 9. Efficient Claude Workflow

Kode dikembangkan dengan bantuan Claude melalui website, kemudian disalin atau diterapkan secara lokal menggunakan Antigravity.

Untuk menghemat penggunaan Claude:

1. Kerjakan satu tugas spesifik dalam satu percakapan.
2. Sertakan hanya screenshot, kode, dan konteks yang relevan.
3. Minta Claude memeriksa akar masalah sebelum memberikan solusi.
4. Untuk perubahan kecil, minta bagian kode yang perlu diganti, bukan seluruh file.
5. Untuk halaman baru, minta kode lengkap hanya untuk file yang perlu dibuat atau diubah.
6. Hindari analisis seluruh repository tanpa kebutuhan.
7. Hindari refactor, pencarian web, dan pengujian tambahan yang tidak relevan.
8. Setelah implementasi, jalankan pemeriksaan yang sesuai dengan perubahan.
9. Simpan ringkasan progres agar percakapan baru tidak perlu mengulang analisis.

Setiap tugas harus berakhir dengan ringkasan file yang diubah, pemeriksaan yang dilakukan, dan kendala yang masih ada.

## 10. Current Progress and Pending Information

Informasi yang sudah terverifikasi:

- Branch aktif terakhir adalah `feature/runner-pages`.
- Layout runner dan komponen runner sudah tersedia di working tree.
- Halaman `resources/views/runner/overview.blade.php` sudah tersedia di working tree.
- `resources/css/app.css` dan `routes/web.php` memiliki perubahan lokal.
- Stack frontend menggunakan Blade, Tailwind CSS 4, Alpine.js 3, Axios, dan Vite 8.

Informasi yang masih perlu dikonfirmasi:

- Halaman runner mana saja yang sudah selesai.
- Halaman yang masih dikerjakan.
- Target fitur berikutnya.
- Status kesesuaian UI dengan Figma.
- Status integrasi setiap halaman dengan backend.
- Bug atau kendala yang masih terbuka.

Jangan menyimpulkan status implementasi atau integrasi yang belum diverifikasi.

## 11. Standard Task Response

Untuk setiap tugas, berikan:

- Ringkasan pendek rencana perubahan.
- Daftar file yang perlu diubah.
- Kode yang diperlukan untuk menyelesaikan tugas.
- Langkah verifikasi yang relevan.
- Ringkasan hasil dan kendala tersisa.

Jangan melanjutkan ke fitur berikutnya tanpa instruksi pengguna.