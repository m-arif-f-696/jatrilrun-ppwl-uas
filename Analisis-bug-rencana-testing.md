# Analisis Potensi Bug & Dasar Rencana Testing — Jatrilrun

> Tanggal analisis: 26-11-2026 · Branch/commit: `309bc31` · **Tidak ada kode yang diubah.**
> Cakupan: backend (prioritas), lalu frontend. Dokumen ini jadi bahan untuk menyusun **integration test (workflow)**, **regression test**, dan **load test**.

## 0. Ringkasan

| Hal | Status |
|---|---|
| Test suite saat ini | ✅ **141 test / 678 assertion lulus** (`php artisan test`, SQLite in-memory, queue `sync`) |
| Temuan **Critical** | 7 |
| Temuan **High** | 14 |
| Temuan Medium/Low | ±40 |
| Area paling berisiko | Middleware izin event (IDOR), workflow ganti kategori (upgrade), expiry transaksi, signup/verifikasi email, race condition kuota & check-in |

> [!IMPORTANT]
> Test yang ada saat ini memakai **SQLite in-memory**. Di SQLite, `lockForUpdate()` tidak berefek dan transaksi berjalan serial, jadi **race condition tidak akan pernah muncul di test PHPUnit biasa**. Load/concurrency test **wajib** dijalankan pada MySQL (sama seperti produksi) dengan queue worker `database` yang aktif.

Legenda kolom "Test": **I** = integration/workflow, **R** = regression, **L** = load/concurrency.

---

## 1. Peta Workflow Bisnis (acuan integration test)

```mermaid
stateDiagram-v2
    [*] --> WAITING_PAYMENT: POST /registrations
    WAITING_PAYMENT --> WAITING_CONFIRMATION: POST /transactions/{id}/pay
    WAITING_PAYMENT --> EXPIRED: scheduler / submit telat
    WAITING_CONFIRMATION --> VERIFIED: PATCH /transactions/{id}/approve
    WAITING_CONFIRMATION --> REJECTED: PATCH /transactions/{id}/reject
    WAITING_CONFIRMATION --> EXPIRED: scheduler (admin telat review!)
    VERIFIED --> WAITING_PAYMENT: change-request UPGRADE disetujui
    VERIFIED --> CANCELLED: refund REFUNDED
    VERIFIED --> VERIFIED: check-in (ticket.checked_in)
```

| # | Workflow | Urutan endpoint |
|---|---|---|
| W1 | Registrasi → bayar → tiket | `POST /api/registrations` → `POST /api/media/upload` → `POST /api/transactions/{id}/pay` → `PATCH /api/transactions/{id}/approve` → job `IssueRegistrationTicket` → `GET /api/registrations/{id}/ticket` |
| W2 | Pembayaran ditolak / kedaluwarsa | … → `PATCH …/reject` atau `php artisan app:expire-transactions` |
| W3 | Ganti kategori (upgrade/downgrade) | `POST /api/registrations/{id}/change-requests` → `PATCH /api/change-requests/{id}` → (upgrade) `POST /api/transactions/{id}/pay` → `PATCH …/approve` |
| W4 | Refund | `POST /api/refund-requests` → `PATCH /api/refund-requests/{id}` APPROVED → `PATCH …` REFUNDED (+`proof_path`) |
| W5 | Check-in | `GET /api/events/{id}/check-ins` → `POST /api/registrations/{id}/check-in {token?}` |
| W6 | Hasil lomba | `GET …/race-results/export` → `POST …/race-results/preview` → `POST …/race-results` → `GET /api/events/{slug}/results` |
| W7 | Lifecycle event | `POST /api/events` → `PUT /api/categories/{id}/route` → `PATCH /api/events/{id}/publish` → `PATCH …/cancel` / `DELETE` |
| W8 | Auth | `POST /api/auth/signup` → `GET /api/auth/verify/{id}/{hash}` → `POST /api/auth/signin` → `GET /api/auth/session` → `POST /api/auth/signout`; forgot/reset; Google OAuth |
| W9 | Notifikasi | aksi domain → `notifications` + `notification_deliveries` → job email/push → `GET /api/notifications` → `PATCH /api/notifications/{id}/read` |

