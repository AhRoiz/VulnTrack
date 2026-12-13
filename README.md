# VulnTrack

> **Collaborative Vulnerability Lifecycle & Security Remediation Management Platform**  
> Full-Stack **Laravel 13** (PHP 8.3+, MySQL / MariaDB via Eloquent ORM, Blade High-Craft Light UI, dan **REST API** dengan **Laravel Sanctum**).

---

## Ringkasan Proyek

VulnTrack adalah aplikasi internal DevSecOps yang menghubungkan **Security Analyst** (pelapor dan penguji celah), **Developer** (pelaksana perbaikan kode), dan **Admin** (pengelola inventaris aset serta pengawas operasional) dalam satu siklus remediasi kerentanan yang terukur.

Aplikasi ini menggabungkan kalkulasi tingkat keparahan **CVSS v3.1**, alur kerja **Strict State-Machine**, pemantauan **Service Level Agreement (SLA)** otomatis, pencatatan **Audit Log** yang tidak dapat diubah (*append-only*), **Forum Diskusi** terstruktur, serta antarmuka **REST API** terautentikasi token untuk integrasi lintas layanan maupun klien eksternal.

---

## Apa yang Diperbarui & Fitur Baru

Dibandingkan versi PHP Native sebelumnya, versi Laravel membawa pembaruan menyeluruh pada arsitektur backend, keamanan, pemeliharaan kode, serta penambahan ekosistem API dan pengujian otomatis tanpa mengubah tampilan antarmuka utama:

### Pembaruan Utama (Dari PHP Native ke Laravel)
| Aspek | Versi Sebelumnya (PHP Native) | Versi Sekarang (Laravel 13) |
|---|---|---|
| **Routing & Controller** | Berkas PHP terpisah per halaman (`public/*.php`) | Routing terpusat di `routes/web.php` & `routes/api.php` dengan Controller terstruktur di `app/Http/Controllers/` |
| **Database & Skema** | Eksekusi manual `database/schema.sql` dan kueri PDO mentah | **Laravel Migrations**, **Database Seeders**, dan **Eloquent ORM** dengan relasi lengkap (`hasMany`, `belongsTo`, `belongsToMany`) |
| **Template & UI** | `require` header/navbar/footer manual di setiap berkas | **Blade Layouts & Partials** modular (`resources/views/layouts/`) dengan helper `asset()` dan **View Composer** untuk statistik sidebar/topbar |
| **Autentikasi & Sesi** | Pengelolaan `$_SESSION` dan `Auth.php` kustom | **Laravel Auth Guard** (`session`) + `RateLimiter` bawaan + kompatibilitas langsung pada kolom `password_hash` |
| **Otorisasi (RBAC)** | Pemanggilan manual `Auth::requireRole()` di tiap halaman | **Middleware** (`role:admin`, `role:admin,analyst`), **Authorization Policies** (`AssetPolicy`, `VulnerabilityPolicy`), dan **Eloquent Scopes** (`visibleTo()`) |
| **Validasi & Keamanan** | Kelas `Csrf` & `ValidationException` kustom | Proteksi `@csrf` bawaan, **Form Request Validation**, middleware **Security Headers**, dan penyimpanan PoC privat via `Storage::disk('local')` |

### Fitur Baru di Versi Laravel
1. **Layer REST API dengan Laravel Sanctum (`routes/api.php`):**
   - Autentikasi berbasis **Bearer Token** (`POST /api/login`, `GET /api/me`, `POST /api/logout`).
   - Endpoint CRUD penuh untuk **Assets** (`/api/assets`) dan **Vulnerabilities** (`/api/vulnerabilities`).
   - Endpoint **Remediation Notes** (`GET` & `POST /api/vulnerabilities/{vulnerability}/remediations`) yang otomatis memicu transisi status ke `Re-test` dan pencatatan audit log.
   - Endpoint **Audit Logs** (`GET /api/audit-logs`) dengan pembatasan data sesuai peran dan filter `?vulnerability_id=`.
