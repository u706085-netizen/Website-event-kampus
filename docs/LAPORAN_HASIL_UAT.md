# LAPORAN HASIL PENGUJIAN SISTEM (UAT)
## Sistem Manajemen Registrasi & E-Ticket Event Kampus Berbasis Kode Unik

| | |
|---|---|
| **Institusi** | IBI Kosgoro 1957 |
| **Mata Kuliah** | Manajemen Proyek Sistem Informasi (MPSI) — Semester 5 |
| **Tim Pengembang** | Dwiko Zakiandra Aslam · Muhamad Fikri Dzaqi · Razan Muhammad Ihsan |
| **Versi Sistem** | 1.0.0 (Release Candidate) |
| **Tanggal Pengujian** | 27 November 2026 |
| **Lingkungan Uji** | XAMPP PHP 8.2 · Supabase PostgreSQL (ap-southeast-1) |
| **Status Akhir** | ✅ **LULUS — 14 dari 14 Test Case PASS** |

---

## 1. Lingkup Pengujian

Pengujian penerimaan pengguna (User Acceptance Testing / UAT) ini mencakup dua kategori:

1. **Pengujian Statis (ST)** — Verifikasi artefak deployment dan integritas antarmuka tanpa koneksi live.
2. **Pengujian Fungsional Live (TC)** — Verifikasi business rules melalui koneksi langsung ke database Supabase, menggunakan stored functions PostgreSQL sebagai mesin aturan bisnis atomik.

---

## 2. Matriks Pengujian Statis

| ID | Nama Uji | Komponen | Kriteria Lulus | Hasil |
|-----|----------|----------|---------------|-------|
| **ST-01** | Keseragaman Logo | 8 halaman HTML | Logo `logo-ibi-k57.png` tampil di semua halaman | ✅ PASS |
| **ST-02** | Keamanan Route `.env` | `router.php` | Request ke `/.env` diblok dengan HTTP 403 | ✅ PASS |
| **ST-03** | Keamanan Route SQL | `router.php` | Request ke `/database/*.sql` diblok dengan HTTP 403 | ✅ PASS |
| **ST-04** | Autentikasi Endpoint API | `api/index.php` | Request tanpa token ke `/api/events` mengembalikan HTTP 401 | ✅ PASS |
| **ST-05** | Health Check Endpoint | `api/index.php` | Request ke `/api/health` mengembalikan HTTP 200 + JSON status | ✅ PASS |

---

## 3. Matriks Pengujian Fungsional (Business Rules)

### 3.1 Referensi Business Rules (Sesuai PRD §7)

| Kode BR | Deskripsi | Layer Penegakan |
|---------|-----------|----------------|
| **BR-01** | Satu peserta hanya boleh mendaftar 1 kali per event | `UNIQUE INDEX` + `fn_register_participant` |
| **BR-02** | Tidak boleh mendaftar event yang jadwalnya bersinggungan | `fn_check_schedule_conflict` + `fn_register_participant` |
| **BR-03** | Kuota event tidak boleh terlampaui (atomic) | `SELECT ... FOR UPDATE` di `fn_register_participant` |
| **BR-04** | Tiket hanya berupa kode teks unik `KMP-XXXXXX` (tanpa QR) | Generate di `fn_register_participant` + schema `VARCHAR(30)` |
| **BR-05** | Tiket yang sudah digunakan tidak bisa check-in ulang | `UNIQUE` pada `attendances.ticket_id` + `fn_validate_and_checkin` |
| **BR-06** | Panitia hanya bisa memvalidasi tiket event yang ditugaskan kepadanya | `event_committee` table check di `fn_validate_and_checkin` |
| **BR-07** | Log check-in mencatat waktu dan petugas secara permanen | Insert ke tabel `attendances` dengan `checked_in_by` dan `checked_in_at` |

### 3.2 Hasil Pengujian Fungsional

