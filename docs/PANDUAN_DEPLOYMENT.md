# PANDUAN DEPLOYMENT
## Sistem Manajemen Registrasi & E-Ticket Event Kampus

| | |
|---|---|
| **Institusi** | IBI Kosgoro 1957 |
| **Mata Kuliah** | Manajemen Proyek Sistem Informasi (MPSI) — Semester 5 |
| **Stack** | PHP 8.2 + Supabase PostgreSQL + HTML/CSS/JS (Tailwind CDN) |
| **Versi** | 1.0.0 |

---

## 1. Prasyarat Sistem

| Komponen | Versi Minimum | Catatan |
|----------|--------------|---------|
| PHP | 8.2 | Ekstensi `pdo_pgsql` dan `pgsql` wajib aktif |
| PostgreSQL | 15 (via Supabase) | Koneksi shared pooler port 5432 |
| Web Server | XAMPP / Apache / Nginx / PHP built-in | Lihat bagian 3.x |

**Ekstensi PHP yang wajib aktif** (cek dengan `php -m`):
- `pdo_pgsql`
- `pgsql`
- `openssl`
- `mbstring`
- `json`

---

## 2. Konfigurasi Environment (`.env`)

Salin `.env.example` menjadi `.env` dan isi semua nilai:

```bash
cp .env.example .env
```

```dotenv
# ============================================================
# DATABASE — Supabase Shared Pooler
# ============================================================
DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com
DB_PORT=5432
DB_NAME=postgres
DB_USER=postgres.XXXXXXXXXXXXXXXXXXXX          # Ganti dengan project ref Supabase Anda
DB_PASSWORD=YourSupabasePassword               # Ganti dengan password database
DB_SSLMODE=require

# Alternatif: gunakan DATABASE_URL (Railway/Render/Heroku)
# DATABASE_URL=postgresql://user:pass@host:5432/postgres

# ============================================================
# APLIKASI
# ============================================================
APP_ENV=production          # production | development
APP_DEBUG=false             # true hanya untuk debugging
APP_PORT=8000               # Port server built-in PHP
JWT_SECRET=GANTI_DENGAN_STRING_ACAK_MINIMUM_32_KARAKTER
JWT_EXPIRY_HOURS=24
```

> ⚠️ **JANGAN** commit file `.env` ke Git. File ini sudah terdaftar di `.gitignore`.

---

## 3. Metode Deployment

### 3.1 Lokal dengan XAMPP (Demonstrasi / Development)

**Langkah-langkah:**

1. Install XAMPP (PHP 8.2+): https://www.apachefriends.org/
2. Pastikan ekstensi PostgreSQL aktif di `php.ini`:
   ```ini
   extension=pdo_pgsql
   extension=pgsql
   ```
3. Clone/salin project ke direktori manapun (tidak perlu `htdocs`).
4. Buat file `.env` sesuai bagian 2.
5. Jalankan server built-in PHP:
   ```powershell
   cd "C:\path\ke\etiketing"
   C:\xampp\php\php.exe -S localhost:8000 router.php
   ```
6. Buka browser: http://localhost:8000

---

### 3.2 Apache (XAMPP `htdocs` / cPanel / VPS)