2. **Format Respons JSON Standar (API Resources):**
   - Seluruh respons API diserialisasi secara konsisten melalui `UserResource`, `AssetResource`, `VulnerabilityResource`, `RemediationNoteResource`, dan `AuditLogResource` lengkap dengan kode status HTTP standar (`200`, `201`, `401`, `403`, `404`, `409`, `422`).
3. **Input CVSS Fleksibel pada API:**
   - Pembuatan dan pembaruan tiket via API mendukung input objek metrik `cvss` maupun string `cvss_vector` standar (`CVSS:3.1/...`), dengan perhitungan ulang skor, tingkat keparahan, dan tenggat SLA yang selalu dilakukan di sisi server.
4. **Automated Feature Testing (PHPUnit):**
   - Pengujian otomatis untuk alur Web (`tests/Feature/WebAppTest.php`) dan seluruh endpoint REST API + RBAC (`tests/Feature/RestApiTest.php`).

---

## Penjelasan Integrasi Framework (Laravel & Sanctum)

### 1. Arsitektur MVC + Domain Service Layer
Logika bisnis inti dipisahkan dari Controller agar dapat dipakai ulang secara identik baik oleh **Web Controllers** maupun **API Controllers**:
- `app/Services/CvssCalculator.php` — Kalkulasi Base Score CVSS v3.1 (termasuk fungsi pembulatan *Roundup* sesuai spesifikasi FIRST), klasifikasi *severity*, serta pembuat/parser vektor.
- `app/Services/SlaCalculator.php` — Perhitungan tenggat waktu dan status SLA (`on_track`, `due_soon`, `overdue`, `met`, `breached`).
- `app/Services/WorkflowManager.php` — Definisi aturan transisi status *Strict State-Machine* berdasarkan peran dan kepemilikan tiket.
- `app/Services/VulnerabilityService.php` — Layanan transaksional (`DB::transaction` + `lockForUpdate()`) untuk pembuatan tiket, pembaruan data, aksi workflow, penambahan catatan remediasi, dan pencatatan audit log.
- `app/Services/ForumService.php` — Layanan kategori subforum, topik, balasan, dan toggle langganan.
- `app/Support/UiHelper.php` — Helper pemformatan tanggal/waktu WIB, kode tiket (`VT-0001`), URL filter, dan badge komponen UI.

### 2. Dual Authentication (Web Session + Sanctum Bearer Token)
- **Web (`web` guard):** Menggunakan autentikasi berbasis sesi (`SESSION_DRIVER=database`), regenerasi ID sesi saat login, invalidasi & regenerasi token CSRF saat logout, serta proteksi brute-force `RateLimiter` (maksimal 5 percobaan per menit per kombinasi IP & email).
- **REST API (`auth:sanctum`):** Menggunakan **Laravel Sanctum** (`personal_access_tokens`) melalui trait `HasApiTokens` pada model `App\Models\User`. Klien memperoleh token melalui `POST /api/login` dan mengirimkannya via header `Authorization: Bearer <token>`.
- **Kompatibilitas Kolom `password_hash`:** Untuk mempertahankan skema database asli secara utuh, model `App\Models\User` meng-override `getAuthPasswordName()` (mengembalikan `'password_hash'`) dan `getAuthPassword()` (mengembalikan `$this->password_hash`), sehingga mekanisme `Auth::attempt()`, `Hash::check()`, rehashing otomatis, dan Sanctum berjalan mulus tanpa mengubah nama kolom tabel `users`.

### 3. Otorisasi Berlapis (RBAC Middleware, Policy & Eloquent Scope)
- **Middleware `role` (`App\Http\Middleware\EnsureUserHasRole`):** Didaftarkan di `bootstrap/app.php` untuk membatasi route berdasarkan peran (misal `role:admin` untuk Manajemen Aset dan `role:admin,analyst` untuk pelaporan celah). Otomatis mengembalikan JSON `403` untuk request API dan halaman error `403` untuk request Web.
- **Policies (`AssetPolicy`, `VulnerabilityPolicy`):** Didaftarkan di `AppServiceProvider` untuk menegakkan aturan otorisasi tingkat objek (seperti pembatasan akses tiket dan pengajuan catatan remediasi hanya untuk Developer yang ditugaskan).
- **Data-Level Scoping (`scopeVisibleTo`):** Model `Vulnerability` dan `AuditLog` menyediakan scope `visibleTo(User $user)` sehingga akun `developer` hanya pernah melihat tiket dan jejak audit yang ditugaskan kepadanya (mitigasi IDOR di tingkat kueri).

