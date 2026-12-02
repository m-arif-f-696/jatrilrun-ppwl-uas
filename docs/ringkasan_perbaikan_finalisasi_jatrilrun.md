# Ringkasan Perbaikan Implementasi — Jatrilrun (Baseline SRS v0.7)

Dokumen ini merangkum daftar perbaikan yang perlu dilakukan pada sisi **Front-End** dan **Back-End** untuk menyelaraskan sistem dengan **SRS v0.7** dan desain **Figma**.

---

## 1. Prioritas P0 — Critical (Alur Inti Transaksi & Kuota)

### A. Registrasi Kategori Gratis (Rp0)
- **Status & Tiket:** Kategori berharga Rp0 harus langsung berstatus `VERIFIED` serta langsung menerbitkan BIB dan QR Ticket tanpa alur pembayaran/unggah bukti.
- **Navigasi FE:** Langsung arahkan Runner ke halaman detail registrasi yang berhasil.
- **Validasi:** Tetap terapkan validasi kuota kategori dan aturan maksimal 1 registrasi per *runner-event*.

### B. Upgrade dan Downgrade Kategori
- **Syarat Pengajuan:** Hanya untuk registrasi berstatus `VERIFIED`, sebelum `start_date` event, dan sebelum Runner melakukan *check-in*. Kategori tujuan harus pada event yang sama dengan jarak berbeda (maksimal 1 request aktif per registrasi, reservasi slot 24 jam).
- **Alur Upgrade:**
  - Setelah disetujui Admin, status registrasi berubah sementara menjadi `WAITING_PAYMENT` dan sistem membuat transaksi tambahan `PENDING` sebesar selisih harga.
  - Slot kategori asal tetap ditahan sampai pembayaran tambahan diverifikasi.
  - Jika pembayaran gagal, ditolak, atau *expired*, kembalikan kategori asal, status `VERIFIED`, dan hak tiket awal tanpa menghapus riwayat transaksi sebelumnya.
- **Alur Downgrade:**
  - Admin wajib mencatat bukti transfer pengembalian dana sebelum menyetujui request.
  - Setelah disetujui, sistem memindahkan kategori dan mencatat transaksi `OUT APPROVED`.

### C. Konsistensi Perhitungan Kuota
- Terapkan *database transaction* dan *locking* untuk mencegah *race condition*, *overbooking*, maupun *double counting*.
- Pastikan perhitungan kapasitas terpakai mencakup:
  1. Registrasi `VERIFIED`
  2. Registrasi `WAITING_CONFIRMATION`
  3. Registrasi `WAITING_PAYMENT` yang belum *expired*
  4. Reservasi kategori tujuan pada *category change request* yang aktif
  5. Reservasi kategori asal pada proses *upgrade* yang masih menunggu pembayaran

### D. Pembatalan Registrasi Unpaid
- Runner dapat membatalkan registrasi `WAITING_PAYMENT` secara mandiri tanpa persetujuan Admin apabila belum mengunggah bukti pembayaran (sediakan CTA pada UI).
- Status registrasi menjadi `CANCELLED`, transaksi *pending* ditutup, slot langsung dilepas, dan tidak ada proses refund.

### E. Refund Sukarela
- **Syarat:** Hanya sebelum event dimulai, sebelum *check-in*, memiliki saldo pembayaran bersih positif, dan tidak ada request aktif yang bertentangan.
- **Penambahan Field:** Tambahkan field `account_holder_name` (nama pemilik rekening) pada database, API, dan form UI melengkapi provider/bank dan nomor rekening.
- **Perhitungan & Status:** Nominal refund dihitung dari $\text{saldo pembayaran bersih} \times \text{refund\_percentage}$ event (dapat disesuaikan Admin maksimal sebesar saldo bersih). Status `REFUNDED` hanya boleh ditetapkan setelah bukti transfer dicatat.

### F. Pembatalan Event oleh Organizer & Blokir Check-in
- **Otorisasi & Dampak:** Hanya dapat dilakukan oleh Admin `LEADER` atau `Super Admin` pada event `published`. Status event berubah menjadi `cancelled`, pendaftaran langsung ditutup, dan seluruh proses *check-in* wajib diblokir di sisi Back-End (meskipun QR valid, tidak boleh mengubah `checked_in` maupun `checked_by`).
- **Refund Massal:** Seluruh peserta berbayar berhak atas **refund 100%** dari saldo pembayaran bersih (mengabaikan `refund_percentage` sukarela). Sistem membuat pencatatan refund massal per peserta tanpa duplikasi atau melebihi saldo bersih.

