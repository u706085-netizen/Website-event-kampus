# KAMUS DATA (DATA DICTIONARY)
## Sistem Manajemen Registrasi & E-Ticket Event Kampus

| | |
|---|---|
| **Institusi** | IBI Kosgoro 1957 |
| **Mata Kuliah** | Manajemen Proyek Sistem Informasi (MPSI) — Semester 5 |
| **Database** | Supabase PostgreSQL (AWS ap-southeast-1) |
| **Versi Schema** | 1.0.0 |

---

## 1. Diagram Relasi Entitas (ERD) — Tekstual

```
┌─────────────┐       ┌──────────────────┐       ┌─────────────────┐
│    users    │──────<│  event_committee │>──────│     events      │
│  (Pengguna) │       │  (Penugasan Pan) │       │   (Agenda)      │
└─────────────┘       └──────────────────┘       └─────────────────┘
       │                                                  │
       │  1                                           1   │
       │  │                                           │   │
       └──┴──────────────────────────────────────────┘   │
       │               registrations                      │
       │              (Pendaftaran)                        │
       │  *                                           *    │
       └──────────────────────────────────────────────────┘
              │
              │ 1:1
              ▼
        ┌──────────┐
        │ tickets  │
        │ (Tiket)  │
        └──────────┘
              │
              │ 1:1
              ▼
        ┌─────────────┐
        │ attendances │
        │ (Check-in)  │
        └─────────────┘

Relasi:
  users (1) ──────────── (*) registrations
  events (1) ─────────── (*) registrations
  registrations (1) ──── (1) tickets
  tickets (1) ─────────── (0..1) attendances
  users (1) ──────────── (*) event_committee
  events (1) ─────────── (*) event_committee
  users (1) ──────────── (*) attendances  [sebagai petugas]
```

---

## 2. Tabel: `users`
> Menyimpan semua pengguna sistem: Mahasiswa (Peserta), Panitia, dan Admin Kemahasiswaan.

| Kolom | Tipe Data | Constraint | Deskripsi |
|-------|-----------|-----------|-----------|
| `id` | `UUID` | `PRIMARY KEY`, `DEFAULT gen_random_uuid()` | Identitas unik pengguna, UUID v4 otomatis |
| `name` | `VARCHAR(150)` | `NOT NULL` | Nama lengkap pengguna |
| `nim_nip` | `VARCHAR(50)` | `NOT NULL`, `UNIQUE` | NIM (mahasiswa) atau NIP (staf/dosen); unik per sistem |
| `email` | `VARCHAR(150)` | `NOT NULL`, `UNIQUE` | Alamat email institusi; digunakan sebagai username login |
| `password_hash` | `VARCHAR(255)` | `NOT NULL` | Hash bcrypt dari kata sandi pengguna |
| `role` | `VARCHAR(20)` | `NOT NULL`, `CHECK IN ('peserta','panitia','admin')` | Peran pengguna dalam sistem |
| `prodi` | `VARCHAR(100)` | `DEFAULT 'Sistem Informasi'` | Program studi pengguna |
| `phone` | `VARCHAR(20)` | nullable | Nomor telepon (opsional) |
| `is_active` | `BOOLEAN` | `DEFAULT TRUE` | Status aktif akun; `FALSE` = dinonaktifkan admin |
| `created_at` | `TIMESTAMPTZ` | `DEFAULT NOW()` | Waktu pembuatan akun |
| `updated_at` | `TIMESTAMPTZ` | `DEFAULT NOW()` | Waktu pembaruan data terakhir |

**Index:** `idx_users_email (email)`, `idx_users_nim_nip (nim_nip)`, `idx_users_role (role)`

**Nilai Valid `role`:**
| Nilai | Keterangan |
|-------|-----------|
| `peserta` | Mahasiswa yang mendaftar dan menghadiri event |
| `panitia` | Staf/mahasiswa yang mengelola event dan memvalidasi tiket di gate |
| `admin` | Admin kemahasiswaan; berwenang mengelola semua event dan pengguna |

---

## 3. Tabel: `events`
> Menyimpan agenda kegiatan kampus: seminar, workshop, kompetisi, dan lainnya.