### 4. Konfigurasi Aplikasi, Exception Handling & Blade View Composer
- **`bootstrap/app.php`:** Mengonfigurasi routing Web & API, mendaftarkan middleware `SecurityHeaders` pada grup `web`, mengatur redirect guest/authenticated user, serta memaksa respons error dalam format JSON untuk seluruh path `api/*` melalui `$exceptions->shouldRenderJsonWhen(...)`.
- **`config/vulntrack.php` & `config/app.php`:** Menyimpan konstanta domain (versi aplikasi, jam SLA per severity, daftar status/severity/environment, batas ukuran & MIME PoC) serta mengatur zona waktu aplikasi ke `Asia/Jakarta` (WIB).
- **`AppServiceProvider` View Composer:** Menyuntikkan `$sidebarStats` (jumlah tiket aktif & overdue sesuai visibilitas pengguna) secara otomatis ke layout Blade utama, sidebar, dan topbar.

---

## Daftar Fitur Aplikasi Web

### 1. Autentikasi Split-Screen & RBAC (`/login`)
- Halaman masuk 2 kolom dengan modal panduan singkat, tombol tampil/sembunyikan kata sandi, dan tombol pengisi otomatis akun demo (`Admin`, `Analyst`, `Developer`).
- Pembatasan hak akses 3 peran:
  - **Admin:** Kelola inventaris aset, buat/triage/verifikasi tiket, akses seluruh audit log dan forum.
  - **Security Analyst:** Laporkan celah baru, hitung skor CVSS v3.1, lakukan *triage* & penugasan Developer, serta eksekusi verifikasi ulang (*Re-test: Lulus/Gagal*).
  - **Developer:** Melihat tiket yang ditugaskan kepadanya, memulai perbaikan (*In Remediation*), mengirimkan catatan patch & tautan PR/commit, serta berdiskusi di forum.

### 2. Dashboard Metrik & Visualisasi Real-Time (`/dashboard`)
- **6 Kotak KPI Interaktif:** Total Tiket (beserta jumlah aktif), *Open*, *Triaged*, *In Remediation*, *Re-test*, dan *Closed* yang tertaut langsung ke filter halaman Kerentanan.
- **Peringatan SLA Overdue:** Banner otomatis muncul bila ada tiket aktif melewati tenggat SLA.
- **Grafik Distribusi (Chart.js):** Diagram doughnut per *Severity* dan diagram batang per tahap *Workflow* lengkap dengan *empty state* dan *error fallback*.

### 3. Manajemen Tiket & Multi-Filter Kombinasi (`/vulnerabilities`)
- Pencarian kata kunci (`q`) mencakup kode tiket (`VT-0001`), judul, deskripsi, dan vektor CVSS.
- Tab status *Workflow* dengan counter per status, filter kombinasi *Severity*, *Aset*, *Assignee* (khusus Admin/Analyst), dan *Status SLA*, dilengkapi *chip filter aktif* dan tabel interaktif **DataTables**.

### 4. Pelaporan Celah, Kalkulator CVSS v3.1 & PoC Aman (`/vulnerabilities/create`)
- Kalkulator CVSS v3.1 interaktif real-time di browser (`public/assets/js/cvss.js`) dengan validasi & perhitungan ulang wajib di sisi server (`CvssCalculator`).
- Unggahan lampiran PoC (`.png`, `.jpg`, `.jpeg`, `.pdf`, `.txt`, maks. 2 MB) dengan verifikasi MIME, penamaan acak heksadesimal 32 karakter di penyimpanan privat (`storage/app/private/poc/`), serta pengunduhan terotorisasi (`/vulnerabilities/{vulnerability}/poc`) disertai header `Content-Security-Policy: default-src 'none'`.

