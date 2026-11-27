// CampusPass IBI Kosgoro 1957 — Business Logic (Kode Unik Rencana Awal: KMP-XXXXXX)

function showToast(message, type = "info") {
    const existing = document.getElementById("cp-toast");
    if (existing) existing.remove();

    const palette = {
        success: "bg-emerald-600 text-white border-emerald-700 shadow-emerald-900/10",
        error: "bg-rose-600 text-white border-rose-700 shadow-rose-900/10",
        info: "bg-slate-900 text-white border-slate-800 shadow-slate-900/10"
    };

    const toast = document.createElement("div");
    toast.id = "cp-toast";
    toast.className = `fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl border shadow-lg text-xs sm:text-sm font-semibold max-w-md animate-fade-up ${palette[type] || palette.info}`;
    toast.innerText = message;
    document.body.appendChild(toast);

    setTimeout(() => {
        if (toast) toast.remove();
    }, 4000);
}

// Salin Kode Unik Tiket
function copyUniqueTicketCode(code, btnEl) {
    navigator.clipboard.writeText(code).then(() => {
        showToast(`Kode unik tiket ${code} berhasil disalin!`, "success");
        if (btnEl) {
            const old = btnEl.innerHTML;
            btnEl.innerHTML = "✓ Kode Tersalin ke Clipboard";
            setTimeout(() => (btnEl.innerHTML = old), 1800);
        }
    });
}

