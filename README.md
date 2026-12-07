# eDakwat — Sistem Inventori Dakwat Pencetak

**Majlis Daerah Marang, Terengganu**

eDakwat ialah sistem aplikasi web dalaman Majlis Daerah Marang (MDM). Sistem ini mengurus stok dan permohonan dakwat pencetak bagi semua jabatan dan bahagian. Kakitangan memohon dakwat secara dalam talian, manakala Unit Teknologi Maklumat meluluskan permohonan dan memantau stok secara masa nyata.

---

## Kandungan

1. [Objektif Sistem](#objektif-sistem)
2. [Fungsi Utama](#fungsi-utama)
3. [Teknologi](#teknologi)
4. [Struktur Fail Utama](#struktur-fail-utama)
5. [Pemasangan (Persekitaran Pembangunan)](#pemasangan-persekitaran-pembangunan)
6. [Pelaksanaan Melalui Docker / Coolify](#pelaksanaan-melalui-docker--coolify)
7. [Keselamatan](#keselamatan)
8. [Pengurusan Repositori](#pengurusan-repositori)
9. [Hak Milik](#hak-milik)

---

## Objektif Sistem

- Merekod stok dakwat pencetak dengan tepat, termasuk setiap pergerakan masuk dan keluar.
- Menggantikan permohonan dakwat secara manual dengan proses dalam talian yang boleh dijejak.
- Memudahkan pemantauan penggunaan dakwat mengikut jabatan dan tempoh.
- Menyediakan resit dan laporan rasmi bagi tujuan audit.

## Fungsi Utama

### Pentadbir (Unit Teknologi Maklumat)

| Fungsi | Penerangan |
| :--- | :--- |
| Papan Pemuka | Paparan KPI, graf dakwat paling kerap digunakan dan aktiviti terkini secara langsung. |
| Pengurusan Inventori | Tambah, kemas kini dan padam rekod dakwat, termasuk gambar produk. |
| Kelulusan Permohonan | Luluskan atau tolak permohonan secara berkelompok (*batch*). |
| Sejarah & Lejar Stok | Arkib permohonan serta rekod transaksi stok masuk (`IN`) dan keluar (`OUT`). |
| Pengurusan Pengguna | Urus akaun kakitangan dan semak sejarah permohonan setiap pengguna. |
| Laporan | Resit rasmi serta laporan bulanan dan tahunan, dengan eksport ke Excel. |

### Kakitangan

| Fungsi | Penerangan |
| :--- | :--- |
| Katalog Dakwat | Carian mengikut jenama, model dan pencetak yang serasi. |
| Troli Permohonan | Mohon beberapa item sekali gus berserta sebab permohonan. |
| Status Permohonan | Pantau status permohonan secara langsung. |
| Slip Rujukan | Cetak slip rasmi bagi permohonan yang telah diluluskan. |

## Teknologi

| Komponen | Butiran |
| :--- | :--- |
| Backend | PHP 8.3 (tanpa rangka kerja), PDO dengan *prepared statements* dan transaksi |
| Pangkalan data | MySQL 8 / MariaDB |
| Antara muka | HTML5, Bootstrap 5.3, Font Awesome 6, SweetAlert2, Chart.js |
| E-mel | PHPMailer (SMTP, STARTTLS) |
| Pelaksanaan | Docker (`php:8.3-apache`) melalui Coolify |

## Struktur Fail Utama

```
├── login.php                  # Log masuk & pendaftaran kakitangan
├── admin_*.php                # Modul pentadbir
├── staff_requests.php         # Status permohonan kakitangan
├── checkout.php               # Penghantaran permohonan
├── manage_inventory.php       # Pengurusan stok
├── generate_*.php             # Resit dan laporan
├── db.php / csrf.php          # Sambungan pangkalan data & perlindungan CSRF
├── mailer.php                 # Fungsi bantuan e-mel
├── uploads/                   # Gambar produk (storan kekal)
├── Dockerfile                 # Imej Docker untuk Coolify
└── docker/                    # Konfigurasi khusus Docker
```

## Pemasangan (Persekitaran Pembangunan)

1. Klon repositori ke dalam folder pelayan web tempatan, contohnya WAMP atau XAMPP:
   ```bash
   git clone https://github.com/mdm-mrg/ink-inventory-system.git
   ```
2. Cipta pangkalan data MySQL dan import skema pangkalan data (diperoleh daripada Unit Teknologi Maklumat).
3. Cipta fail `config.php` di folder utama, mengandungi tetapan pangkalan data (`db`) dan SMTP (`smtp`). Fail ini **tidak** disimpan dalam repositori.
4. Buka aplikasi melalui pelayar, contohnya `http://localhost/ink-system`.

## Pelaksanaan Melalui Docker / Coolify

Imej Docker membaca konfigurasi daripada pembolehubah persekitaran. Oleh itu, tiada maklumat sulit disimpan dalam kod.

| Pembolehubah | Keterangan |
| :--- | :--- |
| `DB_HOST` | Hos pangkalan data |
| `DB_DATABASE` | Nama pangkalan data |
| `DB_USERNAME` | Pengguna pangkalan data |
| `DB_PASSWORD` | Kata laluan pangkalan data |
| `SMTP_HOST` | Pelayan SMTP |
| `SMTP_PORT` | Port SMTP (contoh: `587`) |
| `SMTP_ENCRYPTION` | Jenis penyulitan (contoh: `tls`) |
| `SMTP_USERNAME` | Pengguna SMTP |
| `SMTP_PASSWORD` | Kata laluan SMTP |
| `SMTP_FROM_EMAIL` | Alamat e-mel penghantar |
| `SMTP_FROM_NAME` | Nama penghantar |

**Storan kekal:** folder `/var/www/html/uploads` mesti dipetakan kepada volum kekal supaya gambar produk tidak hilang semasa *redeploy*.

**Langkah kemas kini:** tolak (*push*) perubahan ke repositori rasmi, kemudian klik **Redeploy** di Coolify.

## Keselamatan

- Fail `config.php`, salinan pangkalan data (`*.sql`) dan kandungan `uploads/` **tidak boleh** dimuat naik ke repositori.
- Semua borang dilindungi token CSRF, dan semua pertanyaan pangkalan data menggunakan *prepared statements*.
- Kata laluan pengguna disimpan dalam bentuk cincang (`password_hash`).
- Ralat pangkalan data direkodkan dalam log pelayan dan tidak dipaparkan kepada pengguna.
- Sebarang isu keselamatan hendaklah dilaporkan terus kepada Unit Teknologi Maklumat MDM, dan **bukan** melalui *Issues* awam.

## Pengurusan Repositori

| Repositori | Kegunaan |
| :--- | :--- |
| `mdm-mrg/ink-system` | Repositori rasmi Majlis. Coolify membina dan melaksanakan aplikasi daripada repositori ini. |

## Hak Milik

© Majlis Daerah Marang. Hak cipta terpelihara.

Sistem ini dibangunkan secara dalaman untuk kegunaan rasmi Majlis Daerah Marang. Sebarang penggunaan, penyalinan atau pengedaran tanpa kebenaran bertulis Majlis adalah tidak dibenarkan.
