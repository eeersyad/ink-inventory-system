# Analisis Mendalam: Sistem Inventori Dakwat Printer (MDM)

Dokumen ini mengandungi analisis lengkap bagi **Sistem Inventori Dakwat Printer** yang dibangunkan untuk **Majlis Daerah Marang (MDM), Terengganu** (`C:\Users\qayyu\Desktop\ink-system`).

---

## 1. Gambaran Keseluruhan Sistem

Sistem ini ialah aplikasi web pengurusan inventori dan permohonan dakwat pencetak (*printer ink*) dengan **2 peranan pengguna (RBAC)**:

- **Admin (Pentadbir IT):**
  - Mengurus stok dakwat (CRUD + muat naik gambar).
  - Memantau KPI dashboard, graf penggunaan, dan aktiviti terkini secara langsung.
  - Meluluskan atau menolak permohonan dakwat secara *batch*.
  - Menyemak arkib sejarah permohonan dan lejar transaksi stok (`IN`/`OUT`).
  - Mengurus akaun pengguna (CRUD, tukar kata laluan bukan admin, dan semak sejarah permohonan pengguna).
  - Menjana resit rasmi cetakan dan laporan bulanan/tahunan (termasuk eksport ke Excel).
- **Staff (Kakitangan):**
  - Melayari katalog dakwat mengikut jenama, model, dan keserasian pencetak.
  - Memasukkan item ke dalam troli (*cart*) dan menghantar permohonan secara *batch* beserta sebab permohonan.
  - Memantau status permohonan secara langsung bersama butiran dan sebab permohonan.
  - Mencetak slip rujukan rasmi bagi permohonan yang diluluskan.

---

## 2. Tech Stack

| Lapisan | Teknologi / Pustaka | Butiran |
| :--- | :--- | :--- |
| **Backend** | **Native PHP** (Procedural) | Tanpa framework; menggunakan PHP Sessions untuk pengesahan & troli. |
| **Pangkalan Data** | **MySQL / MariaDB** via **PDO** | Menggunakan *Prepared Statements* & *Transactions* (`FOR UPDATE`). |
| **Persekitaran Pelayan** | **WAMP** (Lokal) / **InfinityFree** (Hosting) | Konfigurasi DB & SMTP dipusatkan dalam `config.php`. |
| **Frontend UI** | **HTML5, CSS3, Bootstrap 5.3.0** | Dimuat melalui CDN (`cdn.jsdelivr.net`), responsif untuk desktop & mudah alih. |
| **Ikon** | **Font Awesome 6.4.0** | Dimuat melalui CDN (`cdnjs.cloudflare.com`). |
| **Notifikasi UI** | **SweetAlert2 v11** | Untuk pop-up pengesahan, ralat, dan status berjaya. |
| **Visualisasi Data** | **Chart.js** | Digunakan pada `admin_dashboard.php` untuk graf dakwat paling kerap digunakan. |
| **Komunikasi Live** | **Vanilla JS (`fetch` AJAX Polling)** | Memanggil `api_admin_live.php` & `api_staff_live.php` untuk kemas kini masa nyata. |
| **Emel / SMTP** | **PHPMailer v7.1.1** (Manual include) | Dikonfigurasi melalui helper `mailer.php` & `config.php` (`STARTTLS` port 587). |
| **Laporan & Cetakan** | **HTML Print (`@media print`) & HTML-to-Excel (`.xls`)** | Menggunakan CSS print dan header `application/vnd.ms-excel`. |

---

## 3. Seni Bina & Struktur Fail

### A. Konfigurasi, Pengesahan & Helper
- `config.php` — Tetapan berpusat pangkalan data (`db`) dan SMTP (`smtp`). *(Jangan muat naik ke repositori awam.)*
- `db.php` — Sambungan PDO ke MySQL menggunakan `config.php` serta header `Cache-Control: no-store`.
- `mailer.php` — Fungsi helper `createMailer()` untuk menjana instance PHPMailer daripada `config.php`.
- `index.php` — Redirect terus ke halaman log masuk.
- `login.php` — Log masuk (menyokong No. IC atau `username` seperti `admin`, butang ikon mata lihat kata laluan, `session_regenerate_id(true)`, auto-upgrade kata laluan *plain-text* kepada `password_hash()`) & pendaftaran staf baharu (14 jabatan/bahagian MDM).
- `logout.php` — Menamatkan sesi pengguna.

### B. Modul Admin
- `admin_dashboard.php` — Paparan KPI (Jumlah Jenama, Jumlah Stok, Permohonan Tertunda, Keluaran Bulanan), graf Chart.js, dan aktiviti terkini.
- `admin_inventory.php` & `manage_inventory.php` — Pengurusan CRUD inventori, muat naik gambar dakwat ke folder `uploads/` (menyokong `jpg, png, jpeg, gif, webp, heic, heif`), auto-log transaksi `IN`/`OUT`, serta auto-padam model induk jika tiada lagi varian warna.
- `admin_requests.php` & `update_request.php` — Semakan dan kelulusan/penolakan permohonan secara *batch* (`REQ-001`, dll.), penolakan stok secara atomik, amaran stok rendah (`< 10 unit`), dan penghantaran emel HTML kepada staf.
- `admin_request_history.php` — Arkib sejarah permohonan.
- `admin_transactions.php` — Lejar penuh pergerakan stok masuk (`IN`) dan keluar (`OUT`).
- `admin_users.php` & `manage_users.php` — Pengurusan pengguna (senarai, carian pantas, CRUD penuh, tukar kata laluan bagi pengguna bukan admin, serta modal sejarah permohonan & sebab bagi setiap pengguna).