### 5. Alur Remediasi Ketat (Strict State-Machine) & Catatan Patch (`/vulnerabilities/{vulnerability}`)
```text
[Open] ---> (Triage & Tugaskan) ---> [Triaged]
                                         |
                                         v (Mulai Perbaikan)
                                 [In Remediation] <---+
                                         |            | (Verifikasi Gagal / Re-test Fail)
                                         v            |
                                     [Re-test] -------+
                                         |
                                         v (Verifikasi Lulus / Re-test Pass)
                                      [Closed]
```
- Stepper visual 5 tahap, pemisahan wewenang mutlak (Developer tidak dapat menutup tiket), catatan remediasi dengan ringkasan patch + URL commit/PR, rincian metrik CVSS, dan timeline riwayat audit.

### 6. Pelacakan SLA Otomatis
- **Critical (9.0 - 10.0):** 24 jam
- **High (7.0 - 8.9):** 72 jam (3 hari)
- **Medium (4.0 - 6.9):** 168 jam (7 hari)
- **Low (0.1 - 3.9):** 336 jam (14 hari)
- Klasifikasi otomatis: **On Track**, **Segera Jatuh Tempo** (sisa waktu `<= 25%`), **Overdue**, **SLA Terpenuhi**, dan **SLA Terlewati**.

### 7. Manajemen Inventaris Aset (`/assets`)
- Halaman khusus **Admin** untuk mendaftarkan dan memantau aset sistem beserta klasifikasi environment (`production`, `staging`, `development`), jumlah temuan aktif, dan total temuan.

### 8. Audit Log Immutable (`/audit-logs`)
- Riwayat *append-only* untuk setiap pembuatan tiket dan transisi status, dilindungi trigger database MySQL/MariaDB agar tidak dapat diubah maupun dihapus.

### 9. Forum Diskusi Terstruktur (`/forum`)
- 3 kategori subforum (*General Updates*, *Patching Coordination*, *SLA Warnings*), pembuatan topik baru, balasan berurutan, dan fitur **Ikuti Topik** (*subscribe toggle*) persisten di `forum_subscriptions`.

### 10. Bantuan & Panduan Terpadu (`/guide`)
- Dokumentasi operasional akordeon mengenai alur *State-Machine*, target SLA, rumus CVSS v3.1, dan pembagian peran RBAC.

---

## Dokumentasi REST API (Laravel Sanctum)

Seluruh endpoint berada di bawah prefix `/api`. Sertakan header berikut pada setiap request:
- `Accept: application/json`
- `Content-Type: application/json`
- `Authorization: Bearer <token>` *(wajib untuk endpoint terproteksi `auth:sanctum`)*

### Daftar Endpoint

