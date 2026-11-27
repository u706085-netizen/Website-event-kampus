# KONTRAK API (API CONTRACT SPECIFICATION)
## Sistem Registrasi & E-Ticket Event Kampus IBI Kosgoro 1957

**Base URL:** `/api`  
**Format Pertukaran Data:** `application/json`  
**Format Autentikasi:** Bearer Token via Header `Authorization: Bearer <jwt_token>`

---

## 1. Standar Response Format

### Response Sukses
```json
{
  "success": true,
  "message": "Operasi berhasil dijalankan",
  "data": { ... }
}
```

### Response Gagal
```json
{
  "success": false,
  "message": "Pesan deskriptif alasan kegagalan",
  "errors": null
}
```

### Standar HTTP Status Code:
* `200 OK`: Permintaan berhasil diproses.
* `201 Created`: Data baru berhasil disimpan.
* `400 Bad Request`: Validasi input gagal / format data salah.
* `401 Unauthorized`: Token tidak ada, tidak valid, atau kedaluwarsa.
* `403 Forbidden`: Pengguna tidak memiliki hak akses role untuk endpoint ini.
* `404 Not Found`: Entitas (event, tiket, pengguna) tidak ditemukan.
* `409 Conflict`: Bentrok jadwal (BR-02), kuota habis (BR-03), tiket sudah digunakan (BR-05).
* `500 Internal Server Error`: Kesalahan server internal atau database error.

---

## 2. Autentikasi (`/api/auth`)

### 2.1. Registrasi Akun Peserta Baru
* **Endpoint:** `POST /api/auth/register`
* **Akses:** Publik
* **Request Body:**
  ```json
  {
    "name": "Arya Pratama",
    "nim_nip": "2110512034",
    "email": "arya.pratama@ibikosgoro1957.ac.id",
    "password": "password123",
    "prodi": "Sistem Informasi"
  }
  ```
* **Response (201 Created):**
  ```json
  {
    "success": true,
    "message": "Akun mahasiswa berhasil didaftarkan.",
    "data": {
      "user": {
        "id": "c0000000-0000-0000-0000-000000000004",
        "name": "Arya Pratama",
        "nim_nip": "2110512034",
        "email": "arya.pratama@ibikosgoro1957.ac.id",
        "role": "peserta",
        "prodi": "Sistem Informasi"
      },
      "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."
    }
  }
  ```

