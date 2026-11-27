-- =============================================================================
-- SISTEM MANAJEMEN REGISTRASI DAN E-TICKET EVENT KAMPUS BERBASIS KODE UNIK
-- DDL & BUSINESS LOGIC SCHEMA UNTUK SUPABASE (POSTGRESQL)
-- Institusi: IBI Kosgoro 1957 | Mata Kuliah: MPSI (Semester 5)
-- =============================================================================

-- Pastikan extension pgcrypto aktif untuk uuid & hashing jika diperlukan
CREATE EXTENSION IF NOT EXISTS "pgcrypto";

-- =============================================================================
-- 1. DROP EXISTING OBJECTS (Untuk reset / migrasi bersih)
-- =============================================================================
DROP FUNCTION IF EXISTS fn_validate_and_checkin(VARCHAR, UUID, BIGINT, VARCHAR);
DROP FUNCTION IF EXISTS fn_validate_and_checkin(VARCHAR, UUID, BIGINT);
DROP FUNCTION IF EXISTS fn_register_participant(UUID, BIGINT, VARCHAR);
DROP FUNCTION IF EXISTS fn_check_schedule_conflict(UUID, BIGINT);
DROP TABLE IF EXISTS attendances CASCADE;
DROP TABLE IF EXISTS tickets CASCADE;
DROP TABLE IF EXISTS registrations CASCADE;
DROP TABLE IF EXISTS event_committee CASCADE;
DROP TABLE IF EXISTS events CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- =============================================================================
-- 2. TABEL PENGGUNA (users)
-- Menampung Peserta (Mahasiswa), Panitia Event, dan Admin Kemahasiswaan
-- =============================================================================
CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(150) NOT NULL,
    nim_nip VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('peserta', 'panitia', 'admin')),
    prodi VARCHAR(100) DEFAULT 'Sistem Informasi',
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_nim_nip ON users(nim_nip);
CREATE INDEX idx_users_role ON users(role);

-- =============================================================================
-- 3. TABEL EVENT (events)
-- Menampung agenda kegiatan kampus, jadwal, lokasi, kuota, dan status publikasi
-- =============================================================================
CREATE TABLE events (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(50) NOT NULL,
    organizer VARCHAR(150) NOT NULL,
    event_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    location VARCHAR(200) NOT NULL,
    quota INT NOT NULL CHECK (quota > 0),
    registered_count INT NOT NULL DEFAULT 0 CHECK (registered_count >= 0),
    skk_points VARCHAR(50) DEFAULT '+2 Poin SKK',
    banner_url TEXT DEFAULT 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&q=80&w=900',
    description TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'on', 'off')),
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW(),
    CONSTRAINT chk_event_times CHECK (start_time < end_time)
);

CREATE INDEX idx_events_date ON events(event_date);
CREATE INDEX idx_events_status ON events(status);

-- =============================================================================
-- 4. TABEL PENUGASAN PANITIA (event_committee) - BR-06
-- Menentukan Panitia mana yang berhak mengelola & memvalidasi event tertentu
-- =============================================================================
CREATE TABLE event_committee (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    event_id BIGINT NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    assigned_at TIMESTAMPTZ DEFAULT NOW(),
    CONSTRAINT uq_event_committee UNIQUE (event_id, user_id)
);

CREATE INDEX idx_committee_user ON event_committee(user_id);
CREATE INDEX idx_committee_event ON event_committee(event_id);

-- =============================================================================
-- 5. TABEL REGISTRASI (registrations) - BR-01, BR-03
-- Menghubungkan peserta dengan event yang didaftarkan
-- =============================================================================
CREATE TABLE registrations (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    event_id BIGINT NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    category_tier VARCHAR(100) DEFAULT 'Reguler Mahasiswa',
    status VARCHAR(20) NOT NULL DEFAULT 'confirmed' CHECK (status IN ('confirmed', 'cancelled')),
    registered_at TIMESTAMPTZ DEFAULT NOW(),
    cancelled_at TIMESTAMPTZ
);

-- BR-01: Satu peserta hanya boleh memiliki 1 registrasi berstatus confirmed untuk event yang sama
CREATE UNIQUE INDEX idx_unique_active_registration 
ON registrations (user_id, event_id) 
WHERE status = 'confirmed';

CREATE INDEX idx_reg_user ON registrations(user_id);
CREATE INDEX idx_reg_event ON registrations(event_id);

