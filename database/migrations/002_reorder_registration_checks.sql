-- Migrasi 002: Penyelarasan Urutan Validasi Registrasi dengan PRD Bab 7
-- Urutan: Status Event (ON) -> Duplikasi Peserta (BR-01) -> Bentrok Jadwal (BR-02) -> Kuota (BR-03)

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

    -- BR-01: Cek duplikasi peserta sebelum cek kuota
    IF EXISTS (
        SELECT 1 FROM registrations reg
        WHERE reg.user_id = p_user_id
          AND reg.event_id = p_event_id
          AND reg.status = 'confirmed'
    ) THEN
        RAISE EXCEPTION 'Anda sudah terdaftar pada event "%".', v_event.title;
    END IF;

    -- BR-02: Cek bentrok jadwal
    SELECT * INTO v_conflict_check
    FROM fn_check_schedule_conflict(p_user_id, p_event_id);

    IF v_conflict_check.is_conflict THEN
        RAISE EXCEPTION 'Jadwal bentrok! Anda sudah memiliki tiket event "%" (%) pada tanggal yang sama.',
            v_conflict_check.conflict_event_title,
            v_conflict_check.conflict_time_range;
    END IF;

    -- BR-03: Cek sisa kuota
    IF v_event.registered_count >= v_event.quota THEN
        RAISE EXCEPTION 'Maaf, kuota tiket untuk event "%" sudah penuh (%/%).', v_event.title, v_event.registered_count, v_event.quota;
    END IF;

    -- BR-04: Generate kode unik teks KMP-XXXXXX
    LOOP
        v_random_str := '';
        FOR v_counter IN 1..6 LOOP
            v_random_str := v_random_str || substr(v_chars, floor(random() * length(v_chars) + 1)::int, 1);
        END LOOP;
        v_new_code := 'KMP-' || v_random_str;

        EXIT WHEN NOT EXISTS (SELECT 1 FROM tickets t WHERE t.ticket_code = v_new_code);
    END LOOP;

    INSERT INTO registrations (user_id, event_id, category_tier, status)
    VALUES (p_user_id, p_event_id, p_tier, 'confirmed')
    RETURNING id INTO v_reg_id;

    INSERT INTO tickets (registration_id, ticket_code, status)
    VALUES (v_reg_id, v_new_code, 'active')
    RETURNING id INTO v_ticket_id;

    UPDATE events ev
    SET registered_count = ev.registered_count + 1,
        updated_at = NOW()
    WHERE ev.id = p_event_id;

    RETURN QUERY
    SELECT v_reg_id, v_ticket_id, v_new_code, v_event.title, NOW();
END;
$$ LANGUAGE plpgsql;

