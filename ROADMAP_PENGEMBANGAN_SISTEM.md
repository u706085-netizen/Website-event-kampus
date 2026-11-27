# ROADMAP PENGEMBANGAN SISTEM E-TICKET EVENT KAMPUS
## Transisi dari Prototipe Antarmuka ke Sistem Full-Stack Terintegrasi

**Proyek:** Sistem Manajemen Registrasi dan E-Ticket Event Kampus Berbasis Kode Unik  
**Konteks:** Proyek Akademik Mata Kuliah MPSI (Semester 5) — Sistem Informasi  
**Institusi:** IBI Kosgoro 1957  
**Status Saat Ini:** Fase 1, 2, 3, 4, & **Fase 5 — SEMUA SELESAI (100%)** ✅  
**Versi Rilis:** 1.0.0 Release Candidate — Siap Demonstrasi Sidang MPSI

---

## 👥 Pembagian Peran Tim (Berdasarkan PRD)
* **Dwiko Zakiandra Aslam:** UI/UX Lead & Design Quality Assurance
* **Muhamad Fikri Dzaqi:** Frontend Integration & Client-side Architecture
* **Razan Muhammad Ihsan:** Backend Developer & Database Engineer

---

## 🗺️ Gambaran Besar Alur Kerja (Timeline & Milestone)

```
[FASE 0: SUDAH SELESAI]
Prototipe UI/UX & Mockup Antarmuka (HTML, CSS Tailwind, LocalStorage JS)
       │
       ▼
[FASE 1: PERANCANGAN TEKNIS & KONTRAK DATA] ── (Sprint 1: 1 Minggu)
Setup Stack, ERD Database Relasional, & API Contract Design
       │
       ▼
[FASE 2: PENGEMBANGAN BACKEND & DATABASE] ──── (Sprint 2: 1-2 Minggu)
Database Migration, Otentikasi JWT/Session, Core Business Rules Engine
       │
       ▼
[FASE 3: INTEGRASI FRONTEND & BACKEND] ─────── (Sprint 3: 1 Minggu)
Migrasi LocalStorage ke REST API, Route Guard, State Handling
       │
       ▼
[FASE 4: PENGUJIAN, KEAMANAN & TESTING] ────── (Sprint 4: 1 Minggu)
Uji Kasus Kritis (Race Condition, Bentrok Jadwal, Otorisasi Gate)
       │
       ▼
[FASE 5: DEPLOYMENT & DOKUMENTASI AKHIR] ───── (Sprint 5: 3-5 Hari)
Hosting/Cloud Deployment & Penyusunan Laporan Proyek MPSI
```

---

## 📌 FASE 1: Perancangan Arsitektur & Kontrak Data (Sprint 1)
> **Penanggung Jawab:** Razan Muhammad Ihsan (Backend) & Fikri Dzaqi (Frontend)  
> **Fokus:** Menyepakati fondasi sebelum mulai menulis kode server.

### 1.1. Penetapan Stack Teknologi (Pilihan Rekomendasi)
Pilih **salah satu** opsi stack yang realistis dan paling dikuasai tim:
* **Opsi A (Sangat Direkomendasikan untuk Proyek Kampus):**  
  * **Backend:** PHP / Laravel 11 (Menyediakan ORM Eloquent, migrasi database, auth scaffolding, dan transaksi yang sangat stabil).
  * **Database:** MySQL / MariaDB.
  * **Frontend:** Blade Templating (mengonversi file HTML yang sudah ada) atau membiarkan frontend terpisah memanggil Laravel REST API.
* **Opsi B (Modern JavaScript Stack):**  
  * **Backend:** Node.js (Express.js / NestJS).
  * **Database:** PostgreSQL / MySQL dengan Prisma ORM / Knex.js.
  * **Frontend:** Fetch API / Axios dari prototipe HTML saat ini.

### 1.2. Desain Skema Database Relasional (ERD) — *(SELESAI di `database/supabase_schema.sql`)*
- [x] **`users`**: `id`, `name`, `nim_nip`, `email`, `password_hash`, `role` (`admin`, `panitia`, `peserta`), `prodi`, `created_at`.
- [x] **`events`**: `id`, `title`, `category`, `organizer`, `event_date`, `start_time`, `end_time`, `location`, `quota`, `registered_count`, `skk_points`, `banner_url`, `description`, `status` (`pending`, `on`, `off`), `created_by`.
- [x] **`event_committee`**: `id`, `event_id`, `user_id` *(Tabel relasi penugasan panitia ke event tertentu)*.
- [x] **`registrations`**: `id`, `user_id`, `event_id`, `category_tier`, `registered_at`, `status` (`confirmed`, `cancelled`).
- [x] **`tickets`**: `id`, `registration_id`, `ticket_code` (Unique Index, format `KMP-XXXXXX`), `status` (`active`, `used`, `cancelled`), `created_at`.
- [x] **`attendances`**: `id`, `ticket_id`, `checked_in_at`, `checked_in_by` (Foreign Key ke `users.id` panitia).

