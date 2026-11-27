// CampusPass IBI Kosgoro 1957 — LocalStorage State Manager
const STORAGE_KEYS = {
    EVENTS: 'ibik57_campuspass_events_v1',
    TICKETS: 'ibik57_campuspass_tickets_v1',
    LOGS: 'ibik57_campuspass_logs_v1',
    USER: 'ibik57_campuspass_user_v1'
};

const DEFAULT_EVENTS = [
    {
        id: 101,
        title: "National Tech Summit 2025: AI & Future Ecosystem",
        category: "Teknologi",
        organizer: "BEM Fasilkom & UKM Robotika",
        date: "2026-12-12",
        dateLabel: "12 Des 2026",
        startTime: "08:00",
        endTime: "11:30",
        location: "Auditorium Graha Widya Tama, Lt. 3",
        skkPoints: "+4 Poin SKK",
        quota: 500,
        registered: 412,
        status: "approved",
        banner: "https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&q=80&w=900",
        description: "National Tech Summit menghadirkan konvergensi edukatif antara tren kecerdasan buatan terapan, arsitektur komputasi awan skala besar, dan percepatan karier tech talent mahasiswa IBI Kosgoro 1957.",
        speakers: [
            { name: "Rayhan Dewanta", role: "Head of AI Engineering • Nusantara Cloud Tech" },
            { name: "Alina Pradipta", role: "VP of Product Innovation • Fintech Unicorn ID" }
        ]
    },
    {
        id: 102,
        title: "Tech In Camp: AI & Web3 Frontier",
        category: "Teknologi",
        organizer: "HIMATIF IBI-K57",
        date: "2026-12-12",
        dateLabel: "12 Des 2026",
        startTime: "11:30",
        endTime: "14:30",
        location: "Gedung Rektorat Lt. 3",
        skkPoints: "+3 Poin SKK",
        quota: 120,
        registered: 96,
        status: "approved",
        banner: "https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&q=80&w=900",
        description: "Workshop intensif membangun aplikasi terdesentralisasi dan integrasi kecerdasan buatan praktis bagi mahasiswa Ilmu Komputer dan Sistem Informasi.",
        speakers: [
            { name: "Razan Muhammad Ihsan", role: "Lead Systems Architect • Alumni IBI-K57" }
        ]
    },
    {
        id: 103,
        title: "Campus Soundwave Festival: Harmony & Rhythm",
        category: "Seni Budaya",
        organizer: "BEM Universitas • Dies Natalis Ke-48",
        date: "2026-12-15",
        dateLabel: "15 Des 2026",
        startTime: "15:00",
        endTime: "21:00",
        location: "Lapangan Rektorat Sentral Kampus",
        skkPoints: "+2 Poin SKK",
        quota: 500,
        registered: 436,
        status: "approved",
        banner: "https://images.unsplash.com/photo-1459749411175-04bf5292ceea?auto=format&fit=crop&q=80&w=900",
        description: "Perayaan Dies Natalis IBI Kosgoro 1957 dengan pertunjukan musik lintas fakultas, bazar kewirausahaan mahasiswa, dan penampilan bintang tamu.",
        speakers: [
            { name: "UKM Seni Musik Kampus", role: "Main Stage Performance" }
        ]
    },
    {
        id: 104,
        title: "Career & Internship Expo 2026: 40+ Top Tech Companies",
        category: "Karir",
        organizer: "Pusat Karir & Alumni IBI-K57",
        date: "2026-12-20",
        dateLabel: "20 Des 2026",
        startTime: "09:00",
        endTime: "16:00",
        location: "Gedung Pusat Kegiatan Mahasiswa (PKM) Lt. 1-2",
        skkPoints: "+6 Poin SKK",
        quota: 300,
        registered: 245,
        status: "approved",
        banner: "https://images.unsplash.com/photo-1515187029135-18ee286d815b?auto=format&fit=crop&q=80&w=900",
        description: "Walk-in interview langsung bersama 40+ perusahaan mitra teknologi, perbankan digital, dan BUMN, lengkap dengan sesi CV Review.",
        speakers: [
            { name: "Direktorat Kemahasiswaan", role: "Career Readiness Panel" }
        ]
    },
    {
        id: 105,
        title: "Seminar Nasional AI & Quantum Dev",
        category: "Teknologi",
        organizer: "HIMA Teknik Informatika",
        date: "2026-12-24",
        dateLabel: "24 Des 2026",
        startTime: "09:00",
        endTime: "12:00",
        location: "Gedung FTI Lt. 3",
        skkPoints: "+4 Poin SKK",
        quota: 300,
        registered: 0,
        status: "pending",
        banner: "https://images.unsplash.com/photo-1550751827-4bd374c3f58b?auto=format&fit=crop&q=80&w=900",
        description: "Pengajuan kegiatan seminar nasional komputasi kuantum dan kecerdasan buatan untuk mahasiswa tingkat akhir.",
        speakers: [
            { name: "Dr. Hendra Wijaya", role: "Peneliti Komputasi Kuantum" }
        ]
    }
];