### C. Modul Staf
- `staff_dashboard.php` — Katalog inventori dakwat dengan gambar, baki stok langsung, dan butang tambah ke troli.
- `staff_requests.php` — Senarai permohonan staf beserta status semasa (`pending`, `accepted`, `rejected`), butiran dakwat, dan sebab permohonan.
- `cart_api.php` — API JSON berasaskan `$_SESSION['cart']` (`add`, `get`, `remove`, `clear`) dengan kawalan had stok maksimum.
- `checkout.php` — Menjana `batch_id` berurutan (`REQ-001`, `REQ-002`, ...), menyimpan semua item troli ke jadual `requests`, dan menghantar notifikasi emel kepada semua Admin.

### D. API Kemas Kini Langsung (Real-Time)
- `api_admin_live.php` — API JSON untuk *polling* KPI dashboard dan senarai permohonan tertunda Admin.
- `api_staff_live.php` — API JSON untuk *polling* baki inventori dan status permohonan Staf (termasuk sebab permohonan).

### E. Penjanaan Dokumen & Laporan
- `generate_receipt.php` — Resit rasmi cetakan Admin (lengkap dengan baki stok semasa & ruang tandatangan).
- `generate_staff_receipt.php` — Slip rujukan cetakan Staf (dengan kawalan pemilik `r.user_id = ?`).
- `generate_report.php` — Laporan rasmi inventori mengikut tahun/bulan dengan rumusan *insights* serta eksport ke Excel (`.xls`).

---

## 4. Skema Pangkalan Data

Terdapat **5 jadual utama**:

1. **`users`**
   - `id` (PK, No. IC 12 digit tanpa sengkang)
   - `username` (`VARCHAR(50) NULL UNIQUE`, opsyenal — cth. `'admin'`)
   - `password` (bcrypt hash via `password_hash`)
   - `role` (`'admin'` / `'staff'`)
   - `name`, `position`, `department`, `email`
2. **`ink_models`**
   - `model_id` (PK), `brand`, `model_name`, `printer_compatibility`
3. **`ink_colours`**
   - `colour_id` (PK), `model_id` (FK -> `ink_models`), `colour`, `quantity`, `image_path`
4. **`requests`**
   - `id` (PK), `batch_id` (cth: `REQ-001`), `user_id` (FK -> `users`), `colour_id` (FK -> `ink_colours`), `quantity_requested`, `status` (`'pending'` / `'accepted'` / `'rejected'`), `reason`, `request_date`
5. **`ink_transactions`**
   - `id` (PK), `colour_id` (FK -> `ink_colours`), `type` (`'IN'` / `'OUT'`), `quantity`, `transaction_date`

---

## 5. Kekuatan Sistem

- **Kawalan Konkurensi:** `update_request.php` menggunakan `SELECT quantity ... FOR UPDATE` di dalam transaksi PDO (`beginTransaction` / `commit` / `rollBack`) bagi mengelakkan stok menjadi negatif apabila berlaku kelulusan serentak.
- **Prepared Statements Menyeluruh:** Melindungi sistem daripada *SQL Injection*.
- **Notifikasi Emel Automatik 3-Hala:**
  1. Staf buat permohonan -> Emel kepada semua Admin.
  2. Admin lulus/tolak -> Emel HTML profesional kepada Staf.
  3. Stok jatuh bawah 10 unit -> Emel amaran stok rendah kepada semua Admin.
- **UX Konsisten & Responsif:** Reka bentuk seragam (Bootstrap 5 + navbar animasi + offcanvas mudah alih + SweetAlert2), sokongan muat naik gambar telefon (`HEIC`/`HEIF`), dan cetakan resit kemas dengan `@media print`.

---

## 6. Penambahbaikan yang Telah Dilaksanakan

- [x] Memadam fail legasi yang tidak lagi digunakan (`sse_requests.php`, `sse_staff.php`, `process_request.php`).
- [x] Memusatkan konfigurasi DB & SMTP ke `config.php` dan fungsi penghantaran emel ke `mailer.php`.
- [x] Membaiki bug mesej emel stok rendah (`$message .=`) di `update_request.php` dan menyeragamkan tetapan SMTP.
- [x] Menambah `session_regenerate_id(true)` di `login.php` untuk perlindungan *Session Fixation*.
- [x] Menyokong log masuk menggunakan `username` (seperti `admin`) selain No. IC, serta butang ikon mata lihat kata laluan.
- [x] Menambah modul **Pengurusan Pengguna** (`admin_users.php` & `manage_users.php`) dengan CRUD, reset kata laluan staf, dan semakan rekod permohonan pengguna.
- [x] Memaparkan **sebab permohonan** pada halaman `staff_requests.php`.
- [x] Menambah **perlindungan CSRF** (`csrf.php`) pada semua borang `POST` dan permintaan AJAX.
- [x] Menambah **pengesahan MIME sebenar** (`finfo_file`) untuk muat naik gambar di `manage_inventory.php`.
- [x] Memindahkan penjanaan `batch_id` (`REQ-001`) ke dalam transaksi PDO dengan `FOR UPDATE` di `checkout.php`.
- [x] Menukar redirect di `index.php` kepada `Location: login.php` (serasi WAMP & root domain hosting).
