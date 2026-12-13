# 🎓 Sapionir — Website Atribut Pionir

Website e-commerce untuk pembelian atribut/merchandise mahasiswa Pionir. Dibangun sebagai proyek akhir praktikum Web Programming.

## 📋 Progress Pengerjaan

| No | Fitur | Status |
|----|-------|--------|
| 1 | Struktur HTML + Semantik | ✅ Done |
| 2 | Link, Frame, Table | ✅ Done |
| 3 | Form & Gambar | ✅ Done |
| 4 | Stylesheet (CSS Custom) | ✅ Done |
| 5 | Flexbox & Responsiveness | ✅ Done |
| 6 | Stylesheet lanjutan | ✅ Done |
| 7 | Bootstrap 5 | ✅ Done |
| 8 | JavaScript / jQuery | ✅ Done |
| 9 | PHP Dasar | ✅ Done |
| 10 | CRUD PHP | 🔄 In Progress |
| 11 | Searching & Pagination | ⏳ Planned |
| 12 | Login & Session | ⏳ Planned |
| 13 | Upload Gambar | ⏳ Planned |

## 🖥️ Halaman

- `index.php` — Landing Page ✅
- `login.php` — Login ⏳
- `register.php` — Register ⏳
- `products.php` — Daftar Produk ⏳
- `cart.php` — Keranjang ⏳
- `checkout.php` — Checkout + Upload Bukti Bayar ⏳
- `orders.php` — Riwayat Pesanan ⏳
- `admin/` — Dashboard Admin ⏳

## 🗄️ Database (ERD)

Tabel: `users`, `products`, `cart`, `orders`, `order_details`, `payments`

- **payments** menyimpan: `bukti_bayar` (VARCHAR/path gambar)
- Query sederhana: tampil produk dari tabel `products`
- Query kompleks: JOIN `orders` + `order_details` + `products` + `users`

## 🎯 Fitur

- ✅ Desain responsif (Mobile, Tablet, Desktop)
- ✅ Animasi scroll reveal
- ✅ Animasi counter stats
- ✅ Wishlist interaktif
- ✅ Toast notification
- ✅ Cart badge dengan animasi
- ✅ Promo banner
- ✅ Mobile hamburger menu
- ✅ Back to top button
- ✅ Navbar sticky dengan shadow on scroll

## 🛠️ Stack

- PHP (tanpa framework)
- MySQL
- Bootstrap 5.3
- Vanilla JS
- CSS Custom + Flexbox + Grid

## 🚀 Setup

```bash
# Clone repo
git clone https://github.com/username/sapionir.git

# Import database
mysql -u root -p < database/sapionir.sql

# Konfigurasi koneksi
cp config/koneksi.example.php config/koneksi.php
# Edit file sesuai kredensial DB kamu

# Jalankan dengan XAMPP/Laragon, akses:
http://localhost/sapionir/
```

## 📁 Struktur Folder

```
sapionir/
├── index.php
├── login.php
├── register.php
├── logout.php
├── products.php
├── cart.php
├── checkout.php
├── orders.php
├── admin/
│   ├── index.php
│   ├── products.php
│   └── orders.php
├── config/
│   └── koneksi.php
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── main.js
│   └── uploads/
│       └── bukti_bayar/
└── database/
    └── sapionir.sql
```

---

> Proyek praktikum Web Programming — 2025/2026