-- =============================================================================
-- 6. TABEL TIKET DIGITAL (tickets) - BR-04, BR-05
-- Kode unik teks (KMP-XXXXXX) tanpa QR Code
-- =============================================================================
CREATE TABLE tickets (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    registration_id BIGINT NOT NULL UNIQUE REFERENCES registrations(id) ON DELETE CASCADE,
    ticket_code VARCHAR(30) NOT NULL UNIQUE,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'used', 'cancelled')),
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_tickets_code ON tickets(ticket_code);
CREATE INDEX idx_tickets_status ON tickets(status);

-- =============================================================================
-- 7. TABEL KEHADIRAN / CHECK-IN (attendances) - BR-05, BR-07
-- Mencatat waktu masuk gerbang dan petugas yang melakukan validasi
-- =============================================================================
CREATE TABLE attendances (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    ticket_id BIGINT NOT NULL UNIQUE REFERENCES tickets(id) ON DELETE RESTRICT,
    checked_in_at TIMESTAMPTZ DEFAULT NOW(),
    checked_in_by UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    gate_name VARCHAR(100) DEFAULT 'Gate Utama',
    notes TEXT
);

CREATE INDEX idx_attendances_ticket ON attendances(ticket_id);
CREATE INDEX idx_attendances_officer ON attendances(checked_in_by);

-- =============================================================================
-- 8. STORED FUNCTIONS & ATOMIC BUSINESS RULES ENGINE
-- Mencegah race condition dan memastikan integritas data sesuai PRD
-- =============================================================================

-- -----------------------------------------------------------------------------
-- BR-02: Fungsi Pemeriksaan Bentrok Jadwal
-- Rumus PRD baris 382: existing_start < new_end AND new_start < existing_end
-- Batas waktu tepat (misal 11:00 vs 11:00) BUKAN bentrok
-- -----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_check_schedule_conflict(
    p_user_id UUID,
    p_new_event_id BIGINT
)
RETURNS TABLE (
    is_conflict BOOLEAN,
    conflict_event_id BIGINT,
    conflict_event_title VARCHAR,
    conflict_time_range TEXT
) AS $$
DECLARE
    v_new_date DATE;
    v_new_start TIME;
    v_new_end TIME;
    r RECORD;
BEGIN
    -- Ambil jadwal event yang hendak didaftarkan
    SELECT event_date, start_time, end_time 
    INTO v_new_date, v_new_start, v_new_end
    FROM events 
    WHERE id = p_new_event_id;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Event tidak ditemukan.';
    END IF;

    -- Cari event lain milik peserta yang aktif pada tanggal yang sama dan bersinggungan waktu
    FOR r IN
        SELECT e.id, e.title, e.start_time, e.end_time
        FROM registrations r_reg
        JOIN events e ON r_reg.event_id = e.id
        WHERE r_reg.user_id = p_user_id
          AND r_reg.status = 'confirmed'
          AND e.id != p_new_event_id
          AND e.event_date = v_new_date
          AND (e.start_time < v_new_end AND v_new_start < e.end_time)
        LIMIT 1
    LOOP
        is_conflict := TRUE;
        conflict_event_id := r.id;
        conflict_event_title := r.title;
        conflict_time_range := to_char(r.start_time, 'HH24:MI') || ' - ' || to_char(r.end_time, 'HH24:MI') || ' WIB';
        RETURN NEXT;
        RETURN;
    END LOOP;

    is_conflict := FALSE;
    conflict_event_id := NULL;
    conflict_event_title := NULL;
    conflict_time_range := NULL;
    RETURN NEXT;
END;
$$ LANGUAGE plpgsql;

-- -----------------------------------------------------------------------------
-- BR-01, BR-02, BR-03, BR-04: Transaksi Registrasi & Penerbitan Tiket Atomik
-- -----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_register_participant(
    p_user_id UUID,
    p_event_id BIGINT,
    p_tier VARCHAR DEFAULT 'Reguler Mahasiswa'
)
RETURNS TABLE (
    registration_id BIGINT,
    ticket_id BIGINT,
    ticket_code VARCHAR,
    event_title VARCHAR,
    registered_at TIMESTAMPTZ
) AS $$
DECLARE
    v_event events%ROWTYPE;
    v_conflict_check RECORD;
    v_new_code VARCHAR;
    v_reg_id BIGINT;
    v_ticket_id BIGINT;
    v_chars TEXT := 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    v_random_str VARCHAR;
    v_counter INT;