const DEFAULT_TICKETS = [
    {
        id: 5001,
        eventId: 101,
        eventTitle: "National Tech Summit 2025: AI & Future Ecosystem",
        organizer: "BEM Fasilkom & UKM Robotika",
        participantName: "Arya Pratama",
        participantNim: "2110512034",
        prodi: "SI-22",
        categoryTier: "Reguler Mahasiswa",
        date: "2026-12-12",
        dateLabel: "12 Des 2026",
        startTime: "08:00",
        endTime: "11:30",
        location: "Auditorium Graha Widya Tama, Lt. 3",
        ticketCode: "KMP-894205",
        status: "active",
        checkedInAt: null,
        checkedInBy: null
    },
    {
        id: 5002,
        eventId: 101,
        eventTitle: "National Tech Summit 2025: AI & Future Ecosystem",
        organizer: "BEM Fasilkom & UKM Robotika",
        participantName: "Naufal Raditya",
        participantNim: "2110511088",
        prodi: "IF-21",
        categoryTier: "Reguler",
        date: "2026-12-12",
        dateLabel: "12 Des 2026",
        startTime: "08:00",
        endTime: "11:30",
        location: "Auditorium Graha Widya Tama, Lt. 3",
        ticketCode: "KMP-948210",
        status: "used",
        checkedInAt: "10:14:22 WIB",
        checkedInBy: "Panitia Gate Timur"
    },
    {
        id: 5003,
        eventId: 101,
        eventTitle: "National Tech Summit 2025: AI & Future Ecosystem",
        organizer: "BEM Fasilkom & UKM Robotika",
        participantName: "Alya Salsabila",
        participantNim: "2210512019",
        prodi: "SI-22",
        categoryTier: "Workshop",
        date: "2026-12-12",
        dateLabel: "12 Des 2026",
        startTime: "08:00",
        endTime: "11:30",
        location: "Auditorium Graha Widya Tama, Lt. 3",
        ticketCode: "KMP-712493",
        status: "used",
        checkedInAt: "10:12:05 WIB",
        checkedInBy: "Panitia Gate Barat"
    },
    {
        id: 5004,
        eventId: 101,
        eventTitle: "National Tech Summit 2025: AI & Future Ecosystem",
        organizer: "BEM Fasilkom & UKM Robotika",
        participantName: "Grace Valencia",
        participantNim: "2110512007",
        prodi: "VIP",
        categoryTier: "Panelis MI",
        date: "2026-12-12",
        dateLabel: "12 Des 2026",
        startTime: "08:00",
        endTime: "11:30",
        location: "Auditorium Graha Widya Tama, Lt. 3",
        ticketCode: "KMP-992011",
        status: "used",
        checkedInAt: "10:05:18 WIB",
        checkedInBy: "Panitia Gate Utama"
    }
];

const DEFAULT_LOGS = [
    {
        title: "Gerbang Validasi Tiket #3 Aktif",
        detail: "Petugas Gate BEM memverifikasi tiket masuk KMP-948210 pada National Tech Summit.",
        time: "Baru saja"
    },
    {
        title: "Event Baru Diajukan Panitia",
        detail: "HIMA Teknik Informatika mengajukan Seminar Nasional AI & Quantum Dev.",
        time: "18 mnt lalu"
    },
    {
        title: "Sinkronisasi Kuota Kampus",
        detail: "Database registrasi terhubung dengan sistem SKK Kemahasiswaan IBI Kosgoro 1957.",
        time: "1 jam lalu"
    }
];

function initCampusDB() {
    if (!localStorage.getItem(STORAGE_KEYS.EVENTS)) {
        localStorage.setItem(STORAGE_KEYS.EVENTS, JSON.stringify(DEFAULT_EVENTS));
    }
    if (!localStorage.getItem(STORAGE_KEYS.TICKETS)) {
        localStorage.setItem(STORAGE_KEYS.TICKETS, JSON.stringify(DEFAULT_TICKETS));
    }
    if (!localStorage.getItem(STORAGE_KEYS.LOGS)) {
        localStorage.setItem(STORAGE_KEYS.LOGS, JSON.stringify(DEFAULT_LOGS));
    }
}

function getEvents() {
    initCampusDB();
    return JSON.parse(localStorage.getItem(STORAGE_KEYS.EVENTS));
}

function saveEvents(list) {
    localStorage.setItem(STORAGE_KEYS.EVENTS, JSON.stringify(list));
}

function getTickets() {
    initCampusDB();
    return JSON.parse(localStorage.getItem(STORAGE_KEYS.TICKETS));
}

function saveTickets(list) {
    localStorage.setItem(STORAGE_KEYS.TICKETS, JSON.stringify(list));
}

function getLogs() {
    initCampusDB();
    return JSON.parse(localStorage.getItem(STORAGE_KEYS.LOGS));
}

function addSystemLog(title, detail) {
    const logs = getLogs();
    const now = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + " WIB";
    logs.unshift({ title, detail, time: now });
    localStorage.setItem(STORAGE_KEYS.LOGS, JSON.stringify(logs.slice(0, 15)));
}

function resetCampusDemo() {
    localStorage.setItem(STORAGE_KEYS.EVENTS, JSON.stringify(DEFAULT_EVENTS));
    localStorage.setItem(STORAGE_KEYS.TICKETS, JSON.stringify(DEFAULT_TICKETS));
    localStorage.setItem(STORAGE_KEYS.LOGS, JSON.stringify(DEFAULT_LOGS));
    showToast("Data simulasi CampusPass IBI-K57 berhasil di-reset!", "success");
    setTimeout(() => location.reload(), 650);
}
