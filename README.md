# 🏦 Modul Bank Sampah — OpenSID

> **Versi:** 1.1.0  
> **License:** GPL V3  
> **PHP:** ≥ 8.4 | **Laravel:** 13.x | **OpenSID:** Premium 2026  
> **Target:** Database gabungan (multi-des)  
> **Updated:** 10 Desember 2026

---

## 📊 Statistik Modul

| Komponen | Jumlah | Keterangan |
|----------|--------|------------|
| **PHP Files** | 83 | Controllers, Models, Services, Enums, Exceptions, Helpers, Providers (di luar test) |
| **Blade Views** | 24 | Admin backend + frontend warga (share-confirm & dashboard nasabah) |
| **Test Files** | 14 | Unit & Feature tests |
| **Test Cases** | 110 | Dijalankan via harness standalone (phpunit + SQLite in-memory) |
| **Database Tables** | 8 | `bank_sampah_*` (warga_settings & kolom potongan sudah dihapus) |
| **Routes** | 56 | Admin (47) + Warga (4) + AJAX (5) |
| **Migrations** | 5 | Termasuk perapihan index & drop kolom mati |
| **Seeders** | 5 | Modul, Settings, Kategori, Sampah, (demo) |
| **Services** | 9 | Action transaksi, Security, ShareLink, QR, Laporan, Notifier, Identitas |
| **Enums / Exceptions** | 2 / 4 | `TipeTransaksiEnum`, `RewardTipeEnum` + 4 exception domain |
| **Form Requests** | 8 | Validasi terpusat via helper `bank_sampah_request()` |
| **Middleware** | 0 | Auth & hak akses ditangani core (`AdminModulController` + `isCan`) |

---

## 📋 Daftar Isi