BEGIN
    -- 1. Kunci baris event dengan FOR UPDATE untuk mencegah race condition kuota (BR-03)
    SELECT ev.* INTO v_event 
    FROM events ev
    WHERE ev.id = p_event_id 
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Event dengan ID % tidak ditemukan.', p_event_id;
    END IF;

    IF v_event.status != 'on' THEN
        RAISE EXCEPTION 'Pendaftaran ditutup. Event sedang tidak aktif (Status: %).', v_event.status;
    END IF;

    -- 2. Cek apakah user sudah terdaftar di event ini (BR-01 — sesuai urutan PRD Bab 7)
    IF EXISTS (
        SELECT 1 FROM registrations reg
        WHERE reg.user_id = p_user_id 
          AND reg.event_id = p_event_id 
          AND reg.status = 'confirmed'
    ) THEN
        RAISE EXCEPTION 'Anda sudah terdaftar pada event "%".', v_event.title;
    END IF;

    -- 3. Cek bentrok jadwal dengan event lain (BR-02)
    SELECT * INTO v_conflict_check 
    FROM fn_check_schedule_conflict(p_user_id, p_event_id);

    IF v_conflict_check.is_conflict THEN
        RAISE EXCEPTION 'Jadwal bentrok! Anda sudah memiliki tiket event "%" (%) pada tanggal yang sama.', 
            v_conflict_check.conflict_event_title, 
            v_conflict_check.conflict_time_range;
    END IF;

    -- 4. Cek ketersediaan kuota setelah pemeriksaan duplikasi & jadwal (BR-03)
    IF v_event.registered_count >= v_event.quota THEN
        RAISE EXCEPTION 'Maaf, kuota tiket untuk event "%" sudah penuh (%/%).', v_event.title, v_event.registered_count, v_event.quota;
    END IF;

    -- 4. Generate Kode Unik Teks KMP-XXXXXX (BR-04) dengan jaminan keunikan
    LOOP
        v_random_str := '';
        FOR v_counter IN 1..6 LOOP
            v_random_str := v_random_str || substr(v_chars, floor(random() * length(v_chars) + 1)::int, 1);
        END LOOP;
        v_new_code := 'KMP-' || v_random_str;

        EXIT WHEN NOT EXISTS (SELECT 1 FROM tickets t WHERE t.ticket_code = v_new_code);
    END LOOP;

    -- 5. Simpan Data Registrasi
    INSERT INTO registrations (user_id, event_id, category_tier, status)
    VALUES (p_user_id, p_event_id, p_tier, 'confirmed')
    RETURNING id INTO v_reg_id;

    -- 6. Terbitkan Tiket
    INSERT INTO tickets (registration_id, ticket_code, status)
    VALUES (v_reg_id, v_new_code, 'active')
    RETURNING id INTO v_ticket_id;

    -- 7. Update counter peserta terdaftar
    UPDATE events ev
    SET registered_count = ev.registered_count + 1,
        updated_at = NOW()
    WHERE ev.id = p_event_id;

    -- 8. Kembalikan data sukses
    RETURN QUERY 
    SELECT v_reg_id, v_ticket_id, v_new_code, v_event.title, NOW();
END;
$$ LANGUAGE plpgsql;

-- -----------------------------------------------------------------------------
-- BR-05, BR-06, BR-07: Transaksi Validasi & Check-in Gerbang Atomik
-- -----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_validate_and_checkin(
    p_ticket_code VARCHAR,
    p_officer_id UUID,
    p_selected_event_id BIGINT,
    p_gate_name VARCHAR DEFAULT 'Gate Utama'
)
RETURNS TABLE (
    success BOOLEAN,
    message TEXT,
    participant_name VARCHAR,
    participant_nim VARCHAR,
    event_title VARCHAR,
    checked_in_time TIMESTAMPTZ
) AS $$
DECLARE
    v_officer_role VARCHAR;
    v_ticket RECORD;
    v_attendance_id BIGINT;
    v_clean_code VARCHAR := UPPER(TRIM(p_ticket_code));