| Method | Endpoint | Auth | Hak Akses Role | Keterangan |
|---|---|---|---|---|
| `GET` | `/api/health` | Public | Semua | Health check layanan API |
| `POST` | `/api/login` | Public | Semua (user aktif) | Login dan mendapatkan Bearer token Sanctum (`200` / `401`) |
| `GET` | `/api/me` | Sanctum | Semua | Detail profil pengguna terautentikasi (`200`) |
| `POST` | `/api/logout` | Sanctum | Semua | Menghapus token akses saat ini (`200`) |
| `GET` | `/api/assets` | Sanctum | Admin, Analyst, Developer | Daftar aset (opsional filter `?environment=production`) |
| `GET` | `/api/assets/{asset}` | Sanctum | Admin, Analyst, Developer | Detail satu aset |
| `POST` | `/api/assets` | Sanctum | **Admin** | Tambah aset baru (`201`) |
| `PUT`/`PATCH` | `/api/assets/{asset}` | Sanctum | **Admin** | Perbarui data aset (`200`) |
| `DELETE` | `/api/assets/{asset}` | Sanctum | **Admin** | Hapus aset (`200`, atau `409` jika masih memiliki tiket terkait) |
| `GET` | `/api/vulnerabilities` | Sanctum | Admin, Analyst, Developer* | Daftar kerentanan (mendukung `?q=`, `?status=`, `?severity=`, `?asset_id=`, `?assignee_id=`, `?sla=`) |
| `GET` | `/api/vulnerabilities/{vulnerability}` | Sanctum | Admin, Analyst, Developer* | Detail kerentanan lengkap dengan relasi aset, catatan remediasi, dan audit log |
| `POST` | `/api/vulnerabilities` | Sanctum | **Admin, Analyst** | Buat tiket kerentanan baru dengan kalkulasi CVSS server-side (`201`) |
| `PUT`/`PATCH` | `/api/vulnerabilities/{vulnerability}` | Sanctum | **Admin, Analyst** | Perbarui tiket / status / CVSS (`200`) |
| `DELETE` | `/api/vulnerabilities/{vulnerability}` | Sanctum | **Admin** | Hapus tiket (`200`, atau `409` jika memiliki jejak audit immutable) |
| `GET` | `/api/vulnerabilities/{vulnerability}/remediations` | Sanctum | Admin, Analyst, Developer* | Daftar catatan remediasi pada suatu tiket |
| `POST` | `/api/vulnerabilities/{vulnerability}/remediations` | Sanctum | Admin, Analyst, Developer* | Tambah catatan remediasi & transisikan tiket aktif ke `Re-test` (`201`) |
| `GET` | `/api/audit-logs` | Sanctum | Admin, Analyst, Developer* | Daftar audit log (opsional filter `?vulnerability_id=1`) |

*\*Developer hanya dapat mengakses tiket, catatan remediasi, dan audit log yang ditugaskan kepada akunnya (`403` untuk tiket milik developer lain).*

### Contoh Payload JSON (Pengujian Postman)

#### 1. Login (`POST /api/login`)
```json
{
  "email": "admin@vulntrack.com",
  "password": "password123",
  "device_name": "postman"
}
```

#### 2. Buat Aset (`POST /api/assets`)
```json
{
  "asset_name": "Billing Service API",
  "environment": "staging",
  "description": "Layanan pemrosesan tagihan dan webhook pembayaran."
}
```

#### 3. Buat Kerentanan (`POST /api/vulnerabilities`)
Dapat menggunakan string `cvss_vector`:
```json
{
  "title": "Open Redirect pada callback OAuth",
  "description": "Parameter redirect_uri menerima URL eksternal tanpa validasi domain internal.",
  "asset_id": 1,
  "assignee_id": 3,
  "cvss_vector": "CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:C/C:L/I:L/A:N"
}
```
Atau menggunakan objek metrik `cvss`:
```json
{
  "title": "CSRF bypass pada endpoint ubah profil",
  "description": "Endpoint pembaruan profil tidak memverifikasi token CSRF pada metode POST.",
  "asset_id": 1,
  "assignee_id": 3,
  "cvss": {
    "AV": "N",
    "AC": "L",
    "PR": "N",
    "UI": "R",
    "S": "U",
    "C": "N",
    "I": "H",
    "A": "N"
  }
}
```

#### 4. Perbarui Status Kerentanan (`PATCH /api/vulnerabilities/1`)
```json
{
  "status": "Triaged",
  "assignee_id": 3
}
```

#### 5. Tambah Catatan Remediasi (`POST /api/vulnerabilities/1/remediations`)
```json
{
  "patch_summary": "Menerapkan allowlist domain internal pada handler redirect_uri.",
  "commit_url": "https://github.com/example/customer-portal/pull/105"
}
```

---

## Arsitektur & Skema Database

Seluruh skema dikelola melalui Laravel Migrations di `database/migrations/` menggunakan **MySQL / MariaDB** (`InnoDB`, `utf8mb4`):