| Kolom | Tipe Data | Constraint | Deskripsi |
|-------|-----------|-----------|-----------|
| `id` | `BIGINT` | `PRIMARY KEY`, `GENERATED ALWAYS AS IDENTITY` | ID event, auto-increment |
| `title` | `VARCHAR(255)` | `NOT NULL` | Judul/nama event |
| `category` | `VARCHAR(50)` | `NOT NULL` | Kategori event (misal: Seminar, Workshop, Kompetisi) |
| `organizer` | `VARCHAR(150)` | `NOT NULL` | Nama unit/organisasi penyelenggara |
| `event_date` | `DATE` | `NOT NULL` | Tanggal pelaksanaan event |
| `start_time` | `TIME` | `NOT NULL` | Jam mulai event |
| `end_time` | `TIME` | `NOT NULL` | Jam selesai event |
| `location` | `VARCHAR(200)` | `NOT NULL` | Lokasi/tempat pelaksanaan |
| `quota` | `INT` | `NOT NULL`, `CHECK (quota > 0)` | Kapasitas maksimum peserta |
| `registered_count` | `INT` | `NOT NULL`, `DEFAULT 0`, `CHECK (>= 0)` | Jumlah peserta terdaftar saat ini (denormalisasi untuk performa) |
| `skk_points` | `VARCHAR(50)` | `DEFAULT '+2 Poin SKK'` | Poin Satuan Kredit Kegiatan yang diperoleh peserta |
| `banner_url` | `TEXT` | nullable | URL gambar banner event |
| `description` | `TEXT` | nullable | Deskripsi lengkap event |
| `status` | `VARCHAR(20)` | `NOT NULL`, `DEFAULT 'pending'`, `CHECK IN ('pending','on','off')` | Status publikasi event |
| `created_by` | `UUID` | `REFERENCES users(id) ON DELETE SET NULL` | ID pengguna yang membuat event |
| `created_at` | `TIMESTAMPTZ` | `DEFAULT NOW()` | Waktu pembuatan record |
| `updated_at` | `TIMESTAMPTZ` | `DEFAULT NOW()` | Waktu pembaruan terakhir |

**Constraint:** `chk_event_times CHECK (start_time < end_time)` — jam mulai wajib sebelum jam selesai.

**Index:** `idx_events_date (event_date)`, `idx_events_status (status)`

**Nilai Valid `status`:**
| Nilai | Keterangan |
|-------|-----------|
| `pending` | Event menunggu persetujuan admin; belum tampil ke peserta |
| `on` | Event aktif dan terbuka untuk pendaftaran |
| `off` | Event ditutup/selesai; tidak bisa didaftari |

---

## 4. Tabel: `event_committee`
> Memetakan panitia yang berwenang mengelola suatu event (Business Rule BR-06).

| Kolom | Tipe Data | Constraint | Deskripsi |
|-------|-----------|-----------|-----------|
| `id` | `BIGINT` | `PRIMARY KEY`, `GENERATED ALWAYS AS IDENTITY` | ID penugasan |
| `event_id` | `BIGINT` | `NOT NULL`, `REFERENCES events(id) ON DELETE CASCADE` | ID event yang dikelola |
| `user_id` | `UUID` | `NOT NULL`, `REFERENCES users(id) ON DELETE CASCADE` | ID panitia yang ditugaskan |
| `assigned_at` | `TIMESTAMPTZ` | `DEFAULT NOW()` | Waktu penugasan dilakukan |

**Constraint:** `uq_event_committee UNIQUE (event_id, user_id)` — satu panitia tidak bisa ditugaskan ke event yang sama dua kali.

**Index:** `idx_committee_user (user_id)`, `idx_committee_event (event_id)`

---

## 5. Tabel: `registrations`
> Mencatat hubungan antara peserta dengan event yang didaftarkan (Business Rule BR-01, BR-03).

| Kolom | Tipe Data | Constraint | Deskripsi |
|-------|-----------|-----------|-----------|
| `id` | `BIGINT` | `PRIMARY KEY`, `GENERATED ALWAYS AS IDENTITY` | ID registrasi |
| `user_id` | `UUID` | `NOT NULL`, `REFERENCES users(id) ON DELETE CASCADE` | ID peserta |
| `event_id` | `BIGINT` | `NOT NULL`, `REFERENCES events(id) ON DELETE CASCADE` | ID event yang didaftari |
| `category_tier` | `VARCHAR(100)` | `DEFAULT 'Reguler Mahasiswa'` | Kategori tiket (misal: Reguler, VIP) |
| `status` | `VARCHAR(20)` | `NOT NULL`, `DEFAULT 'confirmed'`, `CHECK IN ('confirmed','cancelled')` | Status registrasi |
| `registered_at` | `TIMESTAMPTZ` | `DEFAULT NOW()` | Waktu pendaftaran berhasil |
| `cancelled_at` | `TIMESTAMPTZ` | nullable | Waktu pembatalan (NULL jika masih aktif) |

**Index Unik:** `idx_unique_active_registration UNIQUE (user_id, event_id) WHERE status = 'confirmed'`
> Partial unique index ini adalah penegak BR-01: satu peserta hanya boleh punya 1 registrasi `confirmed` per event. Registrasi yang di-cancel tidak dihitung.