BEGIN
    -- 1. Periksa Role & Otorisasi Panitia (BR-06)
    SELECT role INTO v_officer_role FROM users WHERE id = p_officer_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Petugas tidak terdaftar dalam sistem.';
    END IF;

    IF v_officer_role != 'admin' THEN
        -- Jika panitia, pastikan ditugaskan di event ini
        IF NOT EXISTS (
            SELECT 1 FROM event_committee 
            WHERE event_id = p_selected_event_id AND user_id = p_officer_id
        ) THEN
            RAISE EXCEPTION 'Akses ditolak. Anda tidak memiliki izin penugasan pada event ini.';
        END IF;
    END IF;

    -- 2. Kunci baris tiket untuk validasi aman terhadap request ganda bersamaan (BR-05)
    SELECT 
        t.id AS ticket_id,
        t.status AS ticket_status,
        t.ticket_code,
        r.event_id,
        e.title AS event_title,
        u.name AS participant_name,
        u.nim_nip AS participant_nim
    INTO v_ticket
    FROM tickets t
    JOIN registrations r ON t.registration_id = r.id
    JOIN events e ON r.event_id = e.id
    JOIN users u ON r.user_id = u.id
    WHERE t.ticket_code = v_clean_code
    FOR UPDATE OF t;

    IF NOT FOUND THEN
        RETURN QUERY SELECT FALSE, 'Kode tiket "' || v_clean_code || '" tidak ditemukan di database.', NULL::VARCHAR, NULL::VARCHAR, NULL::VARCHAR, NULL::TIMESTAMPTZ;
        RETURN;
    END IF;

    -- 3. Cek Scope Event (Apakah tiket untuk acara ini?)
    IF v_ticket.event_id != p_selected_event_id THEN
        RETURN QUERY SELECT FALSE, 'Tiket ' || v_clean_code || ' terdaftar untuk acara "' || v_ticket.event_title || '", bukan acara yang sedang dibuka.', v_ticket.participant_name, v_ticket.participant_nim, v_ticket.event_title, NULL::TIMESTAMPTZ;
        RETURN;
    END IF;

    -- 4. Cek apakah tiket sudah pernah digunakan (BR-05)
    IF v_ticket.ticket_status = 'used' THEN
        RETURN QUERY SELECT FALSE, 'Ditolak! Tiket milik ' || v_ticket.participant_name || ' (' || v_ticket.participant_nim || ') sudah pernah digunakan untuk check-in.', v_ticket.participant_name, v_ticket.participant_nim, v_ticket.event_title, NULL::TIMESTAMPTZ;
        RETURN;
    END IF;

    IF v_ticket.ticket_status = 'cancelled' THEN
        RETURN QUERY SELECT FALSE, 'Ditolak! Tiket ini berstatus dibatalkan oleh peserta.', v_ticket.participant_name, v_ticket.participant_nim, v_ticket.event_title, NULL::TIMESTAMPTZ;
        RETURN;
    END IF;

    -- 5. Ubah Status Tiket menjadi 'used' dan Catat Kehadiran (BR-07)
    UPDATE tickets 
    SET status = 'used', updated_at = NOW() 
    WHERE id = v_ticket.ticket_id;

    INSERT INTO attendances (ticket_id, checked_in_at, checked_in_by, gate_name)
    VALUES (v_ticket.ticket_id, NOW(), p_officer_id, p_gate_name)
    RETURNING id INTO v_attendance_id;

    RETURN QUERY 
    SELECT 
        TRUE, 
        'Valid / Masuk Terverifikasi. Selamat datang, ' || v_ticket.participant_name || '!', 
        v_ticket.participant_name, 
        v_ticket.participant_nim, 
        v_ticket.event_title, 
        NOW();
END;
$$ LANGUAGE plpgsql;

-- =============================================================================
-- 9. DATA AWAL (SEED DATA)
-- Password default seluruh akun simulasi: 'password123' (hash bcrypt)
-- =============================================================================

-- Seed Users: Admin, Panitia, dan Peserta (Password default: 'password123')
INSERT INTO users (id, name, nim_nip, email, password_hash, role, prodi)
VALUES
    ('a0000000-0000-0000-0000-000000000001', 'Direktorat Kemahasiswaan', 'ADM-K57', 'admin@ibikosgoro1957.ac.id', '$2y$10$x29T830aGoL3gskke09Hk.t.SIDa5hSvS/q9x8Gbhbfy4TR1J4ywG', 'admin', 'Rektorat'),
    ('b0000000-0000-0000-0000-000000000002', 'BEM Fasilkom IBI-K57', 'PAN-FASILKOM', 'bem.fasilkom@ibikosgoro1957.ac.id', '$2y$10$x29T830aGoL3gskke09Hk.t.SIDa5hSvS/q9x8Gbhbfy4TR1J4ywG', 'panitia', 'Fakultas Ilmu Komputer'),
    ('b0000000-0000-0000-0000-000000000003', 'HIMSISKO (Sistem Informasi)', 'PAN-HIMSISKO', 'himsisko@ibikosgoro1957.ac.id', '$2y$10$x29T830aGoL3gskke09Hk.t.SIDa5hSvS/q9x8Gbhbfy4TR1J4ywG', 'panitia', 'Sistem Informasi'),
    ('c0000000-0000-0000-0000-000000000004', 'Arya Pratama', '2110512034', 'arya.pratama@ibikosgoro1957.ac.id', '$2y$10$x29T830aGoL3gskke09Hk.t.SIDa5hSvS/q9x8Gbhbfy4TR1J4ywG', 'peserta', 'Sistem Informasi'),
    ('c0000000-0000-0000-0000-000000000005', 'Naufal Raditya', '2110511088', 'naufal.raditya@ibikosgoro1957.ac.id', '$2y$10$x29T830aGoL3gskke09Hk.t.SIDa5hSvS/q9x8Gbhbfy4TR1J4ywG', 'peserta', 'Teknik Informatika');