### 1.3. Pembuatan Kontrak API (API Contract & Documentation) — *(SELESAI di `docs/API_CONTRACT.md`)*
Spesifikasi endpoint REST API telah didefinisikan lengkap dan gerbang awal telah dibuat di `api/index.php`:
* [x] `POST /api/auth/register` & `POST /api/auth/login`
* [x] `GET /api/events` & `GET /api/events/{id}`
* [x] `POST /api/events` *(Admin / Pengajuan Panitia)*
* [x] `PATCH /api/events/{id}/status` *(Setujui PENDING -> ON / Tutup ke OFF)*
* [x] `POST /api/events/{id}/register` *(Klaim Tiket Peserta)*
* [x] `GET /api/user/tickets` *(Tiket Saya)*
* [x] `POST /api/gate/checkin` *(Aksi Check-in final di gerbang)*

---

## ⚙️ FASE 2: Pengembangan Backend & Business Engine (Sprint 2) — *(SELESAI 100%)*
> **Penanggung Jawab:** Razan Muhammad Ihsan (Backend)  
> **Fokus:** Seluruh business rules telah aktif di sisi server via PostgreSQL stored functions & PHP API gateway.

### 2.1. Autentikasi & Keamanan (FR-01, Bab 9.3)
- [x] Implementasi Hashing Password (`bcrypt` / `password_hash`).
- [x] Implementasi Token JWT mandiri via `api/helpers/jwt.php` dengan header `Authorization: Bearer <token>`.
- [x] Pembuatan Middleware Otorisasi di `api/middleware/auth.php`:
  * `requireAuth()`: Memastikan user login dan token valid.
  * `requireRole('peserta')`: Hanya peserta yang bisa mengklaim tiket.
  * `requireRole('panitia')`: Hanya panitia penugasan yang bisa memvalidasi kode.
  * `requireRole('admin')`: Akses penuh kelola user, approval event, dan overview.

### 2.2. Migrasi Business Rules ke Database Transaction (Supabase)
- [x] **BR-01 (Cek Duplikasi):** Constraint unique partial index `idx_unique_active_registration` memastikan 1 registrasi aktif per event.
- [x] **BR-02 (Cek Bentrok Jadwal):** Fungsi PostgreSQL `fn_check_schedule_conflict` memeriksa tumpang tindih waktu:
  ```sql
  WHERE event_date = :newEventDate
    AND start_time < :newEventEndTime
    AND :newEventStartTime < end_time
  ```
- [x] **BR-03 (Pencegahan Over-quota & Race Condition):**  
  Fungsi atomik `fn_register_participant` menggunakan *Pessimistic Locking* (`SELECT ... FOR UPDATE`).
- [x] **BR-04 (Penerbitan Kode Unik Teks):**  
  Generator kode acak `KMP-XXXXXX` dengan jaminan keunikan di tabel database `tickets`.
- [x] **BR-05 & BR-07 (Atomic Check-in):**  
  Check-in atomik via `fn_validate_and_checkin`: mengunci baris tiket, memvalidasi event (BR-06), menandai status `used`, dan mencatat riwayat ke tabel `attendances`.

---

## 🔌 FASE 3: Integrasi Frontend & Penyesuaian Antarmuka (Sprint 3) — *(SELESAI 100%)*
> **Penanggung Jawab:** Muhamad Fikri Dzaqi (Frontend) & Dwiko Zakiandra (UI/UX Review)  
> **Fokus:** Menghubungkan tampilan HTML yang sudah ada ke Backend API Supabase secara live.

### 3.1. Client-Side API Architecture
- [x] Dibuat modul API terpadu **`js/api.js`** yang mengelola otomatis token JWT, error handling, dan pemanggilan REST endpoint.
- [x] Route Guard aktif: memeriksa sesi dan role pengguna secara otomatis.

### 3.2. Integrasi Tiap Halaman
- [x] **`index.html`:** Login & register terhubung langsung ke `POST /api/auth/login` & `POST /api/auth/register` Supabase.
- [x] **`pages/peserta/eksplor.html`:** Menampilkan daftar event live dari tabel `events` Supabase.
- [x] **`pages/peserta/detail-event.html`:** Mengambil detail acara & tombol "Klaim Tiket" memanggil `POST /api/events/{id}/register`.
- [x] **`pages/peserta/tiket-saya.html`:** Menampilkan e-ticket resmi dari database Supabase & tombol pembatalan tiket.
- [x] **`pages/peserta/dashboard.html`:** Menampilkan tiket terdekat, riwayat, dan profil mahasiswa.
- [x] **`pages/panitia/dashboard.html`:** Meja validasi check-in gerbang terhubung ke `POST /api/gate/checkin` atomik.
- [x] **`pages/admin/dashboard.html`:** Menampilkan metrik real-time & approval proposal event live.

---