| Nama Tabel | Fungsi Utama | Relasi & Constraint Kunci |
|---|---|---|
| `users` | Akun pengguna & peran RBAC | `email` UNIQUE, `password_hash`, `role` ENUM (`admin`, `analyst`, `developer`), `is_active` |
| `assets` | Inventaris sistem/aplikasi target | `environment` ENUM (`production`, `staging`, `development`) |
| `vulnerabilities` | Tiket kerentanan, CVSS, status & SLA | FK ke `assets` (`RESTRICT`), `users` reporter (`RESTRICT`), `users` assignee (`SET NULL`); `CHECK` skor `0.0-10.0` & konsistensi `closed_at` |
| `remediation_notes` | Catatan patch & tautan PR/commit | FK ke `vulnerabilities` (`CASCADE`), `users` (`RESTRICT`) |
| `audit_logs` | Jejak historis transisi status (*append-only*) | FK ke `vulnerabilities` & `users` (`RESTRICT`); dilindungi trigger `trg_audit_logs_no_update` & `trg_audit_logs_no_delete` |
| `forum_posts` | Topik diskusi (`parent_id NULL`) & balasan | FK self-reference `parent_id` (`CASCADE`), FK ke `users` (`RESTRICT`), `CHECK` konsistensi `category` & `subject` |
| `forum_subscriptions` | Langganan notifikasi topik per pengguna | Primary Key komposit `(post_id, user_id)`, FK ke `forum_posts` & `users` (`CASCADE`) |
| `personal_access_tokens` | Token Bearer REST API (Laravel Sanctum) | Polymorphic `tokenable` ke `users` |
| `sessions`, `cache`, `jobs` | Tabel infrastruktur bawaan Laravel | Sesi pengguna web, cache, dan antrean |

---

## Akun Simulasi (Database Seeder)

Seluruh akun awal di-seed melalui `DatabaseSeeder` dengan kata sandi di-hash menggunakan `Hash::make('password123')`:

| Role | Nama | Email | Kata Sandi |
|---|---|---|---|
| **Admin** | Administrator | `admin@vulntrack.com` | `password123` |
| **Security Analyst** | Sarah Analyst | `analyst@vulntrack.com` | `password123` |
| **Developer** | Budi Developer | `dev@vulntrack.com` | `password123` |

---

## Cara Instalasi & Menjalankan Aplikasi

### Prasyarat
- **PHP 8.3+** dengan ekstensi `pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo`, `openssl` aktif.
- **Composer 2.x**
- **MySQL 8.0+** atau **MariaDB 10.4+** (misalnya via XAMPP / Laragon).

### Langkah Setup
1. **Instal dependensi PHP:**
   ```bash
   composer install
   ```
2. **Konfigurasi environment (`.env`):**
   Pastikan database `vulntrack` tersedia di MySQL/MariaDB dan konfigurasi `.env` sesuai:
   ```env
   APP_NAME=VulnTrack
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=vulntrack
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Jika belum memiliki `APP_KEY`, jalankan:
   ```bash
   php artisan key:generate
   ```
3. **Jalankan migrasi dan seeder data awal:**
   ```bash
   php artisan migrate:fresh --seed
   ```
4. **Jalankan server pengembangan:**
   ```bash
   php artisan serve
   ```
   Akses aplikasi web di **`http://127.0.0.1:8000`** dan REST API di **`http://127.0.0.1:8000/api`**.

### Menjalankan Pengujian Otomatis
Jalankan seluruh feature test Web dan REST API (menggunakan SQLite in-memory sesuai `phpunit.xml`):
```bash
php artisan test
```
atau langsung via PHPUnit:
```bash
php vendor/phpunit/phpunit/phpunit
```

---

## Struktur Direktori