---

## 2. Temuan CRITICAL

### C1. IDOR di middleware `EnsureEventAdminPermission` lewat parameter `event_id`
[EnsureEventAdminPermission.php](file:///c:/laragon/www/jatrilrun-project/app/Http/Middleware/EnsureEventAdminPermission.php#L58-L89)

`resolveEventId()` mengambil `event_id` dari **input (body/query)** terlebih dulu. Untuk route di luar `registrations/transactions/change-requests/refund-requests`, nilai itu **tidak ditimpa** oleh `{id}` (`$eventId ??= $resourceId`). Izin dicek ke event milik penyerang, tapi aksi dijalankan ke resource `{id}` korban.

- `PUT /api/events/{eventKorban}?event_id={eventSaya}` → admin Edit di event sendiri bisa mengubah event orang lain (termasuk `status`, lihat H5).
- `PATCH /api/events/{id}/publish|cancel`, `DELETE /api/events/{id}`, `GET /api/events/{id}/check-ins` → sama.
- `PUT|DELETE /api/categories/{catKorban}` + `event_id={idKategoriSaya}` → baris 427-429 memetakan `event_id` itu sebagai **ID kategori**, sehingga cukup kirim ID kategori milik sendiri.

**Test (R):** admin A (Edit di event A) → `PUT /api/events/{B}` dengan `event_id=A` → harus **403**, dan event B tidak berubah. Ulangi untuk publish/cancel/destroy/check-ins/categories.

### C2. Approve UPGRADE kategori → registrasi langsung **EXPIRED**
[CategoryChangeService.php](file:///c:/laragon/www/jatrilrun-project/app/Services/Registration/CategoryChangeService.php#L247-L253), [TransactionService.php](file:///c:/laragon/www/jatrilrun-project/app/Services/Transaction/TransactionService.php#L94-L135)

Saat upgrade disetujui, status registrasi diubah ke `WAITING_PAYMENT`, tetapi `slot_reserved_until` **tidak diperbarui** (masih nilai saat registrasi awal, biasanya sudah lewat 24 jam). Akibatnya:
1. Scheduler `app:expire-transactions` (tiap menit) menangkapnya → transaksi upgrade `EXPIRED` **dan registrasi `EXPIRED`**. Peserta yang sudah bayar penuh kehilangan slot.
2. Kalau runner sempat submit bukti, `processTransaction` juga langsung meng-expire-kan (baris 296-310).
3. Selama status itu, `getQuotaFromCategory` tidak menghitung registrasi tersebut (slot bocor → overbooking).

**Test (I):** registrasi VERIFIED dengan `slot_reserved_until` di masa lalu → ajukan upgrade → approve → jalankan `app:expire-transactions` → registrasi harus tetap valid (bukan EXPIRED).

### C3. `GET /api/refund-requests/{id}` selalu error 500
[RefundRequestService.php](file:///c:/laragon/www/jatrilrun-project/app/Services/Refund/RefundRequestService.php#L169-L184)

`get()` memanggil `refundReviewed(..., $reason)` padahal `$reason` tidak terdefinisi. Laravel mengubah warning jadi `ErrorException`, jadi respons **500**. Kode ini juga salah tempat: notifikasi semestinya dikirim di `review()`, yang saat ini **tidak mengirim notifikasi apa pun** ke runner.

**Test (R):** `GET /api/refund-requests/{id}` (runner pemilik & admin) → 200. Lalu `PATCH` review → runner menerima notifikasi `REFUND_*`, dan GET detail tidak membuat notifikasi baru.

### C4. Signup bisa langsung jadi **admin** (eskalasi role)
[RegisterRequest.php](file:///c:/laragon/www/jatrilrun-project/app/Http/Requests/Auth/RegisterRequest.php#L22), [AuthService.php](file:///c:/laragon/www/jatrilrun-project/app/Services/AuthService.php#L36-L38)

`role` divalidasi `in:runner,admin,super_admin` dan disimpan (fillable). `POST /api/auth/signup {role:"admin"}` membuat akun admin. Nilai `super_admin` tidak cocok dengan enum DB (`superadmin`), sehingga menghasilkan QueryException 500 yang **berisi password plaintext** di binding SQL (lihat H9).

**Test (R):** signup dengan `role=admin` → user tersimpan sebagai `runner` atau 422. `role=super_admin` → 422, bukan 500.

### C5. Verifikasi email bisa di-bypass
[routes/api/auth.php](file:///c:/laragon/www/jatrilrun-project/routes/api/auth.php#L7), `AuthService::verifyEmail`

Tidak ada middleware `signed`; yang dicek hanya `hash == sha1(email)`. `id` ikut dikembalikan di respons signup. Siapa pun bisa memverifikasi email yang bukan miliknya, dan link verifikasi tidak pernah kedaluwarsa.

**Test (R):** panggil URL verify tanpa `signature`/`expires` → 403. URL `temporarySignedRoute` yang valid → 200.

### C6. Pembayaran yang sudah dikirim ikut kedaluwarsa jika admin terlambat review
[TransactionService.php](file:///c:/laragon/www/jatrilrun-project/app/Services/Transaction/TransactionService.php#L96-L105), [baris 394-412](file:///c:/laragon/www/jatrilrun-project/app/Services/Transaction/TransactionService.php#L394-L412)

Expiry juga berlaku untuk status `WAITING_CONFIRMATION`. Runner sudah transfer dan upload bukti, tetapi kalau admin belum approve dalam 24 jam (`SLOT_RESERVED_DURATION`), registrasi jadi EXPIRED dan approve ditolak ("Batas waktu pembayaran telah berakhir").

**Test (I):** submit bukti → `travel(25)->hours()` → jalankan scheduler → registrasi seharusnya **tetap** `WAITING_CONFIRMATION`, dan approve tetap bisa.

### C7. Bib manual bisa memblokir approve pembayaran secara permanen
[RegistrationService.php](file:///c:/laragon/www/jatrilrun-project/app/Services/Registration/RegistrationService.php#L287-L318), [BibNumberService.php](file:///c:/laragon/www/jatrilrun-project/app/Services/Registration/BibNumberService.php)

Admin boleh mengisi `bib_number` bebas (misal `"5"`) lewat `PATCH /registrations/{id}`. Bib otomatis memakai counter `events.bib_last_number`. Saat counter mencapai 5, `approvePayment` gagal karena unique `(event_id, bib_number)`. QueryException tidak ditangkap → 500. Rollback juga mengembalikan counter, sehingga **approve berikutnya selalu gagal di angka yang sama** (deadlock bisnis).

**Test (R):** set bib manual `"1"` pada registrasi X → approve registrasi Y (bib otomatis pertama) → harus sukses dengan bib unik.

---

## 3. Temuan HIGH

| ID | Temuan | Lokasi | Test |
|---|---|---|---|
| H1 | **Race condition kuota kategori.** Pengecekan kuota → insert tanpa lock pada baris kategori, sehingga kategori bisa overbooking. | [RegistrationService.php L154-L192](file:///c:/laragon/www/jatrilrun-project/app/Services/Registration/RegistrationService.php#L154-L192) | L |
| H2 | **Registrasi tidak mengecek status event & jendela pendaftaran.** Bisa daftar ke event `draft`/`cancelled`/`completed`, sebelum `registration_open_at` atau setelah `registration_close_at` (validasi hanya "kategori milik event"). | `createRegistration`, `StoreRegistrationRequest` | R |
| H3 | **Runner tidak bisa daftar ulang** setelah EXPIRED/REJECTED/CANCELLED: cek di service + unique DB `runner_only_one_category_per_event`. Request paralel dari runner yang sama memicu QueryException → 500, bukan 400. | registrations migration L44, service L172-L184 | R, L |
| H4 | **Kode unik nominal transfer selalu 0.** Kode memakai `categoryType->distance`, padahal kolomnya `distance_km` (integer). Semua peserta satu kategori membayar nominal sama, sehingga pembayaran sulit dicocokkan. | [RegistrationService.php L196-L209](file:///c:/laragon/www/jatrilrun-project/app/Services/Registration/RegistrationService.php#L196-L209) | R |
| H5 | **Bypass alur publish/cancel lewat field `status`.** `UpdateRequest` (izin Edit) menerima `status in:draft,published,cancelled`, dan `CreateRequest` menerima `published`. Akibatnya bisa publish tanpa kategori/rute/gear, mengembalikan event `completed` ke `published` (hasil lomba hilang dari publik), atau membuka lagi event `cancelled`. `publishEvent()` sendiri juga tidak mengecek status awal. | [UpdateRequest.php L30](file:///c:/laragon/www/jatrilrun-project/app/Http/Requests/Event/UpdateRequest.php#L30), `EventService::editEvent/publishEvent` | R |
| H6 | **Route `POST /api/events/{id}/categories` mengarah ke method yang tidak ada** (`EventController::addCategory`), sehingga selalu 500. | [routes/api/event.php](file:///c:/laragon/www/jatrilrun-project/routes/api/event.php#L34-L35) | R |
| H7 | **Path traversal / klaim file orang lain di `moveToPermanent`.** Hanya divalidasi `starts_with:temp/` (dan untuk GPX tidak divalidasi sama sekali). Contoh: `temp/../payment-proofs/xxx.jpg` atau `routes/gpx/<eventB>.gpx` → file milik user lain dipindah/diklaim. Update GPX berikutnya **menghapus** file event lain. Tidak ada ikatan kepemilikan temp-file dengan uploader. | [FileUploadService.php](file:///c:/laragon/www/jatrilrun-project/app/Services/FileUploadService.php#L27-L40), RouteService L37-46/L130-138/L184-186 | R |
| H8 | **Approve UPGRADE tidak mengecek ulang kuota tujuan**, padahal `target_slot_reserved_until` bisa sudah lewat. Jika pembayaran upgrade **ditolak**, registrasi jadi `REJECTED` dan kategori sudah terganti, sehingga peserta kehilangan registrasi awal yang sudah lunas. Bib & tiket juga tidak disesuaikan. | `CategoryChangeService::review`, `TransactionService::reviewPayment` | I |
| H9 | **Password plaintext sempat tersimpan & bocor di error.** `User::create($data)` menyimpan password mentah dan baru di-hash setelahnya. Kalau insert gagal, password muncul di SQL exception (APP_DEBUG=true) dan di log. | AuthService L36-37 | R |
| H10 | **Account takeover lewat Google OAuth.** Login Google otomatis menautkan ke user dengan email yang sama tanpa cek verifikasi dan tanpa reset password lama. | AuthService L134-156 | I |
| H11 | **Login admin tanpa session → 500.** `session()->put('is_organizer_admin')` dipanggil tanpa guard `hasSession()` (contoh: Postman/mobile). | AuthService L99-106 | R |
| H12 | **CSRF dimatikan untuk `api/*`** padahal autentikasi memakai cookie session (`statefulApi`). Komentar di kode: "Harus dihapus saat production". | [bootstrap/app.php L37-L41](file:///c:/laragon/www/jatrilrun-project/bootstrap/app.php#L37-L41) | R |
| H13 | **Race double check-in.** Tidak ada lock/conditional update, sehingga 2 perangkat scan bersamaan sama-sama sukses (log ganda, `checked_by` tertimpa). Check-in juga tidak memvalidasi event yang sedang dipilih di UI, maupun status event (cancelled). | [RegistrationService.php L330-L372](file:///c:/laragon/www/jatrilrun-project/app/Services/Registration/RegistrationService.php#L330-L372) | L |
| H14 | **Hasil lomba bisa diimport sebelum event berlangsung.** Event langsung `completed` dan hasilnya publik (tidak ada cek `start_date`/`end_date`). | RaceResultImportService L70-83 | R |

---

## 4. Temuan MEDIUM / LOW per Modul

### 4.1 Registrasi & Transaksi
- **M-REG-1** Aksi log tertukar: saat registrasi dibuat dicatat `EDITED`, saat admin update dicatat `REGISTERED`. *(R)*
- **M-REG-2** `PATCH /registrations/{id}` menerima `status` apa saja tanpa transisi. Admin bisa set `VERIFIED` tanpa transaksi/bib/tiket, atau `CANCELLED`/`EXPIRED`. *(R)*
- **M-REG-3** `max_participant` null (kategori draft) → `count+1 > null` → selalu "Kuota penuh". *(R)*
- **M-REG-4** Registrasi gratis (harga 0) tetap wajib upload bukti bayar. *(I)*
- **M-REG-5** `canViewRegistration` mengizinkan **semua admin** di level service; proteksi hanya ada di middleware. *(R)*
- **M-REG-6** `Route::delete('/registrations/{id}')` tanpa action → 500 "Route has no action". *(R)*
- **M-TRX-1** Expiry tidak menulis log `REGISTRATION_EXPIRED`. *(R)*
- **M-TRX-2** `moveToPermanent` melempar `InvalidArgumentException` → 500, bukan 422, jika file temp tidak ada. *(R)*
- **M-TRX-3** Daftar transaksi untuk admin hanya event dengan izin Edit/Leader, sedangkan detail (`show`) mengizinkan View. Hasilnya tidak konsisten. *(R)*
- **M-TRX-4** `reviewPayment` menimpa `notes` lama. Transaksi upgrade `CATEGORY_CHANGE` ikut melalui jalur yang sama dengan validasi status registrasi (lihat C2). *(I)*
- **M-TRX-5** Log registrasi ditulis **asinkron** lewat job (`LogRegistrationAction`). Tanpa queue worker, log tidak pernah tercatat, dan `created_at` mengikuti waktu job diproses (urutan bisa salah). *(I)*

### 4.2 Ganti Kategori & Refund
- **M-CC-1** Saat membuat change request tidak ada cek refund pending, status event, atau batas waktu. Sebaliknya refund menolak jika ada change request pending (tidak simetris). *(R)*
- **M-CC-2** Admin bisa override `amount` jadi 0 untuk upgrade → transaksi 0 tetap PENDING dan perlu bukti. *(R)*
- **M-CC-3** Downgrade langsung membuat transaksi OUT `APPROVED` tanpa bukti transfer. *(I)*
- **M-RF-1** Refund tidak dibatasi waktu (setelah event/check-in pun bisa). `refund_percentage` 0 tetap menghasilkan refund 0. *(R)*
- **M-RF-2** Review dengan `status=PENDING` → PENDING tidak tertolak (validasi `in:APPROVED,REJECTED,REFUNDED` mencegahnya via API, tapi service tidak). `rejection_reason` terisi juga saat APPROVED. *(R)*
- **M-RF-3** Runner tidak bisa `GET /api/refund-requests` (list) karena middleware hanya meloloskan runner untuk path `refund-requests/*`. UI runner saat ini tidak memakainya, tapi service mendukungnya. *(R)*
- **M-RF-4** Tidak ada UI untuk langkah `REFUNDED` (+bukti). Langkah ini hanya bisa lewat API. *(I)*

### 4.3 Event, Kategori, Rute
- **M-EV-1** Cancel event tidak mengirim notifikasi `EVENT_CANCELLED` (enum/pesan ada, tapi tidak pernah dipanggil) dan tidak memicu refund. *(I)*
- **M-EV-2** Delete event (soft) dibolehkan walau sudah ada registrasi/pembayaran. *(R)*
- **M-EV-3** Delete kategori yang sudah punya registrasi → FK `restrict` → 500. Update `max_participant` di bawah jumlah peserta terdaftar juga dibolehkan. *(R)*
- **M-EV-4** Publish/cancel/delete memakai `OrganizerRequest`, yang bergantung pada session flag `is_organizer_admin`. Flag ini basi bila keanggotaan organizer berubah, tidak di-set saat login Google/remember-me, dan admin dari organizer yang sudah dihapus tetap lolos. *(I)*
- **M-EV-5** `GET /api/categories/{id}/route` publik tanpa `visibleTo`, sehingga rute event draft bocor. *(R)*
- **M-EV-6** Banner lama tidak dihapus saat update. Saat create gagal, `deleteFile` dipanggil pada path temp (closure by-value), jadi file permanen yatim. *(R)*
- **M-EV-7** `event_admins` / `organizer_admins` tanpa unique `(event_id, admin_id)`. Add paralel menghasilkan duplikat. `route_profiles` juga tanpa unique `category_id`. *(L)*
- **M-EV-8** `MyEventRequest` memvalidasi `type in:marathon,road_race`, padahal enum DB `trail_run,run,virtual_challenge`. Filter yang valid ditolak 422. *(R)*
- **M-EV-9** GPX publik di-parse ulang di setiap request. GPX invalid (<2 titik) → 500. *(L)*

### 4.4 Auth, Profil, Admin, Dashboard
- **M-AU-1** Tidak ada rate limiting sama sekali (signin, signup, forgot/reset, upload). *(L)*
- **M-AU-2** User enumeration di signup & forgot-password. *(R)*
- **M-AU-3** Callback Google selalu redirect ke `/runner`, sehingga admin dapat 403. Pesan exception mentah ditampilkan ke user. *(I)*
- **M-AU-4** `RedirectIfAuthenticated`: superadmin diarahkan ke `admin.overview`, yang khusus `role:admin`, sehingga 403. *(R)*
- **M-AU-5** `PATCH /profiles/me` dengan nomor HP milik sendiri → 422 (unique tanpa ignore). *(R)*
- **M-AU-6** Semua admin bisa membaca profil runner mana pun (`GET /profiles/{id}`), termasuk NIK/KTP. *(R)*
- **M-AU-7** `AuthResource.profile_status` selalu null (memakai `$this->profile`). *(R)*
- **M-AU-8** Tabel `sessions.user_id` bertipe bigint, padahal user memakai UUID. Ini meledak jika `SESSION_DRIVER=database` (default config saat env kosong). *(R)*
- **M-AU-9** `APP_KEY` asli ikut ter-commit di `.env.example`, dan `APP_DEBUG=true`. *(config)*
- **M-AU-10** Password minimal tidak diatur (signup/reset). Link reset tidak di-`urlencode` (email dengan `+` gagal). *(R)*
- **M-DB-1** `GET /dashboard/runner/stats` memakai `AdminRequest`, sehingga **runner selalu 403**. `superadmin/stats` bisa diakses admin biasa (bocor statistik global). *(R)*
- **M-ORG-1** `per_page` di list admin organizer tidak divalidasi (`abc` → 500). `AddAdminRequest` meminta `organizer_id` di body yang diabaikan service. *(R)*

### 4.5 Notifikasi, Hasil Lomba, Queue
- **M-NT-1** Penerima notifikasi admin hanya izin `EDIT`, sehingga **LEADER tidak menerima** PAYMENT_SUBMITTED / REFUND_REQUESTED. *(R)*
- **M-NT-2** Tidak ada endpoint untuk mendaftarkan device token, sehingga semua delivery push `FAILED`. *(I)*
- **M-NT-3** Job timeout (120 s) > `retry_after` queue database (90 s), sehingga email/push bisa terkirim ganda. *(L)*
- **M-NT-4** Semua waktu memakai UTC (`app.timezone`): reminder jam 09:00 UTC (= 16:00 WIB), teks jam event tampil dalam UTC, dan filter "check-in hari ini" meleset 7 jam (check-in subuh hari lomba tercatat di hari sebelumnya). *(R)*
- **M-NT-5** Bulk reminder ±8 query per penerima, job bulk tanpa tries/timeout. *(L)*
- **M-RR-1** `overall_rank` dihitung lintas semua kategori/jarak (5K vs 42K dicampur). *(R)*
- **M-RR-2** Hasil lama tidak dihapus saat re-import, sehingga registrasi yang sudah di-refund tetap tampil & ikut dihitung rank. *(I)*
- **M-RR-3** `finish_time` numerik di CSV dianggap pecahan hari Excel, sehingga overflow → 500 atau nilai absurd. *(R)*
- **M-RR-4** Import memuat seluruh sheet ke memori (`toArray`), ±4N query per import, tanpa lock antar import paralel. *(L)*
- **M-UP-1** Upload `xml/gpx` disimpan di disk **public** dengan ekstensi dari client, sehingga berpotensi stored XSS (XML+XHTML). Bukti bayar bisa diakses publik dengan nama yang mudah ditebak (`time()_uniqid()`). File `temp/` tidak pernah dibersihkan. *(R)*
- **M-SC-1** `app:expire-transactions` tanpa `onOneServer()`. Notifikasi `transactionExpired` dipanggil di dalam `DB::transaction` (aman karena DomainNotifier memakai `afterCommit`). *(L)*

### 4.6 Frontend (ringkas)
- **F-1** `resolveTransactionId` (runner-api.js) mencari transaksi dengan 1 list + ≤10 request detail, hanya halaman pertama, tanpa filter `transaction_type`. Runner dengan >10 transaksi tidak bisa membuka halaman bayar. Ini juga memperbanyak request saat load test.
- **F-2** Konfirmasi registrasi: kalau `POST /registrations` sukses tapi pencarian transaksi gagal, user terjebak ("sudah terdaftar").
- **F-3** Form refund/ganti kategori bisa dikirim ulang setelah sukses (list tidak di-reload).
- **F-4** `login-form.js` melakukan `console.log` form **termasuk password**.
- **F-5** Modal sukses check-in membaca `category.name`, sehingga kategori selalu kosong. Kamera QR bisa tetap menyala setelah double-click.
- **F-6** Setelah approve item terakhir di halaman N, daftar pembayaran admin kosong (tanpa fallback halaman).
- **F-7** Route web `whereNumber('id')` untuk ID UUID tidak bisa diakses. `paginated-list.js` adalah dead code.
- ✅ Tidak ditemukan `x-html`/`innerHTML`. Token tidak disimpan di localStorage. Tombol aksi utama sudah punya guard double-submit di UI.

---

## 5. Rencana Testing

### 5.1 Integration / Workflow Test (PHPUnit Feature, `Queue::fake`/`Notification::fake` bila perlu)

| ID | Skenario | Asersi kunci |
|---|---|---|
| IT-01 | W1 happy path end-to-end | status WAITING_PAYMENT → WAITING_CONFIRMATION → VERIFIED; bib unik; tiket dibuat; log PAYMENT_SUBMITTED/VERIFIED/TICKET_ISSUED; notifikasi admin & runner |
| IT-02 | W2 reject | REJECTED, notes tersimpan, notifikasi PAYMENT_REJECTED, kuota terlepas |
| IT-03 | W2 expiry WAITING_PAYMENT | `travel()` + `artisan app:expire-transactions` → EXPIRED; submit setelah expired → 422 |
| IT-04 | Expiry saat WAITING_CONFIRMATION (C6) | perilaku sesuai keputusan bisnis (disarankan tidak expire) |
| IT-05 | W3 upgrade penuh (C2, H8) | approve → bayar → approve → VERIFIED di kategori baru; tidak di-expire scheduler; kuota tujuan dicek |
| IT-06 | W3 upgrade, pembayaran ditolak | registrasi awal tidak hilang |
| IT-07 | W3 downgrade | transaksi OUT, kategori berubah, balance refund benar |
| IT-08 | W4 refund PENDING → APPROVED → REFUNDED | balance, transaksi OUT, registrasi CANCELLED, notifikasi tiap langkah (C3), GET detail 200 |
| IT-09 | W5 check-in QR & manual | token salah 422, sudah check-in 409, belum verified 409, event lain ditolak |
| IT-10 | W6 import hasil lomba | preview tanpa tulis DB; store → event completed; publik hanya completed; re-import menimpa |
| IT-11 | W7 lifecycle event | publish butuh kategori+rute+gear; cancel → notifikasi EVENT_CANCELLED (saat ini gagal) |
| IT-12 | W8 auth lengkap | verifikasi bertanda tangan; login unverified 403; signout → session 401; reset password |
| IT-13 | Google OAuth (Socialite fake) | user baru / link email / redirect sesuai role |
| IT-14 | Flag organizer admin | dicabut dari organizer → endpoint OrganizerRequest 403 |
| IT-15 | W9 notifikasi | list cursor, unread count, mark read milik sendiri 200 / milik orang lain 404 |

### 5.2 Regression Test (satu test per temuan, fokus "bug tidak kembali")

Prioritas tinggi (tulis dulu): **C1, C3, C4, C5, C7, H2, H3, H4, H5, H6, H7, H11, H12, M-DB-1, M-REG-1, M-REG-6, M-AU-5, M-AU-4, M-EV-5, M-EV-8, M-NT-1.**

Pola matriks otorisasi (disarankan pakai data provider), per endpoint:

| Aktor | Ekspektasi umum |
|---|---|
| guest | 401 (kecuali endpoint publik) |
| runner pemilik | 200 untuk resource sendiri |
| runner lain | 404 |
| admin event View | GET 200, mutasi 403 |
| admin event Edit | mutasi data 200, publish/cancel/delete 403 |
| admin event Leader | semua 200 |
| admin event lain (+ trik `event_id`) | 403 |
| superadmin | 200 |

### 5.3 Load / Concurrency Test (MySQL + queue worker aktif; tool: k6/JMeter/Locust, atau `Http::pool`/proses paralel)

| ID | Skenario | Target/asersi |
|---|---|---|
| LT-01 | N runner `POST /api/registrations` ke kategori dengan sisa 1 slot | tepat 1 sukses (H1) |
| LT-02 | Runner yang sama kirim registrasi 2× paralel | 1×201, 1×400/409, bukan 500 (H3) |
| LT-03 | N perangkat `POST /registrations/{id}/check-in` tiket yang sama | tepat 1×200, sisanya 409, 1 log (H13) |
| LT-04 | 2 admin approve transaksi yang sama paralel | 1 sukses (sudah ada `lockForUpdate`, perlu dibuktikan); bib unik |
| LT-05 | Approve massal di 1 event (ratusan) | bib berurutan tanpa duplikat; lock `events` tidak deadlock |
| LT-06 | Spike pendaftaran (open registration) | p95 `POST /registrations`, `GET /api/events/{slug}`, `GET /api/auth/session` (dipanggil di setiap halaman) |
| LT-07 | Halaman bayar runner | efek `resolveTransactionId` (hingga 11 request per klik) |
| LT-08 | `app:expire-transactions` tiap menit dengan ribuan transaksi PENDING | durasi < 60 s, tidak overlap, tidak memblokir approve |
| LT-09 | Reminder event untuk 5k peserta | throughput job, isi tabel `jobs`, tidak ada email ganda (M-NT-3) |
| LT-10 | Import hasil lomba 5k baris + 2 import paralel | memori, durasi, konsistensi rank |
| LT-11 | `GET /api/events/{slug}/results`, `GET /api/categories/{id}/gpx` publik | respons tanpa paginasi / parsing GPX per request |
| LT-12 | Brute force `POST /api/auth/signin` | setelah throttle ditambahkan → 429 |
| LT-13 | Daftar admin (registrasi/transaksi/check-in) dengan search `LIKE %x%` di data besar | p95 & index (`LIKE` dengan wildcard di depan tidak memakai index) |

---

## 6. Catatan Lingkungan untuk Persiapan Test

- PHPUnit memakai SQLite `:memory:`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=array`. Dengan setup ini **C2/C6 (scheduler) tetap bisa diuji**, tetapi **H1/H3/H13/LT-*** tidak.
- Untuk request stateful (Sanctum session) di test, kirim header `Referer: http://localhost:8000` (pola yang sudah dipakai `AuthTest`).
- Migrasi `add_edited_registration_log_action` hanya berjalan di MySQL. Di SQLite, enum `action` dibuat lewat CHECK constraint awal, jadi pastikan `EDITED` tetap valid saat test log.
- Belum ada factory untuk Event, Category, Registration, Transaction, dan Ticket (yang ada hanya User, Runner, Organizer, OrganizerAdmin, EmergencyContact). Factory + state (misal `verified()`, `waitingPayment()`, `expired()`) akan sangat mempercepat penulisan integration/regression test.
- Dari dalam sandbox agent, PHPUnit tidak bisa membaca `vendor/autoload.php` (masalah izin lingkungan, bukan bug proyek). Di mesin lokal berjalan normal.

> [!NOTE]
> Beberapa poin (C6, M-REG-4, M-RF-1, M-AU-6, M-EV-2) bergantung pada **keputusan bisnis**. Sebelum test regresinya ditulis, tentukan dulu perilaku yang diharapkan agar test tidak "mengunci" perilaku yang salah.