1. Salin project ke `C:\xampp\htdocs\etiketing\` atau direktori `public_html`.
2. Pastikan `mod_rewrite` diaktifkan di Apache.
3. File `.htaccess` sudah tersedia di root project — mengatur:
   - Routing semua request ke `api/index.php` untuk path `/api/*`
   - Blok akses ke `.env`, `database/`, `docs/`, file sensitif
   - (Opsional) Redirect HTTP ke HTTPS
4. Buat `.env` sesuai bagian 2.
5. URL akses: `http://localhost/etiketing/`

**Aktifkan `mod_rewrite` di XAMPP:**
- Buka `C:\xampp\apache\conf\httpd.conf`
- Pastikan baris berikut tidak dikomentari: `LoadModule rewrite_module modules/mod_rewrite.so`
- Restart Apache.

---

### 3.3 Render.com (Cloud — Rekomendasi untuk Demo Dosen)

Render.com menyediakan free tier dengan HTTPS otomatis.

1. **Push ke GitHub:**
   ```bash
   git init
   git add .
   git commit -m "Initial deployment"
   git remote add origin https://github.com/username/etiketing.git
   git push -u origin main
   ```

2. **Buat Web Service di Render:**
   - Login ke https://render.com → New → Web Service
   - Connect ke repository GitHub
   - Render akan mendeteksi `render.yaml` secara otomatis

3. **Konfigurasi `render.yaml`** (sudah ada di project):
   ```yaml
   services:
     - type: web
       name: etiketing-ibik57
       env: php
       region: singapore
       buildCommand: ""
       startCommand: php -S 0.0.0.0:$PORT router.php
   ```

4. **Set Environment Variables di Render Dashboard:**
   - Buka tab "Environment" di service Render Anda
   - Tambahkan: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `JWT_SECRET`
   - Atau gunakan `DATABASE_URL` jika ingin satu variabel

5. Deploy otomatis saat push ke GitHub. URL format: `https://etiketing-ibik57.onrender.com`

---

### 3.4 Railway.app (Cloud — Alternatif dengan Docker)

1. **Pastikan `Dockerfile` ada** (sudah tersedia di project):
   ```dockerfile
   FROM php:8.2-cli-alpine
   RUN docker-php-ext-install pdo pdo_pgsql
   WORKDIR /app
   COPY . .
   EXPOSE $PORT
   CMD php -S 0.0.0.0:$PORT router.php
   ```

2. **Deploy ke Railway:**
   - Login ke https://railway.app → New Project → Deploy from GitHub
   - Railway otomatis mendeteksi Dockerfile
   - Set environment variables di tab "Variables":
     ```
     DATABASE_URL=postgresql://user:pass@host:5432/postgres
     JWT_SECRET=your-secret-here
     APP_ENV=production
     ```

3. URL format: `https://etiketing-production.up.railway.app`

---

## 4. Migrasi Database

Jika perlu menerapkan migration baru ke Supabase:

```bash
# Jalankan script migrasi
C:\xampp\php\php.exe database/apply_migrations.php
```

Script ini akan membaca semua file `.sql` di `database/migrations/` secara berurutan dan menerapkannya.

**Migration yang sudah diterapkan:**
| File | Deskripsi | Status |
|------|-----------|--------|
| `001_fix_fn_register_participant.sql` | Fix ambiguous column `ticket_code` di stored function | ✅ Applied |
| `002_reorder_registration_checks.sql` | Reorder validasi: Duplikasi → Konflik → Kuota | ✅ Applied |

---

## 5. Verifikasi Deployment

Setelah deploy, verifikasi endpoint berikut:

| Endpoint | Method | Ekspektasi | Keterangan |
|----------|--------|-----------|-----------|
| `/` | GET | HTTP 200, halaman login tampil | Static file |
| `/api/health` | GET | `{"status":"ok"}` | Health check |
| `/.env` | GET | HTTP 403 | Security check |
| `/database/supabase_schema.sql` | GET | HTTP 403 | Security check |
| `/api/events` | GET | HTTP 401 `{"message":"Unauthorized"}` | Auth check |

**Jalankan smoke test:**
```bash
# Start server (terminal 1):
C:\xampp\php\php.exe -S localhost:8000 router.php

# Run smoke test (terminal 2):
C:\xampp\php\php.exe tests/api_smoke_test.php
```

---

## 6. Variabel Environment — Referensi Lengkap

| Variabel | Wajib | Default | Deskripsi |
|----------|-------|---------|-----------|
| `DB_HOST` | ✅ | — | Host database PostgreSQL |
| `DB_PORT` | ✅ | `5432` | Port database |
| `DB_NAME` | ✅ | `postgres` | Nama database |
| `DB_USER` | ✅ | — | Username database |
| `DB_PASSWORD` | ✅ | — | Password database |
| `DB_SSLMODE` | ❌ | `require` | Mode SSL koneksi |
| `DATABASE_URL` | ❌ | — | Connection URI (menggantikan DB_* jika ada) |
| `JWT_SECRET` | ✅ | — | Secret key untuk signing JWT (min 32 karakter) |
| `JWT_EXPIRY_HOURS` | ❌ | `24` | Masa berlaku token JWT dalam jam |
| `APP_ENV` | ❌ | `development` | Environment: `production` atau `development` |
| `APP_DEBUG` | ❌ | `false` | Aktifkan debug output |
| `APP_PORT` | ❌ | `8000` | Port server built-in PHP |

---

## 7. Keamanan Production Checklist

- [ ] `APP_ENV=production` dan `APP_DEBUG=false` di `.env`
- [ ] `JWT_SECRET` adalah string acak minimal 32 karakter (gunakan `openssl rand -base64 32`)
- [ ] File `.env` tidak ter-commit ke repository Git
- [ ] Akses ke `/.env`, `/database/`, `/docs/` mengembalikan HTTP 403
- [ ] HTTPS aktif (otomatis di Render/Railway; aktifkan di `.htaccess` untuk Apache)
- [ ] Password database menggunakan karakter yang aman (percent-encode jika ada karakter khusus di URL)

---

*Dokumen ini merupakan lampiran resmi laporan proyek MPSI — IBI Kosgoro 1957.*