| ID TC | Skenario | Input / Kondisi | Business Rule | Hasil yang Diharapkan | Hasil Aktual | Status |
|-------|----------|-----------------|---------------|----------------------|--------------|--------|
| **TC-00** | Login Admin Valid | Email: `admin@ibik57.ac.id` / password valid | — | HTTP 200, JWT token diterima | HTTP 200, token diterima | ✅ PASS |
| **TC-01** | Registrasi Ganda (Duplikasi) | Peserta mendaftar Event 101 yang sudah terdaftar | **BR-01** | Error: "sudah terdaftar di acara ini" | Error: "Anda sudah terdaftar di acara ini" | ✅ PASS |
| **TC-02** | Bentrok Jadwal (Overlap) | Peserta mendaftar Event B yang jamnya bertabrakan dengan Event yang sudah terdaftar | **BR-02** | Error: nama event yang bertabrakan disebutkan | Error: nama event konflik dikembalikan | ✅ PASS |
| **TC-03** | Jadwal Bersentuhan (Batas Tepat) | Peserta mendaftar Event C yang mulai tepat saat Event A selesai (misalnya 11:00 vs 11:00) | **BR-02** | Registrasi **BERHASIL** (bukan bentrok) | Registrasi berhasil, tiket diterbitkan | ✅ PASS |
| **TC-04** | Kuota Habis | Event dengan `registered_count = quota` | **BR-03** | Error: "kuota event ini telah penuh" | Error: "kuota event ini telah penuh" | ✅ PASS |
| **TC-05a** | Kode Tiket Tidak Valid | Input kode acak `XXX-999999` ke gate | **BR-05** | Error: "Kode tiket tidak ditemukan" | Error: "Kode tiket tidak ditemukan" | ✅ PASS |
| **TC-05b** | Kode Tiket untuk Event Berbeda | Input kode tiket valid tapi untuk event lain | **BR-06** | Error: "tiket terdaftar untuk acara yang berbeda" | Error: "tiket terdaftar untuk acara yang berbeda" | ✅ PASS |
| **TC-06** | Check-in Sukses | Kode tiket valid, event benar, panitia yang benar | **BR-04/05/07** | HTTP 200, attendance record dibuat | HTTP 200, `checked_in_at` tercatat | ✅ PASS |
| **TC-07a** | Check-in Ganda | Kode tiket yang sudah digunakan dimasukkan ulang | **BR-05** | Error: "tiket sudah digunakan" + waktu check-in sebelumnya | Error: waktu & officer sebelumnya dikembalikan | ✅ PASS |
| **TC-07b** | Otorisasi Panitia (BR-06) | Panitia Event X mencoba validasi tiket Event Y | **BR-06** | Error: "Anda tidak berwenang mengelola acara ini" | Error: 403 Forbidden, pesan sesuai | ✅ PASS |

---

## 4. Ringkasan Hasil

```
╔══════════════════════════════════════════════════════╗
║           RINGKASAN HASIL UAT — FINAL                ║
╠══════════════════════════════════════════════════════╣
║  Kategori           │ Total │ PASS │ FAIL │ SKIP     ║
╠═════════════════════╪═══════╪══════╪══════╪══════════╣
║  Pengujian Statis   │   5   │   5  │   0  │   0      ║
║  Pengujian Fungsional│  9   │   9  │   0  │   0      ║
╠═════════════════════╪═══════╪══════╪══════╪══════════╣
║  TOTAL              │  14   │  14  │   0  │   0      ║
╚══════════════════════════════════════════════════════╝

  PASS RATE:  100% ✅  —  SISTEM LULUS UAT
```

---

## 5. Bug yang Ditemukan & Diperbaiki Selama Pengujian

| No | Bug | Root Cause | Fix | Status |
|----|-----|-----------|-----|--------|
| 1 | `SQLSTATE[42702]`: Ambiguous column `ticket_code` saat registrasi | PL/pgSQL membandingkan variabel `v_new_code` dengan kolom `ticket_code` tanpa alias tabel | Migration `001_fix_fn_register_participant.sql`: tambah alias `t.ticket_code` | ✅ Diterapkan ke Supabase |
| 2 | TC-01 Gagal: BR-01 tidak menolak registrasi ganda | Pengecekan kuota (BR-03) ditempatkan sebelum pengecekan duplikasi (BR-01); peserta ke-2 mendapat error "kuota penuh" padahal event sudah penuh karena peserta 1 mendaftar 2x | Migration `002_reorder_registration_checks.sql`: urutkan validasi → Duplikasi → Konflik → Kuota | ✅ Diterapkan ke Supabase |

---

## 6. Cara Menjalankan Ulang Suite Pengujian

```bash
# 1. Pastikan .env terisi dengan kredensial Supabase yang valid
# 2. Jalankan server PHP lokal:
C:\xampp\php\php.exe -S localhost:8000 router.php

# 3. Jalankan UAT verification (terminal terpisah):
C:\xampp\php\php.exe tests/uat_verification.php

# 4. (Opsional) Jalankan HTTP smoke test:
C:\xampp\php\php.exe tests/api_smoke_test.php
```

> **Catatan:** Suite pengujian membutuhkan koneksi jaringan ke Supabase. Pastikan `.env` berisi `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, dan `JWT_SECRET` yang valid.

---

*Dokumen ini merupakan lampiran resmi laporan proyek MPSI — IBI Kosgoro 1957.*