**Index:** `idx_reg_user (user_id)`, `idx_reg_event (event_id)`

---

## 6. Tabel: `tickets`
> Menyimpan kode tiket digital unik per registrasi (Business Rule BR-04, BR-05).

| Kolom | Tipe Data | Constraint | Deskripsi |
|-------|-----------|-----------|-----------|
| `id` | `BIGINT` | `PRIMARY KEY`, `GENERATED ALWAYS AS IDENTITY` | ID tiket |
| `registration_id` | `BIGINT` | `NOT NULL`, `UNIQUE`, `REFERENCES registrations(id) ON DELETE CASCADE` | Referensi ke registrasi; relasi 1:1 |
| `ticket_code` | `VARCHAR(30)` | `NOT NULL`, `UNIQUE` | Kode tiket unik dalam format `KMP-XXXXXX` (6 karakter alfanumerik) |
| `status` | `VARCHAR(20)` | `NOT NULL`, `DEFAULT 'active'`, `CHECK IN ('active','used','cancelled')` | Status tiket saat ini |
| `created_at` | `TIMESTAMPTZ` | `DEFAULT NOW()` | Waktu tiket diterbitkan |
| `updated_at` | `TIMESTAMPTZ` | `DEFAULT NOW()` | Waktu status tiket diperbarui |

**Index:** `idx_tickets_code (ticket_code)`, `idx_tickets_status (status)`

**Nilai Valid `status`:**
| Nilai | Keterangan |
|-------|-----------|
| `active` | Tiket diterbitkan, belum digunakan untuk check-in |
| `used` | Tiket sudah digunakan saat check-in; tidak bisa digunakan lagi |
| `cancelled` | Tiket dibatalkan karena registrasi dibatalkan |

**Format `ticket_code`:**
- Prefix: `KMP-` (tetap)
- Suffix: 6 karakter alfanumerik uppercase (A-Z, 0-9)
- Contoh: `KMP-894205`, `KMP-XJ3A7Q`
- Dihasilkan secara acak dan diperiksa keunikannya sebelum disimpan

---

## 7. Tabel: `attendances`
> Mencatat log check-in peserta di gate event (Business Rule BR-05, BR-07).

| Kolom | Tipe Data | Constraint | Deskripsi |
|-------|-----------|-----------|-----------|
| `id` | `BIGINT` | `PRIMARY KEY`, `GENERATED ALWAYS AS IDENTITY` | ID record kehadiran |
| `ticket_id` | `BIGINT` | `NOT NULL`, `UNIQUE`, `REFERENCES tickets(id) ON DELETE RESTRICT` | Referensi ke tiket; relasi 1:1 (mencegah check-in ganda via DB) |
| `checked_in_at` | `TIMESTAMPTZ` | `DEFAULT NOW()` | Waktu tepat saat check-in dilakukan |
| `checked_in_by` | `UUID` | `NOT NULL`, `REFERENCES users(id) ON DELETE RESTRICT` | ID panitia yang melakukan scan/validasi |
| `gate_name` | `VARCHAR(100)` | `DEFAULT 'Gate Utama'` | Nama pintu masuk yang digunakan |
| `notes` | `TEXT` | nullable | Catatan tambahan dari petugas (opsional) |

**Index:** `idx_attendances_ticket (ticket_id)`, `idx_attendances_officer (checked_in_by)`

> **ON DELETE RESTRICT** pada `ticket_id` dan `checked_in_by` memastikan record kehadiran tidak terhapus meski pengguna atau tiket dihapus — menjaga integritas audit log.

---

## 8. Stored Functions (Mesin Aturan Bisnis)

| Fungsi | Parameter | Return | Deskripsi |
|--------|-----------|--------|-----------|
| `fn_check_schedule_conflict(user_id, event_id)` | UUID, BIGINT | TABLE(is_conflict, event_id, title, time_range) | Memeriksa apakah peserta memiliki event lain yang jadwalnya bersinggungan (BR-02) |
| `fn_register_participant(user_id, event_id, category)` | UUID, BIGINT, VARCHAR | JSON | Proses registrasi atomik: cek duplikasi → cek konflik jadwal → cek kuota → insert registrasi & tiket dalam satu transaksi (BR-01, BR-02, BR-03, BR-04) |
| `fn_validate_and_checkin(ticket_code, officer_id, event_id, gate_name)` | VARCHAR, UUID, BIGINT, VARCHAR | JSON | Validasi tiket dan catat kehadiran secara atomik: cek kode → cek event sesuai → cek otorisasi panitia → cek belum digunakan → update status tiket & insert attendance (BR-05, BR-06, BR-07) |

---

*Dokumen ini merupakan lampiran resmi laporan proyek MPSI — IBI Kosgoro 1957.*