```text
VulnTrack/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/                     # REST API Controllers (Sanctum)
│   │   │   │   ├── AssetController.php
│   │   │   │   ├── AuditLogController.php
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── RemediationNoteController.php
│   │   │   │   └── VulnerabilityController.php
│   │   │   ├── AssetController.php      # Manajemen Aset (Web)
│   │   │   ├── AuditLogController.php   # Audit Log (Web)
│   │   │   ├── AuthController.php       # Login/Logout sesi & throttling
│   │   │   ├── DashboardController.php  # KPI & data Chart.js
│   │   │   ├── ForumController.php      # Subforum, thread, balasan & subscribe
│   │   │   ├── GuideController.php      # Halaman Bantuan & Panduan
│   │   │   └── VulnerabilityController.php # Tiket, workflow action & unduh PoC
│   │   ├── Middleware/
│   │   │   ├── EnsureUserHasRole.php    # Middleware RBAC (`role:...`)
│   │   │   └── SecurityHeaders.php      # HTTP security headers
│   │   ├── Requests/Api/                # Form Request Validation untuk REST API
│   │   └── Resources/                   # Laravel API Resources (format JSON)
│   ├── Models/                          # Eloquent Models (User, Asset, Vulnerability, dll.)
│   ├── Policies/                        # AssetPolicy & VulnerabilityPolicy
│   ├── Providers/
│   │   └── AppServiceProvider.php       # Registrasi Policy & View Composer sidebar
│   ├── Services/                        # Domain Services (CVSS, SLA, Workflow, Forum, Vuln)
│   └── Support/
│       └── UiHelper.php                 # Helper format tanggal, kode tiket & badge UI
├── bootstrap/
│   └── app.php                          # Registrasi routing, middleware & JSON API errors
├── config/
│   └── vulntrack.php                    # Konstanta SLA, status, severity & aturan PoC
├── database/
│   ├── migrations/                      # Skema tabel, FK, check constraints & triggers
│   └── seeders/
│       └── DatabaseSeeder.php           # Data awal akun demo, aset, tiket, audit & forum
├── public/
│   └── assets/
│       ├── css/app.css                  # Desain High-Craft Light Mode
│       └── js/                          # Script UI, CVSS, Chart.js dashboard & login
├── resources/
│   └── views/
│       ├── layouts/                     # Layout app, guest & partial sidebar/navbar/toasts
│       ├── partials/                    # Tabel tiket & komponen multi-filter
│       ├── auth/                        # Halaman login
│       ├── assets/                      # Halaman manajemen aset
│       ├── audit_logs/                  # Halaman audit log
│       ├── errors/                      # Halaman error kustom (403, 404, 419, 500)
│       ├── forum/                       # Halaman forum diskusi
│       ├── vulnerabilities/             # Daftar, form buat & detail tiket
│       ├── dashboard.blade.php
│       └── guide.blade.php
├── routes/
│   ├── api.php                          # Definisi endpoint REST API Sanctum
│   └── web.php                          # Definisi route aplikasi web
└── tests/Feature/
    ├── RestApiTest.php                  # Uji autentikasi Sanctum, RBAC & CRUD API
    └── WebAppTest.php                   # Uji login, RBAC, workflow tiket & forum
```

---

## Ringkasan Keamanan yang Diterapkan

- **Mitigasi SQL Injection:** Seluruh akses database menggunakan **Eloquent ORM** dan parameterized queries.
- **Mitigasi XSS:** Blade secara default melakukan escaping (`{{ ... }}`) pada seluruh output HTML.
- **Mitigasi CSRF:** Seluruh formulir `POST` web dilindungi middleware CSRF Laravel (`@csrf`), sementara endpoint API memakai autentikasi stateless Bearer Token Sanctum.
- **Mitigasi IDOR & Privilege Escalation:** Ditegakkan berlapis melalui middleware `role`, Policy, `scopeVisibleTo()`, validasi state-machine `WorkflowManager`, serta row-level locking (`lockForUpdate()`) dalam transaksi database.
- **Keamanan Kredensial & Sesi:** Password di-hash menggunakan Bcrypt (`Hash::make()`), login web dilindungi `RateLimiter`, sesi diregenerasi saat autentikasi, dan setiap respons web menyertakan header `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, serta `Referrer-Policy: strict-origin-when-cross-origin`.
- **Keamanan Berkas PoC:** File PoC disimpan di disk privat di luar `public/` dengan nama heksadesimal acak dan hanya dapat diunduh setelah validasi otorisasi serta header `Content-Security-Policy: default-src 'none'`.