-- Seed Events
INSERT INTO events (id, title, category, organizer, event_date, start_time, end_time, location, quota, registered_count, skk_points, description, status, created_by)
OVERRIDING SYSTEM VALUE
VALUES
    (101, 'National Tech Summit 2026: AI & Future Ecosystem', 'Teknologi', 'BEM Fasilkom & UKM Robotika', '2026-12-12', '08:00:00', '11:30:00', 'Auditorium Graha Widya Tama, Lt. 3', 500, 2, '+4 Poin SKK', 'Konvergensi edukatif antara kecerdasan buatan terapan, arsitektur komputasi awan skala besar, dan percepatan karier tech talent mahasiswa IBI Kosgoro 1957.', 'on', 'a0000000-0000-0000-0000-000000000001'),
    (102, 'Tech In Camp: AI & Web3 Frontier', 'Teknologi', 'HIMSISKO IBI-K57', '2026-12-12', '11:30:00', '14:30:00', 'Gedung Rektorat Lt. 3', 120, 0, '+3 Poin SKK', 'Workshop intensif membangun aplikasi terdesentralisasi dan integrasi kecerdasan buatan praktis bagi mahasiswa Sistem Informasi.', 'on', 'a0000000-0000-0000-0000-000000000001'),
    (103, 'Campus Soundwave Festival: Harmony & Rhythm', 'Seni Budaya', 'BEM Universitas • Dies Natalis', '2026-12-15', '15:00:00', '21:00:00', 'Lapangan Rektorat Sentral Kampus', 500, 0, '+2 Poin SKK', 'Perayaan Dies Natalis IBI Kosgoro 1957 dengan pertunjukan musik lintas fakultas, bazar kewirausahaan mahasiswa, dan penampilan bintang tamu.', 'on', 'a0000000-0000-0000-0000-000000000001'),
    (104, 'Seminar Nasional AI & Quantum Dev', 'Teknologi', 'HIMA Teknik Informatika', '2026-12-24', '09:00:00', '12:00:00', 'Gedung FTI Lt. 3', 300, 0, '+4 Poin SKK', 'Pengajuan kegiatan seminar nasional komputasi kuantum dan kecerdasan buatan untuk mahasiswa tingkat akhir.', 'pending', 'b0000000-0000-0000-0000-000000000002');

-- Seed Penugasan Panitia (event_committee)
INSERT INTO event_committee (event_id, user_id)
VALUES
    (101, 'b0000000-0000-0000-0000-000000000002'), -- BEM Fasilkom ditugaskan di event 101
    (102, 'b0000000-0000-0000-0000-000000000003'), -- HIMSISKO ditugaskan di event 102
    (103, 'b0000000-0000-0000-0000-000000000002');

-- Seed Sample Registrations & Tickets
-- 1. Arya Pratama terdaftar di event 101 (Tiket Aktif)
INSERT INTO registrations (id, user_id, event_id, category_tier, status)
OVERRIDING SYSTEM VALUE
VALUES (5001, 'c0000000-0000-0000-0000-000000000004', 101, 'Reguler Mahasiswa', 'confirmed');

INSERT INTO tickets (id, registration_id, ticket_code, status)
OVERRIDING SYSTEM VALUE
VALUES (7001, 5001, 'KMP-894205', 'active');

-- 2. Naufal Raditya terdaftar di event 101 (Tiket Sudah Digunakan / Check-in)
INSERT INTO registrations (id, user_id, event_id, category_tier, status)
OVERRIDING SYSTEM VALUE
VALUES (5002, 'c0000000-0000-0000-0000-000000000005', 101, 'Reguler Mahasiswa', 'confirmed');

INSERT INTO tickets (id, registration_id, ticket_code, status)
OVERRIDING SYSTEM VALUE
VALUES (7002, 5002, 'KMP-948210', 'used');

INSERT INTO attendances (ticket_id, checked_in_at, checked_in_by, gate_name)
VALUES (7002, NOW() - INTERVAL '2 hours', 'b0000000-0000-0000-0000-000000000002', 'Gate Timur BEM');