1. [Ringkasan](#ringkasan)
2. [Fitur](#fitur)
3. [Arsitektur & Struktur File](#arsitektur)
4. [Database Schema](#database)
5. [Relasi Antar Tabel](#relasi)
6. [Routes](#routes)
7. [Controllers](#controllers)
8. [Models & Scopes](#models)
9. [Views](#views)
10. [Helpers & Libraries](#helpers)
11. [Middleware](#middleware)
12. [Configuration](#config)
13. [Seeder](#seeder)
14. [Security Features](#security)
15. [config_id Pattern](#config-id)
16. [Unit Tests](#tests)
17. [Instalasi](#instalasi)
18. [Panduan Development](#development)
19. [Known Issues & Roadmap](#roadmap)

---

## Ringkasan

Modul Bank Sampah adalah modul OpenSID untuk mengelola sistem bank sampah desa. Modul ini memungkinkan desa untuk:

- Mendaftarkan nasabah (member) bank sampah
- Mencatat transaksi setor dan tarik sampah
- Mengelola kategori dan jenis sampah
- Mengelola lokasi/TPS bank sampah
- Sistem reward poin untuk nasabah
- Dashboard nasabah (warga) via web
- Laporan transaksi harian dan bulanan
- Cetak struk transaksi (thermal & A4)
- Cetak kartu nasabah dengan QR code

**Arsitektur:** Module-based (Laravel Modules) dengan CI3 bridge untuk kompatibilitas OpenSID.

---

## Fitur

### Admin Backend
| Fitur | Deskripsi | Status |
|-------|-----------|--------|
| **Dashboard** | Statistik nasabah, transaksi, saldo kas, grafik 12 bulan | ✅ |
| **Kategori Sampah** | CRUD kategori dengan badge bawaan/desa | ✅ |
| **Jenis Sampah** | CRUD jenis sampah per kategori, harga beli/jual, stok | ✅ |
| **Nasabah/Member** | CRUD nasabah, select dari data penduduk atau manual | ✅ |
| **Transaksi Setor** | Form multi-item, auto-hitung total & poin | ✅ |
| **Transaksi Tarik** | Form tarik saldo | ✅ |
| **Struk Transaksi** | Cetak struk thermal (58mm/80mm) atau A4 | ✅ |
| **Kartu Nasabah** | Cetak kartu dengan QR code lokal dari TCPDF (tanpa CDN, tanpa saldo, dan tanpa data member di QR) | ✅ |
| **Lokasi/TPS** | CRUD lokasi penampungan sampah | ✅ |
| **Reward & Poin** | Kelola poin reward, tukar poin | ✅ |
| **Laporan** | Rekap harian, per jenis, per lokasi, export CSV | ✅ |
| **Pengaturan** | Aktif/nonaktif dashboard warga | ✅ |

### Dashboard Warga (Public)
| Fitur | Deskripsi | Status |
|-------|-----------|--------|
| **Login** | Akses sementara hanya melalui tautan share-link dari petugas; login Layanan Mandiri belum tersedia | ⚠️ |
| **PIN Verification** | Belum tersedia di dashboard warga | ⚠️ |
| **Info Nasabah** | Data diri, saldo, poin, dan riwayat setelah tautan share-link ditukar | ✅ |
| **Share Link** | Token satu kali, kedaluwarsa 1 jam; GET hanya preview, POST menukar token, sesi berakhir setelah 30 menit tidak aktif | ✅ |

---

## Arsitektur

```
Modules/BankSampah/
├── Config/
│   └── config.php                          # Konfigurasi modul
├── Database/
│   ├── Migrations/                          # 5 file
│   │   ├── 2026_08_29_000000_create_bank_sampah_akses_modul_table.php
│   │   ├── 2026_08_29_000001_create_bank_sampah_tables.php   # 8 tabel utama
│   │   ├── 2026_10_26_000001_add_index_transaksi_periode.php
│   │   ├── 2026_12_09_000001_perapihan_index_bank_sampah.php
│   │   └── 2026_12_10_000001_drop_potongan_bank_sampah.php
│   └── Seeders/
│       ├── BankSampahSeeder.php             # Orkestrator (memanggil seeder lain)
│       ├── KategoriSeeder.php               # Kategori bawaan (updateOrCreate per desa)
│       ├── SampahSeeder.php                 # Jenis sampah bawaan (harga 0 — set tiap desa)
│       ├── SettingSeeder.php                # Pengaturan modul (Pengaturan Aplikasi)
│       └── ModulSeeder.php                  # Registrasi menu navigasi
├── Enums/
│   ├── TipeTransaksiEnum.php                # SETOR / TARIK (cast kolom `tipe`)
│   └── RewardTipeEnum.php                   # ADD / TUKAR (cast kolom `tipe`)
├── Exceptions/
│   ├── NasabahNonaktifException.php
│   ├── SampahNonaktifException.php
│   ├── SaldoTidakCukupException.php
│   └── PoinTidakCukupException.php
├── Helpers/
│   └── banksampah_helper.php                # 9 fungsi: rupiah/berat, safe_like,
│                                           # sanitasi CSV, label enum, hari/bulan
│                                           # (delegasi core), bank_sampah_request()
├── Http/
│   ├── Controllers/
│   │   ├── BackEnd/                         # 12 controller
│   │   │   ├── DashboardController.php
│   │   │   ├── KategoriController.php
│   │   │   ├── LaporanController.php
│   │   │   ├── LokasiController.php
│   │   │   ├── MemberController.php
│   │   │   ├── MemberAjaxController.php     # AJAX penduduk (D-004)
│   │   │   ├── MemberAkunController.php     # PIN + share-link
│   │   │   ├── MemberInfoController.php     # Detail + cetak kartu
│   │   │   ├── RewardController.php
│   │   │   ├── SampahController.php
│   │   │   ├── TransaksiController.php      # Alur setor/tarik (214 baris)
│   │   │   └── TransaksiAjaxController.php  # AJAX select2 (D-004)
│   │   └── FrontEnd/
│   │       └── WargaController.php          # Dashboard nasabah + akses share-link
│   └── Requests/                            # 8 FormRequest — divalidasi manual via
│       └── …                                # helper bank_sampah_request() (router
│                                           # hybrid inti tidak inject FormRequest)
├── Models/                                  # 7 model (App\Traits\Author + ConfigId)
│   └── KategoriModel … TransaksiModel       # scopeAktif, cast enum, atomic saldo/stok
├── Providers/
│   └── BankSampahServiceProvider.php        # Register routes, views, helper, menu
├── Routes/
│   └── web.php                              # 56 route (Admin 47 + Warga 4 + AJAX 5)
├── Services/                                # 9 service — logic bisnis di luar controller
│   ├── BankSampahQrCode.php                 # QR SVG lokal (TCPDF core, tanpa CDN)
│   ├── IdentitasBankSampah.php
│   ├── LaporanBankSampah.php                # Agregasi + periode + rentangBulan (single source)
│   ├── ProsesSetorAction.php
│   ├── ProsesTarikAction.php
│   ├── TukarPoinAction.php
│   ├── SecurityManager.php                  # Rate limit, hash PIN, token, audit log
│   ├── ShareLinkSession.php
│   └── TransaksiNotifier.php                # Notifikasi in-app + flush cache dashboard
├── tests/                                   # 14 file — 110 test case
│   ├── TestCase.php                         # Adaptif: app penuh atau harness Capsule
│   ├── Feature/Modules/BankSampah/          # 8 feature test
│   └── Unit/Modules/BankSampah/             # 6 unit test (Models, Helpers, Security)
├── Views/
│   ├── backend/                             # 22 view admin
│   │   ├── dashboard.blade.php
│   │   ├── kategori/    (index, form)
│   │   ├── laporan/     (index, cetak_pdf)
│   │   ├── lokasi/      (index, form)
│   │   ├── member/      (index, form, detail, kartu)
│   │   ├── reward/      (index, form_tukar, riwayat)
│   │   ├── sampah/      (index, form)
│   │   └── transaksi/   (index, form_setor, form_tarik, detail, struk_thermal, struk_a4)
│   └── frontend/warga/                      # 2 view publik
│       ├── index.blade.php                  # Dashboard nasabah (aset lokal, tanpa CDN)
│       └── share-confirm.blade.php
├── .github/workflows/                       # ci.yml, phpcs.yml, quality.yml, release.yml
├── build-release.sh                         # ZIP rilis (wrapper + penanda .PLAIN-UNENCRYPTED)
├── composer.json                            # script `fix` (php-cs-fixer + prettier blade)
├── package.json / .prettierrc.json          # prettier + plugin Blade
├── .php-cs-fixer.php / rector.php           # konfigurasi kualitas kode
├── .gitattributes                           # export-ignore berkas pengembangan
├── module.json
└── README.md                                # Dokumentasi ini
```

---

## Database Schema

### 8 Tabel

#### 1. `bank_sampah_kategori` (9 kolom)
Kategori jenis sampah.

| Kolom | Tipe | Key | Default |
|-------|------|-----|---------|
| `id` | INT AUTO_INCREMENT | PRI | — |
| `config_id` | INT | MUL, FK→config | NULL |
| `nama` | VARCHAR(100) | UNI(config_id) | — |
| `keterangan` | TEXT | | NULL |
| `is_default` | TINYINT | | 0 |
| `sumber` | VARCHAR(20) | | 'system' |
| `aktif` | TINYINT | | 1 |
| `created_at` | TIMESTAMP | | NOW() |
| `updated_at` | TIMESTAMP | | NOW() |

#### 2. `bank_sampah_sampah` (13 kolom)
Jenis sampah beserta harga.

| Kolom | Tipe | Key | Default |
|-------|------|-----|---------|
| `id` | INT AUTO_INCREMENT | PRI | — |
| `config_id` | INT | MUL, FK→config | NULL |
| `kategori_id` | INT | MUL, FK→kategori | — |
| `nama` | VARCHAR(150) | UNI(config_id,kategori_id) | — |
| `satuan` | VARCHAR(20) | | 'kg' |
| `harga_beli` | DECIMAL(15,2) | | 0 |
| `harga_jual` | DECIMAL(15,2) | | 0 |
| `stok` | DECIMAL(10,2) | | 0 |
| `aktif` | TINYINT | | 1 |
| `is_default` | TINYINT | | 0 |
| `sumber` | VARCHAR(20) | | 'system' |
| `created_at` | TIMESTAMP | | NOW() |
| `updated_at` | TIMESTAMP | | NOW() |

#### 3. `bank_sampah_lokasi` (12 kolom)
Lokasi/TPS bank sampah.

| Kolom | Tipe | Key | Default |
|-------|------|-----|---------|
| `id` | INT AUTO_INCREMENT | PRI | — |
| `config_id` | INT | MUL, FK→config | NULL |
| `nama` | VARCHAR(150) | | — |
| `kode` | VARCHAR(20) | UNI(config_id) | — |
| `alamat` | TEXT | | NULL |
| `penanggung_jawab` | VARCHAR(150) | | NULL |
| `no_hp` | VARCHAR(20) | | NULL |
| `aktif` | TINYINT | | 1 |
| `is_default` | TINYINT | | 0 |
| `sumber` | VARCHAR(20) | | 'system' |
| `created_at` | TIMESTAMP | | NOW() |
| `updated_at` | TIMESTAMP | | NOW() |

#### 4. `bank_sampah_member` (15 kolom)
Nasabah bank sampah.

| Kolom | Tipe | Key | Default |
|-------|------|-----|---------|
| `id` | INT AUTO_INCREMENT | PRI | — |
| `config_id` | INT | MUL, FK→config | NULL |
| `uuid` | VARCHAR(36) | UNI | — |
| `no_member` | VARCHAR(20) | UNI(config_id) | — |
| `nama` | VARCHAR(150) | | — |
| `alamat` | TEXT | | NULL |
| `no_hp` | VARCHAR(20) | | NULL |
| `pin` | VARCHAR(255) | | NULL |
| `penduduk_id` | INT | | NULL |
| `lokasi_id` | INT | MUL, FK→lokasi | NULL |
| `saldo` | DECIMAL(15,2) | | 0 |
| `poin` | INT | | 0 |
| `aktif` | TINYINT | | 1 |
| `created_at` | TIMESTAMP | | NOW() |
| `updated_at` | TIMESTAMP | | NOW() |

#### 5. `bank_sampah_transaksi` (14 kolom)
Transaksi setor/tarik.

| Kolom | Tipe | Key | Default |
|-------|------|-----|---------|
| `id` | INT AUTO_INCREMENT | PRI | — |
| `config_id` | INT | MUL, FK→config | NULL |
| `no_transaksi` | VARCHAR(30) | UNI(config_id) | — |
| `member_id` | INT | MUL, FK→member | — |
| `lokasi_id` | INT | MUL, FK→lokasi | NULL |
| `tipe` | ENUM('setor','tarik') | | — |
| `total` | DECIMAL(15,2) | | 0 |
| `bayar` | DECIMAL(15,2) | | 0 |
| `poin` | INT | | 0 |
| `keterangan` | TEXT | | NULL |
| `user_id` | INT | | NULL |
| `created_at` | TIMESTAMP | | NOW() |
| `updated_at` | TIMESTAMP | | NOW() |

#### 6. `bank_sampah_transaksi_detail` (8 kolom)
Detail item transaksi.

| Kolom | Tipe | Key | Default |
|-------|------|-----|---------|
| `id` | INT AUTO_INCREMENT | PRI | — |
| `transaksi_id` | INT | MUL, FK→transaksi | — |
| `sampah_id` | INT | MUL, FK→sampah | — |
| `berat` | DECIMAL(10,2) | | 0 |
| `harga` | DECIMAL(15,2) | | 0 |
| `subtotal` | DECIMAL(15,2) | | 0 |
| `created_at` | TIMESTAMP | | NOW() |
| `updated_at` | TIMESTAMP | | NOW() |

#### 7. `bank_sampah_reward` (9 kolom)
Riwayat reward/poin.

| Kolom | Tipe | Key | Default |
|-------|------|-----|---------|
| `id` | INT AUTO_INCREMENT | PRI | — |
| `config_id` | INT | MUL, FK→config | NULL |
| `member_id` | INT | MUL, FK→member | — |
| `transaksi_id` | INT | MUL, FK→transaksi | NULL |
| `tipe` | ENUM('add','tukar') | | — |
| `poin` | INT | | — |
| `keterangan` | VARCHAR(255) | | NULL |
| `created_at` | TIMESTAMP | | NOW() |
| `updated_at` | TIMESTAMP | | NOW() |

#### 8. `bank_sampah_audit_log` (9 kolom)
Log audit keamanan.

| Kolom | Tipe | Key | Default |
|-------|------|-----|---------|
| `id` | BIGINT AUTO_INCREMENT | PRI | — |
| `config_id` | INT | MUL, FK→config | NULL |
| `event` | VARCHAR(100) | IDX | — |
| `user_id` | INT | | NULL |
| `ip_address` | VARCHAR(45) | | NULL |
| `user_agent` | VARCHAR(500) | | NULL |
| `data` | JSON | | NULL |
| `created_at` | TIMESTAMP | | NOW() |
| `updated_at` | TIMESTAMP | | NOW() |

---

## Relasi Antar Tabel

```
config (1) ──────< (N) bank_sampah_kategori
config (1) ──────< (N) bank_sampah_sampah
config (1) ──────< (N) bank_sampah_lokasi
config (1) ──────< (N) bank_sampah_member
config (1) ──────< (N) bank_sampah_transaksi
config (1) ──────< (N) bank_sampah_reward
config (1) ──────< (N) bank_sampah_audit_log

bank_sampah_kategori (1) ──────< (N) bank_sampah_sampah
bank_sampah_lokasi (1) ──────< (N) bank_sampah_member
bank_sampah_lokasi (1) ──────< (N) bank_sampah_transaksi
bank_sampah_member (1) ──────< (N) bank_sampah_transaksi
bank_sampah_member (1) ──────< (N) bank_sampah_reward
bank_sampah_transaksi (1) ────< (N) bank_sampah_transaksi_detail
bank_sampah_transaksi (1) ───── (N) bank_sampah_reward
bank_sampah_sampah (1) ──────< (N) bank_sampah_transaksi_detail

tweb_penduduk (1) ───────────── (N) bank_sampah_member (via penduduk_id)
```

---

## Routes

### Admin Routes (Auth Required)
Prefix: `bank-sampah/` | Auth: core (`AdminModulController` + `isCan`)

| Method | URL | Controller | Keterangan |
|--------|-----|-----------|------------|
| GET | `/` | Dashboard@index | Dashboard utama |
| GET | `dashboard` | Dashboard@index | Dashboard (alt) |
| **Kategori** | | | |
| GET | `kategori-sampah` | Kategori@index | Daftar kategori |
| GET | `kategori-sampah/tambah` | Kategori@create | Form tambah |
| POST | `kategori-sampah/simpan` | Kategori@store | Simpan baru |
| GET | `kategori-sampah/ubah/{id}` | Kategori@edit | Form edit |
| POST | `kategori-sampah/update/{id}` | Kategori@update | Update |
| POST | `kategori-sampah/hapus/{id}` | Kategori@destroy | Hapus |
| **Jenis Sampah** | | | |
| GET | `jenis-sampah` | Sampah@index | Daftar jenis |
| GET | `jenis-sampah/tambah` | Sampah@create | Form tambah |
| POST | `jenis-sampah/simpan` | Sampah@store | Simpan baru |
| GET | `jenis-sampah/ubah/{id}` | Sampah@edit | Form edit |
| POST | `jenis-sampah/update/{id}` | Sampah@update | Update |
| POST | `jenis-sampah/hapus/{id}` | Sampah@destroy | Hapus |
| **Nasabah** | | | |
| GET | `member` | Member@index | Daftar nasabah |
| GET | `member/tambah` | Member@create | Form tambah |
| POST | `member/simpan` | Member@store | Simpan baru |
| GET | `member/ubah/{id}` | Member@edit | Form edit |
| POST | `member/update/{id}` | Member@update | Update |
| POST | `member/hapus/{id}` | Member@destroy | Hapus |
| GET | `member/detail/{id}` | Member@detail | Detail + riwayat |
| GET | `member/kartu/{id}` | Member@cetakKartu | Cetak kartu |
| **Transaksi** | | | |
| GET | `transaksi` | Transaksi@index | Daftar transaksi |
| GET | `transaksi/setor` | Transaksi@formSetor | Form setor |
| POST | `transaksi/proses-setor` | Transaksi@prosesSetor | Proses setor |
| GET | `transaksi/tarik` | Transaksi@formTarik | Form tarik |
| POST | `transaksi/proses-tarik` | Transaksi@prosesTarik | Proses tarik |
| GET | `transaksi/detail/{id}` | Transaksi@detail | Detail transaksi |
| GET | `transaksi/struk/{id}` | Transaksi@cetakStruk | Cetak struk |
| **Lokasi** | | | |
| GET | `lokasi` | Lokasi@index | Daftar lokasi |
| GET | `lokasi/tambah` | Lokasi@create | Form tambah |
| POST | `lokasi/simpan` | Lokasi@store | Simpan baru |
| GET | `lokasi/ubah/{id}` | Lokasi@edit | Form edit |
| POST | `lokasi/update/{id}` | Lokasi@update | Update |
| POST | `lokasi/hapus/{id}` | Lokasi@destroy | Hapus |
| **Reward** | | | |
| GET | `reward` | Reward@index | Dashboard reward |
| GET | `reward/tukar/{id}` | Reward@formTukar | Form tukar |
| POST | `reward/proses-tukar/{id}` | Reward@prosesTukar | Proses tukar |
| GET | `reward/riwayat/{id}` | Reward@riwayat | Riwayat poin |
| **Laporan** | | | |
| GET | `laporan` | Laporan@index | Halaman laporan |
| GET | `laporan/export-pdf` | Laporan@exportPdf | Export PDF |
| GET | `laporan/export-csv` | Laporan@exportCsv | Export CSV |
| **Pengaturan** | | | |
| GET | `pengaturan` | Pengaturan@index | Pengaturan |
| POST | `pengaturan/update-warga` | Pengaturan@updateWarga | Update warga |
| **Member Management** | | | |
| POST | `member/revoke-share-link/{id}` | MemberAkunController@revokeShareLink | Cabut tautan share aktif |
| POST | `member/reset-uuid/{id}` | MemberAkunController@revokeShareLink | Alias kompatibilitas untuk pencabutan tautan |
| POST | `member/set-pin/{id}` | MemberAkunController@setPin | Set PIN Layanan Mandiri |
| POST | `member/share-link/{id}` | MemberAkunController@shareLink | Generate tautan share |
| **AJAX** | | | |
| GET | `ajax/member` | Transaksi@getMember | Data member JSON |
| GET | `ajax/sampah` | Transaksi@getSampah | Data sampah JSON |
| GET | `ajax/penduduk` | Member@ajaxPenduduk | Cari penduduk |
| GET | `ajax/penduduk/{id}` | Member@ajaxPendudukDetail | Detail penduduk |

### Warga Routes (Public)
Prefix: `bank-sampah/warga/` | Middleware: `web`

| Method | URL | Controller | Keterangan |
|--------|-----|-----------|------------|
| GET | `/` | WargaController@index | Dashboard warga (sesi share-link aktif) |
| POST | `logout` | WargaController@logout | Logout sesi share-link |
| GET | `share/{token}` | WargaController@shareAccess | Preview; tidak mengonsumsi token |
| POST | `share` | WargaController@exchangeShareToken | Tukar token sekali pakai; CSRF + batas 10 percobaan/15 menit per IP |

---

## Controllers

### DashboardController
- **Index:** Statistik nasabah aktif, transaksi hari ini, setoran/tarikan bulanan, saldo kas, stok, lokasi, 10 transaksi terakhir, grafik 12 bulan
- **Cache:** 5 menit per config_id + bulan/tahun
- **Query:** Scoping desa otomatis via global scope trait `App\Traits\ConfigId` (dipakai semua model)

### KategoriController
- **CRUD:** Kategori sampah dengan badge "Bawaan"/"Desa"
- **Proteksi:** Data bawaan (`is_default=1`) tidak bisa dihapus
- **Unique:** `nama` unik per desa

### SampahController
- **CRUD:** Jenis sampah per kategori dengan badge
- **Proteksi:** Sama seperti kategori
- **Unique:** `nama` unik per kategori per desa

### MemberController
- **CRUD:** Nasabah dengan select dari `tweb_penduduk` atau manual
- **Unique:** `no_member` unik per desa; dibuat server dalam transaksi insert dengan row lock desa
- **Form:** GET hanya menampilkan bahwa nomor dibuat saat simpan; tidak memesan nomor
- **Unique:** `no_member` unik per desa (thread-safe)
- **DataTables:** `withCount('transaksi')` untuk aksi hapus, tanpa query relasi per baris
- **Kartu:** Generate kartu HTML dengan QR code — QR memuat URL dashboard (bukan no_member), saldo tidak dicetak
- **AJAX:** Autocomplete penduduk

### TransaksiController
- **Setor:** Multi-item, auto-hitung total, poin, update stok & saldo (atomic)
- **Tarik:** Cek saldo cukup, kurangi saldo (atomic)
- **Struk:** Render thermal atau A4
- **Race Condition:** `generateNoTransaksi()` pakai `DB::transaction() + lockForUpdate()`

### LokasiController
- **CRUD:** Lokasi/TPS dengan badge
- **Unique:** `kode` unik per desa

### RewardController
- **Index:** Dashboard poin semua nasabah + riwayat terakhir
- **Tukar:** Validasi minimal poin, proses tukar (atomic)
- **Riwayat:** Riwayat poin per nasabah

### LaporanController
- **Index:** Rekap harian, per jenis sampah, per lokasi
- **Export PDF:** HTML print view (bukan MPDF)
- **Export CSV:** Dengan `sanitize_csv_field()` untuk cegah injection

### WargaController
- **Akses:** Sementara melalui share-link; login Layanan Mandiri penuh belum tersedia
- **Preview:** GET memeriksa token tanpa mengonsumsi atau membuat sesi
- **Pertukaran:** POST ber-CSRF mengonsumsi token satu kali dan membuat sesi
- **Rate limit:** 10 pertukaran per IP per 15 menit
- **Sesi:** Berakhir setelah 30 menit tidak aktif
- **Logout:** Menghapus key sesi share-link milik modul saja

---

## Models & Scopes

### Scopes yang tersedia:

```php
global scope ConfigId  // WHERE config_id = identitas('id') otomatis
->aktif()   // WHERE aktif = 1
->default() // WHERE is_default = 1
->custom()  // WHERE is_default = 0
```

### Contoh penggunaan:

```php
// Scoping desa otomatis (global scope ConfigId)
$kategori = KategoriModel::query()->get();
$member = MemberModel::query()->aktif()->get();
$transaksi = TransaksiModel::query()->where('tipe', TipeTransaksiEnum::SETOR->value)->get();

// Auto-fill config_id saat create (di booted())
$kategori = KategoriModel::create(['nama' => 'Baru']);
// → config_id otomatis = identitas('id')
```

### Key Methods:

**MemberModel:**
```php
$tambahSaldo(float $jumlah): bool    // Atomic: DB::increment
$kurangiSaldo(float $jumlah): bool   // Atomic: DB::decrement + check
$tambahPoin(int $jumlah): bool       // Atomic
$tukarPoin(int $jumlah): bool        // Atomic + check
generateNoMember(string $prefix, int $configId): string  // Butuh transaksi insert luar; lock baris config desa
resetUuid(): string                  // Regenerate UUID (token share-link)
```

**TransaksiModel:**
```php
generateNoTransaksi(): string        // Thread-safe: lockForUpdate
// Format: TRX-YYYYMMDD-XXXX
```

---

## Views

### Admin Views (22 Blade files)

| View | Path |
|------|------|
| Dashboard | `backend/dashboard.blade.php` |
| Kategori Index | `backend/kategori/index.blade.php` |
| Kategori Form | `backend/kategori/form.blade.php` |
| Sampah Index | `backend/sampah/index.blade.php` |
| Sampah Form | `backend/sampah/form.blade.php` |
| Member Index | `backend/member/index.blade.php` |
| Member Form | `backend/member/form.blade.php` |
| Member Detail | `backend/member/detail.blade.php` |
| Member Kartu | `backend/member/kartu.blade.php` |
| Transaksi Index | `backend/transaksi/index.blade.php` |
| Form Setor | `backend/transaksi/form_setor.blade.php` |
| Form Tarik | `backend/transaksi/form_tarik.blade.php` |
| Transaksi Detail | `backend/transaksi/detail.blade.php` |
| Struk Thermal | `backend/transaksi/struk_thermal.blade.php` |
| Struk A4 | `backend/transaksi/struk_a4.blade.php` |
| Lokasi Index | `backend/lokasi/index.blade.php` |
| Lokasi Form | `backend/lokasi/form.blade.php` |
| Reward Index | `backend/reward/index.blade.php` |
| Form Tukar | `backend/reward/form_tukar.blade.php` |
| Riwayat Reward | `backend/reward/riwayat.blade.php` |
| Laporan Index | `backend/laporan/index.blade.php` |
| Cetak PDF | `backend/laporan/cetak_pdf.blade.php` |
| Dashboard Warga | `frontend/warga/index.blade.php` |
| Konfirmasi Share-Link | `frontend/warga/share-confirm.blade.php` |

---

## Helpers & Libraries

### Helper Functions (`banksampah_helper.php`)

```php
bank_sampah_format_rupiah(float $angka): string          // 'Rp 5.000' (tanpa desimal)
bank_sampah_format_berat(float $berat, string $satuan): string
bank_sampah_safe_like(string $input): string             // escape wildcard LIKE
bank_sampah_sanitize_csv_field(?string $val): string     // anti formula injection (OWASP)
bank_sampah_tipe_transaksi_label($tipe): string          // enum-aware (TipeTransaksiEnum|string)
bank_sampah_status_aktif_label(int $aktif): string
bank_sampah_hari_indonesia(string $tanggal): string     // delegasi core hari()
bank_sampah_bulan_indonesia(int $bulan): string         // delegasi core getBulan()
bank_sampah_request(string $requestClass, string $rulesMethod = 'rules', array $args = []): FormRequest
```

> `bank_sampah_format_rupiah()` sengaja tidak memakai `rupiah24()` core —
> output core (`Rp 5.000,00` dengan desimal) berbeda dengan format struk/kartu
> modul (`Rp 5.000`). `bank_sampah_request()` memvalidasi FormRequest manual
> (router hybrid inti tidak meng-inject FormRequest) dan memasang validator
> sehingga `validated()` berfungsi.

> `ci_route()` TIDAK ada dan TIDAK PERNAH boleh didefinisikan modul — lihat
> catatan di `Helpers/banksampah_helper.php`.

### Security Helper (`security_helper.php`) — DIHAPUS

Seluruh fungsi `banksampah_*` (rate limit, sanitize, encrypt, token, PIN, dll.)
tidak pernah dipakai dan sudah digantikan `SecurityManager` (BS-025). File ini
dihapus pada BS-040. Gunakan `SecurityManager` untuk kebutuhan serupa.

### SecurityManager (`Services/SecurityManager.php`)

```php
// Rate Limiting
checkRateLimit(string $key, int $max, int $decay): array
recordAttempt(string $key, int $max, int $decay): void
resetRateLimit(string $key): void
checkPinRateLimit(int $memberId): array
checkLoginRateLimit(string $ip): array

// Audit Logging
logEvent(string $event, array $data, string $level): void
logLoginAttempt(string $noMember, bool $success, string $reason): void
logPinVerification(int $memberId, bool $success): void
logTransaction(string $type, int $memberId, float $amount): void

// Encryption
encrypt(string $data): string
decrypt(string $encrypted): string
hashPin(string $pin): string
verifyPin(string $pin, string $hash): bool

// Token Management
generateToken(): string
generateRandomToken(int $length): string
createExpiringToken(int $memberId, int $expireMinutes = 60, ?int $configId = null): string
inspectExpiringToken(string $token, int $configId): ?array
validateExpiringToken(string $token, ?int $configId = null): ?int
revokeExpiringToken(int $memberId, int $configId): bool

// Input Validation
sanitize(string $input): string
validatePinFormat(string $pin): bool
isCommonPin(string $pin): bool
validateUuid(string $uuid): bool
maskPhone(string $phone): string
detectSuspiciousInput(string $input): bool
```

---

## Middleware

Modul **tidak memiliki middleware kustom** — autentikasi & hak akses ditangani
core OpenSID: controller backend extends `AdminModulController` (session CI3)
dan setiap aksi memanggil `isCan('u'/'h'/'b')` sesuai operasi.

Proteksi laju (rate limiting) ditangani `Services/SecurityManager`:
pertukaran share-link dibatasi per IP + per member (bucket hash), login
Layanan Mandiri warga memakai rate limit bucket ganda.

---

## Configuration

### `Config/config.php`

```php
return [
    'nama'                    => env('BANK_SAMPAH_NAMA', 'Bank Sampah Desa'),
    'alamat'                  => env('BANK_SAMPAH_ALAMAT', ''),
    'no_hp'                   => env('BANK_SAMPAH_NO_HP', ''),
    'logo'                    => env('BANK_SAMPAH_LOGO', ''),
    'prefix_no_member'        => 'BS',        // BS-00001, BS-00002, ...
    'format_struk'            => 'thermal',    // 'thermal' atau 'a4'
    'whatsapp' => [
        'enabled' => false,
        'api_url' => env('WHATSAPP_API_URL', ''),
        'api_key' => env('WHATSAPP_API_KEY', ''),
        'sender'  => env('WHATSAPP_SENDER', ''),
    ],
    'reward' => [
        'enabled'              => true,
        'poin_per_kg'          => 10,
        'minimal_poin_tukar'   => 100,
    ],
];
```

---

## Seeder

### Flow

```
BankSampahSeeder
  ├── ModulSeeder      → Register menu ke setting_modul (per config_id)
  ├── KategoriSeeder    → Insert 6 kategori bawaan (per config_id)
  └── SampahSeeder      → Insert 16 jenis sampah bawaan (per config_id)
```

### Data Bawaan (per desa)

**6 Kategori:**
1. Organik — Sisa makanan, daun, dll
2. Anorganik — Plastik, botol, kardus, dll
3. B3 — Baterai, lampu, dll
4. Kertas — HVS, koran, majalah, kardus
5. Logam — Kaleng, besi, tembaga, aluminium
6. Kaca — Botol kaca, pecahan kaca

**16 Jenis Sampah:**
3 Organik + 3 Anorganik + 3 Kertas + 3 Logam + 2 Kaca + 2 B3

Harga beli dan jual bawaan bernilai 0. Petugas desa perlu menetapkan tarif lokal sebelum transaksi berharga diproses.

---

## Security Features

### Ringkasan

| Fitur | Implementasi | Status |
|-------|-------------|--------|
| **config_id** | 8/8 tabel punya `config_id` | ✅ |
| **Unique per desa** | `(config_id, field)` composite | ✅ |
| **is_default** | Flag bawaan seeder vs custom desa | ✅ |
| **Atomic Operations** | `DB::increment/decrement` | ✅ |
| **Thread-Safe Numbers** | `DB::transaction() + lockForUpdate()` | ✅ |
| **Session-Based Auth** | Warga login pakai session | ✅ |
| **Session Regeneration** | Setelah login | ✅ |
| **Session Invalidation** | Saat logout | ✅ |
| **Rate Limiting** | Login: 10/30min, PIN: 5/15min | ✅ |
| **User Enumeration Prevention** | Generic error messages | ✅ |
| **PIN Blacklist** | 48 common PINs | ✅ |
| **PIN Bcrypt** | PIN di-hash | ✅ |
| **CSV Injection Prevention** | `sanitize_csv_field()` | ✅ |
| **LIKE Injection Prevention** | `safe_like()` | ✅ |
| **SQL Injection Prevention** | Laravel Query Builder | ✅ |
| **XSS Prevention** | Blade auto-escape | ✅ |
| **CSRF Protection** | OpenSID core | ✅ |
| **Audit Logging** | 10+ event types | ✅ |
| **Authorization** | `auth()->check()` | ✅ |
| **Self-hosted QR Code** | QR dibuat offline oleh `TCPDF2DBarcode` dari OpenSID core | ✅ |
| **Expiring Share Tokens** | 1 jam, 1x pakai | ✅ |

### Audit Events

| Event | Deskripsi |
|-------|-----------|
| `warga_login` | Login warga (success/failed) |
| `warga_login_success` | Login berhasil |
| `pin_verification` | Verifikasi PIN |
| `pin_lockout` | Akun terkunci |
| `pin_changed` | PIN diubah admin |
| `share_link_generated` | Tautan share dibuat |
| `share_link_revoked` | Tautan share aktif dicabut |
| `share_link_login` | Token ditukar dan sesi share dimulai |
| `share_link_unavailable` | Tautan tidak valid, kedaluwarsa, terpakai, atau dicabut |
| `share_link_member_unavailable` | Nasabah sudah tidak tersedia saat token ditukar |
| `transaction` | Transaksi setor/tarik |
| `suspicious_input_detected` | Input mencurigakan |

---

## config_id Pattern

### Konsep

Dalam arsitektur **database gabungan** (multi-des), semua tabel data user harus punya `config_id` supaya data antar desa tidak tercampur.

### Pattern

```php
// 1. Migration
Schema::table('bank_sampah_xxx', function (Blueprint $table) {
    $table->integer('config_id')->nullable()->after('id');
    $table->foreign('config_id')->references('id')->on('config')
          ->onUpdate('cascade')->onDelete('cascade');
});

// 2. Model: Auto-fill
protected static function booted(): void
{
    static::creating(function ($model) {
        if (empty($model->config_id)) {
            $model->config_id = identitas('id');
        }
    });
}

// 3. Model: Scope
public function scopeAktif($query)  // scoping desa otomatis via ConfigId
{
    return $query->where('config_id', identitas('id'));
}

// 4. Controller: Filter
$data = KategoriModel::query()->get();

// 5. Seeder: Per-des check
$exists = DB::table('bank_sampah_kategori')
    ->where('config_id', identitas('id'))
    ->exists();
if ($exists) return;
```

---

## Unit & Feature Tests

### Statistik

| Kelompok | File | Test Cases |
|----------|------|-----------|
| Unit — Security | `SecurityManagerTest.php` | 30 |
| Unit — Helpers | `BankSampahHelperTest.php` | 18 |
| Unit — Models | `MemberModelTest`, `TransaksiModelTest`, `SampahModelTest`, `KategoriModelTest` | 38 |
| Feature | `ShareLinkSecurityTest` (8), `RegresiP0Test` (5), `MemberNumberGenerationTest` (5), `BankSampahQrCodeTest` (2), 4 seeder/settings test | 24 |
| **Total** | **14 file** | **110** |

### Struktur

```
tests/
├── TestCase.php                    # Base adaptif: bootstrap app penuh bila ada,
│                                   # selain itu harness Capsule SQLite in-memory
│                                   # (stub guard, validator, facade alias, helper)
├── Feature/Modules/BankSampah/     # Share-link, seeder, QR, regresi P0, no_member
└── Unit/Modules/BankSampah/        # Models (atomic saldo/stok/poin), Helpers,
    └── Security/                   # SecurityManager (rate limit, PIN, token, audit)
```

### Key Tests

**Atomic Operations (race condition):**
- `test_tambah_saldo_increments_atomically()`, `test_kurangi_saldo_fails_when_insufficient()`
- `test_tambah_stok_atomic_uses_db_value_not_memory()`, `test_kurangi_stok_atomic_guard_race()`

**Thread-Safe Number Generation:**
- `test_numbers_increment_and_remain_scoped_per_village()`, `test_generator_locks_the_stable_village_row()`

**Security:**
- `test_expiring_token_flow()`, `test_rate_limit_flow()`, `test_is_common_pin_blacklists_common_pins()`
- `test_encrypt_decrypt_roundtrip()`, `test_mask_phone()`, `test_log_event_writes_config_id_for_desa_scope()`

**CSV Injection Prevention (OWASP WSTG):**
- `test_sanitize_csv_field_prevents_formula_injection()` (`=`, `+`, `-`, `@`, tab)

**Validasi terpusat:**
- `test_bank_sampah_request_returns_validated_data()`, `test_bank_sampah_request_rejects_invalid_input()`

### Cara Menjalankan

Suite dirancang jalan tanpa app penuh — harness standalone (phpunit +
illuminate/database + kelas core ionCube via autoload):

```bash
composer require --dev phpunit/phpunit:^11 laravel/framework:^13
# autoload: Modules\BankSampah\ → repo, App\ → app core,
#           files: Helpers + TCPDF2DBarcode core
./vendor/bin/phpunit            # 110 tests, 275 assertions
```

Di dalam app OpenSID penuh, `tests/TestCase.php` otomatis memakai bootstrap
app (test seeder integrasi jalan bila nama database mengandung "test").

---

## Instalasi

### 1. Copy Module

```bash
cp -r Modules/BankSampah /path/to/opbeta/Modules/BankSampah
```

### 2. Jalankan Migrasi

```bash
php artisan migrate
# atau via web: http://opbeta.test/index.php/database/migrasi_cri
```

Migrasi modul bersifat idempotent (#30): jalur CLI dan Migrasi CRI via UI
boleh dipakai dalam urutan apa pun tanpa error duplicate FK/index.

### 3. Jalankan Seeder

```bash
php artisan db:seed --class=Modules\BankSampah\Database\Seeders\BankSampahSeeder
# atau otomatis saat migrasi pertama kali
```

### 4. Konfigurasi

Edit `desa/config/config.php`:
```php
'banksampah' => [
    'nama' => 'Bank Sampah Desa Anda',
    'alamat' => 'Jl. Contah No. 123',
    // ...
],
```

### 5. Clear Cache

```bash
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

---

## Panduan Development

### Conventions

1. **Scoping desa otomatis** via trait `App\Traits\ConfigId` (jangan tulis where config_id manual)
   ```php
   // ✅ BENAR
   $data = KategoriModel::query()->get();
   
   // ❌ SALAH — bypass model & scoping
   $data = \DB::table('bank_sampah_kategori')->get();
   ```

2. **Unique validation WAJIB per desa**
   ```php
   // ✅ BENAR
   'kode' => "required|unique:bank_sampah_lokasi,kode,NULL,id,config_id,{$configId}"
   
   // ❌ SALAH
   'kode' => 'required|unique:bank_sampah_lokasi,kode'
   ```

3. **LIKE query WAJIB pakai `safe_like()`**
   ```php
   // ✅ BENAR
   ->where('nama', 'LIKE', '%' . bank_sampah_safe_like($cari) . '%')
   
   // ❌ SALAH
   ->where('nama', 'LIKE', "%{$cari}%")
   ```

4. **Export CSV WAJIB pakai `sanitize_csv_field()`**
   ```php
   // ✅ BENAR
   fputcsv($file, [sanitize_csv_field($nama)]);
   
   // ❌ SALAH
   fputcsv($file, [$nama]);
   ```

5. **Saldo/poin operations WAJIB atomic**
   ```php
   // ✅ BENAR
   $member->tambahSaldo($jumlah); // pakai DB::increment
   
   // ❌ SALAH
   $member->saldo += $jumlah;
   $member->save();
   ```

6. **Data bawaan TIDAK BOLEH dihapus**
   ```php
   if ($model->isDefault()) {
       return redirect()->back()->with('error', 'Data bawaan tidak bisa dihapus');
   }
   $model->delete();
   ```

### Menambah Tabel Baru

1. Buat migration dengan `config_id`
2. Buat Model dengan `scope desa()` + `booted()` auto-fill
3. Buat Controller tanpa scoping manual (global scope ConfigId yang menangani)
4. Buat Tests untuk model baru
5. Update README.md

---

## Known Issues & Roadmap

### Known Issues
1. **API** — Endpoint REST belum diimplementasikan
2. **Notifikasi in-app warga** — via `log_notifikasi_mandiri` (dashboard Layanan Mandiri inti); WhatsApp/email/SMS belum ada

### Roadmap

#### v1.1 (Prioritas Tinggi)
- [x] Feature tests (8 file — share-link, seeder, QR, regresi P0) ✅ 10 Des 2026
- [ ] Ekspor Excel (.xlsx)

#### v1.2 (Fitur Baru)
- [ ] Export Excel (.xlsx)
- [ ] Sortable columns
- [ ] Print friendly
- [ ] Filter transaksi per member
- [ ] Dashboard mobile-friendly

#### v1.3 (Integrasi)
- [ ] REST API
- [ ] Integrasi keuangan desa
- [ ] Notifikasi email/SMS
- [ ] Multi-language

#### v2.0 (Advanced)
- [ ] PWA untuk dashboard warga
- [ ] Push notification
- [ ] Analitik lanjutan
- [ ] Multi-cabang

---

## Lisensi

```
Copyright (C) 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)

Program ini adalah perangkat lunak bebas: Anda dapat mendistribusikan ulang 
dan/atau memodifikasinya di bawah ketentuan GNU General Public License 
seperti yang diterbitkan oleh Free Software Foundation, versi 3 dari Lisensi.
```

---

*Dokumentasi ini dibuat untuk tim programmer OpenDesa. Terakhir diperbarui: 10 Desember 2026.*