---

## 2. Prioritas P1 — High (Hasil Lomba, Export, & Keamanan)

### G. Batas Waktu Finish Race
- Aksi *Finish Race* (termasuk endpoint preview dan import hasil) hanya boleh dilakukan setelah **`end_date`** event terlewati (bukan `start_date`) dan hanya oleh Admin `EDIT`/`LEADER` atau `Super Admin`.
- Event yang waktunya sudah lewat tetapi belum memiliki hasil resmi tidak otomatis berubah menjadi `completed`.

### H. Import & Publikasi Race Result
- **Alur End-to-End:** Unduh template XLSX peserta `VERIFIED` $\rightarrow$ isi status & waktu finis $\rightarrow$ unggah file CSV/XLSX (maksimal 5 MB) $\rightarrow$ validasi & preview $\rightarrow$ konfirmasi *Finish Race* $\rightarrow$ simpan secara atomik $\rightarrow$ hitung ranking keseluruhan & per kategori $\rightarrow$ ubah status event menjadi `completed`.
- **Aturan Data:**
  - Status valid: `FINISHED` (wajib waktu finis valid), serta `DNF`, `DNS`, `DSQ` (tanpa waktu finis maupun ranking).
  - Tolak seluruh file impor apabila ditemukan 1 baris saja yang tidak valid atau duplikat.
  - Impor ulang memperbarui data berdasarkan `registration_id` tanpa duplikasi atau menghapus hasil peserta lain, lalu menghitung ulang ranking.
- **Halaman Publik:** *Public Race Results* hanya tampil untuk event berstatus `completed` serta dilengkapi fitur pencarian nama/BIB dan filter kategori serta gender.

### I. Export Data Participant
- Sediakan fitur export data peserta dalam format **CSV** dan **XLSX** pada halaman *Participant Management* (fitur terpisah dari template *Race Result*).
- Pastikan endpoint menerapkan validasi RBAC sesuai hak akses event Admin.

### J. Keamanan, Rate Limiting, & Scheduler
- **Konfigurasi Rate Limit:**
  - API umum: `120 request/menit` per user/IP
  - Login: `5 percobaan/menit` per kombinasi email & IP, serta `20 percobaan/menit` per IP
  - Signup, forgot password, & reset password: `5 request/menit` dan `30 request/jam` per IP
  - Upload file: `20 request/menit` per user/IP
- **Konsistensi & Proteksi Data:**
  - Terapkan validasi RBAC (`VIEW`, `EDIT`, `LEADER`), kepemilikan data (*ownership*), proteksi CSRF, serta *audit log* untuk tindakan administratif kritis.
  - Cegah duplikasi registrasi, verifikasi pembayaran, refund, dan *check-in*.
  - Pastikan *scheduler* melepas slot registrasi `WAITING_PAYMENT` yang kedaluwarsa maksimal **5 menit** setelah *expired*, sementara `WAITING_CONFIRMATION` tetap menahan slot hingga diputuskan Admin.
  - Sembunyikan informasi pribadi/pembayaran sensitif pada endpoint publik (*Public Runner List* & *Race Results*).

---

## 3. Catatan Pengerjaan & Deliverables

1. **Scope:** Fokus hanya pada gap MVP terhadap SRS v0.7. Abaikan fitur di luar MVP (*Virtual Challenge*, integrasi Strava/Garmin, *Article Management*, *payment gateway* otomatis, refund otomatis, dan *race timing* otomatis).
2. **Alur Kerja:** Lakukan audit dan *gap analysis* terlebih dahulu, selesaikan seluruh item **P0** sebelum **P1**, dan ajukan perubahan melalui *feature branch* serta *Pull Request* ke branch `dev`.
3. **Deliverables Akhir:**
   - *Requirement compliance matrix*
   - Ringkasan perubahan implementasi & daftar *Pull Request*
   - Daftar perubahan skema database dan kontrak API
   - Laporan hasil *automated testing* dan *manual testing* end-to-end