### 2.2. Login Pengguna (Peserta, Panitia, Admin)
* **Endpoint:** `POST /api/auth/login`
* **Akses:** Publik
* **Request Body:**
  ```json
  {
    "email_or_nim": "2110512034",
    "password": "password123"
  }
  ```
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "message": "Login berhasil.",
    "data": {
      "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
      "user": {
        "id": "c0000000-0000-0000-0000-000000000004",
        "name": "Arya Pratama",
        "role": "peserta",
        "nim_nip": "2110512034",
        "prodi": "Sistem Informasi"
      }
    }
  }
  ```

---

## 3. Manajemen Event (`/api/events`)

### 3.1. Daftar Event Aktif
* **Endpoint:** `GET /api/events?category=&q=`
* **Akses:** Publik / Peserta
* **Response (200 OK):**
  ```json
  {
    "success": true,
    "data": [
      {
        "id": 101,
        "title": "National Tech Summit 2026: AI & Future Ecosystem",
        "category": "Teknologi",
        "organizer": "BEM Fasilkom & UKM Robotika",
        "event_date": "2026-12-12",
        "start_time": "08:00",
        "end_time": "11:30",
        "location": "Auditorium Graha Widya Tama, Lt. 3",
        "quota": 500,
        "registered_count": 412,
        "remaining_seats": 88,
        "skk_points": "+4 Poin SKK",
        "status": "on",
        "banner_url": "https://..."
      }
    ]
  }
  ```

### 3.2. Detail Event
* **Endpoint:** `GET /api/events/{id}`
* **Akses:** Publik / Peserta

### 3.3. Buat Pengajuan Event Baru
* **Endpoint:** `POST /api/events`
* **Akses:** Panitia & Admin
* **Request Body:**
  ```json
  {
    "title": "Workshop Machine Learning Terapan",
    "category": "Teknologi",
    "organizer": "HIMSISKO IBI-K57",
    "event_date": "2026-12-20",
    "start_time": "09:00",
    "end_time": "12:00",
    "location": "Lab Komputer 3",
    "quota": 100,
    "skk_points": "+3 Poin SKK",
    "description": "Pengenalan pemodelan ML untuk sistem informasi."
  }
  ```
* **Keterangan:** Panitia yang membuat event otomatis terdaftar di `event_committee` dan event berstatus `pending` menunggu review admin.

### 3.4. Update Status Event (Setujui ON / Akhiri OFF)
* **Endpoint:** `PATCH /api/events/{id}/status`
* **Akses:** Admin (untuk menyetujui PENDING $\rightarrow$ ON), Panitia (untuk mengakhiri ON $\rightarrow$ OFF)
* **Request Body:**
  ```json
  {
    "status": "on"
  }
  ```

---

## 4. Registrasi & Tiket Peserta (`/api/tickets`)

### 4.1. Klaim / Registrasi Tiket Event (BR-01, BR-02, BR-03, BR-04)
* **Endpoint:** `POST /api/events/{id}/register`
* **Akses:** Peserta
* **Request Body:**
  ```json
  {
    "category_tier": "Reguler Mahasiswa"
  }
  ```
* **Response Berhasil (201 Created):**
  ```json
  {
    "success": true,
    "message": "Tiket berhasil diterbitkan!",
    "data": {
      "ticket_code": "KMP-894205",
      "event_title": "National Tech Summit 2026",
      "date": "2026-12-12",
      "start_time": "08:00",
      "end_time": "11:30",
      "location": "Auditorium Graha Widya Tama, Lt. 3",
      "status": "active"
    }
  }
  ```
* **Response Bentrok Jadwal (409 Conflict - BR-02):**
  ```json
  {
    "success": false,
    "message": "Jadwal bentrok! Anda sudah memiliki tiket event \"Tech In Camp\" (11:30 - 14:30 WIB) pada tanggal yang sama."
  }
  ```
* **Response Kuota Penuh (409 Conflict - BR-03):**
  ```json
  {
    "success": false,
    "message": "Maaf, kuota tiket untuk event ini sudah penuh."
  }
  ```

### 4.2. Tiket Milik Pengguna Saat Ini (Tiket Saya)
* **Endpoint:** `GET /api/user/tickets`
* **Akses:** Peserta
* **Response (200 OK):** Mengembalikan seluruh tiket peserta dengan status `active`, `used`, atau `cancelled`.

### 4.3. Pembatalan Tiket oleh Peserta
* **Endpoint:** `POST /api/tickets/{id}/cancel`
* **Akses:** Peserta (hanya pemilik tiket dan sebelum tiket digunakan)

---

## 5. Operasional Gate & Check-in Panitia (`/api/gate`)

### 5.1. Validasi Kode Unik & Check-in (BR-05, BR-06, BR-07)
* **Endpoint:** `POST /api/gate/checkin`
* **Akses:** Panitia Penugasan / Admin
* **Request Body:**
  ```json
  {
    "event_id": 101,
    "ticket_code": "KMP-894205",
    "gate_name": "Gate Utama Timur"
  }
  ```
* **Response Valid (200 OK):**
  ```json
  {
    "success": true,
    "message": "Valid / Masuk Terverifikasi. Selamat datang, Arya Pratama!",
    "data": {
      "ticket_code": "KMP-894205",
      "participant_name": "Arya Pratama",
      "participant_nim": "2110512034",
      "event_title": "National Tech Summit 2026",
      "checked_in_at": "2026-12-12T08:14:22+07:00",
      "officer_name": "BEM Fasilkom IBI-K57"
    }
  }
  ```
* **Response Ditolak - Tiket Sudah Digunakan (409 Conflict - BR-05):**
  ```json
  {
    "success": false,
    "message": "Ditolak! Tiket milik Arya Pratama sudah pernah check-in pada 10:14:22 WIB."
  }
  ```
* **Response Ditolak - Salah Event Penugasan (403 Forbidden - BR-06):**
  ```json
  {
    "success": false,
    "message": "Tiket terdaftar untuk acara lain, bukan acara yang sedang dibuka pada gerbang ini."
  }
  ```

### 5.2. Log Manifest Peserta Event
* **Endpoint:** `GET /api/gate/events/{id}/attendances`
* **Akses:** Panitia Penugasan / Admin
* **Response (200 OK):** Daftar nama peserta, kode tiket, status hadir, jam check-in, dan nama gate.