// Generate Kode Unik Alfanumerik (Sesuai Rencana Awal: KMP-XXXXXX, Tanpa QR Code)
function generateInitialPlanTicketCode() {
    const chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
    let code = "";
    for (let i = 0; i < 6; i++) {
        code += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return `KMP-${code}`;
}

// BR-01, BR-02, BR-03, BR-04: Klaim Tiket Peserta
function claimParticipantTicket(eventId, categoryTier = "Reguler Mahasiswa", userName = "Arya Pratama", userNim = "2110512034") {
    const events = getEvents();
    const tickets = getTickets();
    const ev = events.find(e => e.id === Number(eventId));

    if (!ev) return null;

    // BR-03: Cek Kuota
    if (ev.registered >= ev.quota) {
        showToast("Maaf, kuota peserta untuk acara ini sudah penuh!", "error");
        return null;
    }

    const myTickets = tickets.filter(t => t.participantName === userName);

    // BR-01: Cek Duplikasi Event
    if (myTickets.some(t => t.eventId === ev.id)) {
        showToast("Anda sudah terdaftar pada event ini!", "error");
        return null;
    }

    // BR-02: Cek Bentrok Jadwal (existing_start < new_end && new_start < existing_end)
    const conflict = myTickets.find(t => {
        if (t.date !== ev.date) return false;
        return t.startTime < ev.endTime && ev.startTime < t.endTime;
    });

    if (conflict) {
        showToast(
            `Jadwal Bentrok! Anda sudah memiliki tiket "${conflict.eventTitle}" (${conflict.startTime}–${conflict.endTime} WIB) pada tanggal yang sama.`,
            "error"
        );
        return null;
    }

    // BR-04: Terbitkan Kode Unik Rencana Awal (KMP-XXXXXX)
    const uniqueCode = generateInitialPlanTicketCode();

    const newTicket = {
        id: Date.now(),
        eventId: ev.id,
        eventTitle: ev.title,
        organizer: ev.organizer,
        participantName: userName,
        participantNim: userNim,
        prodi: "SI-22",
        categoryTier: categoryTier,
        date: ev.date,
        dateLabel: ev.dateLabel || ev.date,
        startTime: ev.startTime,
        endTime: ev.endTime,
        location: ev.location,
        ticketCode: uniqueCode,
        status: "active",
        checkedInAt: null,
        checkedInBy: null
    };

    tickets.unshift(newTicket);
    ev.registered += 1;

    saveTickets(tickets);
    saveEvents(events);
    addSystemLog("Tiket Baru Diterbitkan", `${userName} (${userNim}) mengklaim tiket ${uniqueCode} untuk ${ev.title}.`);
    showToast(`Tiket berhasil diklaim! Kode Unik Anda: ${uniqueCode}`, "success");
    return newTicket;
}

// Pembatalan Tiket oleh Peserta
function cancelParticipantTicket(ticketId) {
    const tickets = getTickets();
    const events = getEvents();
    const idx = tickets.findIndex(t => t.id === Number(ticketId));
    if (idx === -1) return;

    const ticket = tickets[idx];
    if (ticket.status === "used") {
        showToast("Tiket yang sudah digunakan check-in tidak bisa dibatalkan.", "error");
        return;
    }

    const ev = events.find(e => e.id === ticket.eventId);
    if (ev && ev.registered > 0) ev.registered -= 1;

    tickets.splice(idx, 1);
    saveTickets(tickets);
    saveEvents(events);
    addSystemLog("Pembatalan Tiket", `${ticket.participantName} membatalkan tiket ${ticket.ticketCode}.`);
    showToast("Tiket berhasil dibatalkan dan kuota dikembalikan.", "info");
}

// Panitia Membuat Event Baru
function createCommitteeEvent(data) {
    const events = getEvents();
    const newEv = {
        id: Date.now(),
        title: data.title,
        category: data.category,
        organizer: data.organizer || "BEM IBI Kosgoro 1957",
        date: data.date,
        dateLabel: data.date,
        startTime: data.startTime,
        endTime: data.endTime,
        location: data.location,
        skkPoints: data.skkPoints || "+3 Poin SKK",
        quota: Number(data.quota),
        registered: 0,
        status: "approved",
        banner: "https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&q=80&w=900",
        description: data.description,
        speakers: [
            { name: data.speaker || "Koordinator Acara IBI-K57", role: data.organizer }
        ]
    };

    events.unshift(newEv);
    saveEvents(events);
    addSystemLog("Event Baru Dipublikasikan", `${newEv.organizer} menerbitkan event "${newEv.title}" (Kuota: ${newEv.quota}).`);
    showToast(`Event "${newEv.title}" berhasil dibuat & aktif!`, "success");
    return newEv;
}

// BR-05, BR-06, BR-07: Panitia Validasi Kode Unik Peserta
function verifyUniqueTicketAtGate(rawCode, selectedEventId, gateOfficer = "Panitia Gate Utama") {
    const code = rawCode.trim().toUpperCase();
    if (!code) {
        return { ok: false, title: "Kode Kosong", message: "Masukkan kode unik tiket terlebih dahulu (contoh: KMP-894205)." };
    }

    const tickets = getTickets();
    const ticket = tickets.find(t => t.ticketCode === code);

    if (!ticket) {
        return { ok: false, title: "Kode Tidak Terdaftar", message: `Kode tiket "${code}" tidak ditemukan dalam database kampus.` };
    }

    // BR-06: Event Scope Check
    if (selectedEventId && ticket.eventId !== Number(selectedEventId)) {
        return {
            ok: false,
            title: "Salah Event Penugasan",
            message: `Tiket ${code} terdaftar untuk acara "${ticket.eventTitle}", bukan acara yang sedang dipilih.`
        };
    }

    // BR-05: One-time Check-in
    if (ticket.status === "used") {
        return {
            ok: false,
            title: "Tiket Sudah Digunakan",
            message: `Ditolak! Tiket milik ${ticket.participantName} sudah check-in pada ${ticket.checkedInAt} (${ticket.checkedInBy}).`
        };
    }

    // BR-07: Atomic Status Update
    const timeStr = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + " WIB";
    ticket.status = "used";
    ticket.checkedInAt = timeStr;
    ticket.checkedInBy = gateOfficer;

    saveTickets(tickets);
    addSystemLog("Validasi Gerbang Berhasil", `${ticket.participantName} (${ticket.ticketCode}) check-in di ${ticket.eventTitle}.`);

    return {
        ok: true,
        title: "Valid / Masuk Terverifikasi",
        message: `${ticket.participantName} (${ticket.participantNim} • ${ticket.prodi}) berhasil check-in pukul ${timeStr}.`
    };
}