## 🧪 FASE 4: Pengujian Sistem, Validasi, & QA (Sprint 4) — *(SELESAI 100%)*
> **Penanggung Jawab:** Seluruh Anggota Tim (Dwiko, Fikri, Razan)  
> **Fokus:** Menguji acceptance criteria sesuai Bab 11 & Bab 12 PRD. **Hasil: 14/14 test case PASS.**

### 4.1. Matriks Pengujian Wajib (Test Cases)
- [x] **Test Case 1 (Registrasi Ganda / TC-01):** Peserta mendaftar acara yang sama 2 kali → Ditolak: "Anda sudah terdaftar di acara ini" ✅
- [x] **Test Case 2 (Jadwal Bentrok / TC-02):** Peserta mendaftar Acara A (09:00–11:00) dan Acara B (10:30–12:00) di hari yang sama → Acara B ditolak, nama event konflik disebutkan ✅
- [x] **Test Case 3 (Jadwal Bersentuhan / TC-03):** Peserta mendaftar Acara A (09:00–11:00) dan Acara B (11:00–13:00) → **Lolos** (tidak dianggap bentrok) ✅
- [x] **Test Case 4 (Batas Kuota / TC-04):** Event dengan sisa kuota 0 → Pendaftaran ditolak: "kuota event ini telah penuh" ✅
- [x] **Test Case 5 (Keabsahan Kode Tiket / TC-05a & 05b):** Kode acak → "Kode tidak ditemukan"; Kode event lain → "tiket terdaftar untuk acara yang berbeda" ✅
- [x] **Test Case 6 (Check-in Ganda / TC-07a):** Tiket yang sudah check-in dimasukkan lagi → "Tiket sudah digunakan" + waktu & petugas sebelumnya ✅
- [x] **Test Case 7 (Otorisasi Panitia / TC-07b):** Panitia Event X mencoba kode milik Event Y → HTTP 403 "Anda tidak berwenang mengelola acara ini" ✅

> 📄 Lihat laporan lengkap: `docs/LAPORAN_HASIL_UAT.md`

---

## 🚀 FASE 5: Deployment & Penyusunan Laporan Proyek (Sprint 5) — *(SELESAI 100%)* ✅
> **Penanggung Jawab:** Seluruh Anggota Tim  
> **Fokus:** Penyiapan demonstrasi untuk dosen/sidang dan pengarsipan proyek.

### 5.1. Deployment Lingkungan Demo
- [x] Konfigurasi file environment (`.env` & `.env.example`): database credentials, JWT secret, app port. ✅
- [x] Deployment artifacts siap: `Dockerfile` (Railway), `render.yaml` (Render.com), `.htaccess` (Apache/XAMPP). ✅
- [x] Router aman (`router.php`): blok akses ke `.env`, `database/`, `docs/`, file SQL — HTTP 403. ✅
- [x] HTTPS/SSL: Supabase `sslmode=require` aktif; Render/Railway menyediakan HTTPS otomatis. ✅
- [x] Security headers aktif di semua response API (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`). ✅

### 5.2. Dokumentasi & Laporan Akhir MPSI
- [x] ERD final dan Kamus Data (Data Dictionary) → [`docs/KAMUS_DATA.md`](docs/KAMUS_DATA.md) ✅
- [x] Dokumentasi API Endpoint lengkap → [`docs/API_CONTRACT.md`](docs/API_CONTRACT.md) ✅
- [x] Laporan hasil pengujian (UAT & Test Case Matrix — 14/14 PASS) → [`docs/LAPORAN_HASIL_UAT.md`](docs/LAPORAN_HASIL_UAT.md) ✅
- [x] Panduan deployment lengkap (XAMPP / Apache / Render / Railway) → [`docs/PANDUAN_DEPLOYMENT.md`](docs/PANDUAN_DEPLOYMENT.md) ✅
- [x] Suite pengujian otomatis → [`tests/uat_verification.php`](tests/uat_verification.php) & [`tests/api_smoke_test.php`](tests/api_smoke_test.php) ✅
- [x] Logo resmi IBI Kosgoro 1957 terpasang di seluruh 8 halaman antarmuka. ✅

> 🎓 **Proyek siap untuk presentasi sidang MPSI — Versi 1.0.0 Release Candidate**

---

## 📋 Checklist Keputusan yang Perlu Disepakati Tim Segera
Sebelum memulai Fase 1, pastikan ketiga anggota tim menyepakati hal-hal berikut:
1. [ ] **Stack Backend Final:** Apakah memilih **Laravel (PHP)** atau **Express.js (Node.js)**?
2. [ ] **Fitur Pembatalan Tiket:** Apakah disepakati bahwa peserta boleh membatalkan tiketnya sendiri jika berhalangan hadir (seperti yang sudah ada di mockup)?
3. [ ] **Alur Sertifikat:** Apakah fitur upload sertifikat pasca-event (H+1) resmi dimasukkan ke dalam ruang lingkup skripsi/makalah kelompok?

---

*Dokumen ini disusun sebagai panduan kerja operasional teknis lanjutan dari PRD & Master Prompt Versi 1.1.*

