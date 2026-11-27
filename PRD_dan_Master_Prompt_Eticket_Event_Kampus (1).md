# PRD & MASTER PROMPT GEMINI

## Sistem Manajemen Registrasi dan E-Ticket Event Kampus Berbasis Kode Unik

**Versi:** 1.1\
**Jenis produk:** Website\
**Konteks:** Proyek akademik kelompok -- Program Studi Sistem Informasi\
**Metodologi pengembangan:** Agile\
**Status dokumen:** Draft kerja berdasarkan makalah kelompok dan
keputusan tambahan pemilik proyek

------------------------------------------------------------------------

# BAGIAN I --- PRODUCT REQUIREMENTS DOCUMENT (PRD)

## 1. Ringkasan Produk

### 1.1 Deskripsi

Sistem Manajemen Registrasi dan E-Ticket Event Kampus Berbasis Kode Unik
adalah aplikasi website untuk membantu pengelolaan event kampus. Sistem
mencakup publikasi informasi event, registrasi peserta, penerbitan
e-ticket, validasi kode tiket, check-in, dan pencatatan kehadiran.

Setiap peserta yang berhasil mendaftar memperoleh e-ticket dengan kode
unik berbentuk teks. Panitia memasukkan kode tersebut ke sistem untuk
memvalidasi tiket saat acara berlangsung. Sistem tidak menggunakan QR
Code.

### 1.2 Latar Belakang Masalah

Proses registrasi dan pencatatan kehadiran event yang dilakukan secara
manual berpotensi menimbulkan: - Proses pendaftaran dan pencarian data
yang memakan waktu. - Kesalahan pencatatan data peserta. - Kesulitan
mengelola daftar peserta. - Antrean saat pemeriksaan kehadiran. -
Rekapitulasi kehadiran yang kurang efisien. - Risiko satu bukti
registrasi digunakan berulang kali.

### 1.3 Visi Produk

Menyediakan sistem registrasi dan pengelolaan e-ticket event kampus yang
mudah digunakan, terstruktur, dan membantu peserta maupun panitia
menjalankan proses event secara lebih efisien.

### 1.4 Tujuan Produk

1.  Mempermudah peserta menemukan informasi dan mendaftar event.
2.  Menghasilkan e-ticket secara otomatis setelah registrasi berhasil.
3.  Memberikan kode unik kepada setiap tiket.
4.  Membatasi penggunaan tiket hanya satu kali.
5.  Mempermudah panitia melakukan validasi dan check-in.
6.  Menyimpan data registrasi dan kehadiran secara terstruktur.
7.  Membantu Admin mengelola pengguna, event, dan laporan.

## 2. Target Pengguna dan Role

Sistem memiliki tiga role utama.

### 2.1 Peserta

Peserta adalah pengguna yang ingin mengikuti event kampus.

Hak akses: - Membuat akun peserta. - Login dan logout. - Melihat daftar
event yang tersedia. - Melihat detail event. - Mendaftar event. -
Melihat status registrasi. - Melihat e-ticket dan kode unik. - Melihat
riwayat event yang didaftarkan atau diikuti. - Mengelola informasi
profil dasar.

### 2.2 Panitia

Panitia bertanggung jawab terhadap operasional event yang ditugaskan
kepadanya.

Hak akses: - Login dan logout. - Melihat dashboard operasional. -
Melihat event yang ditugaskan kepadanya. - Melihat daftar peserta pada
event yang ditugaskan. - Mencari peserta atau kode tiket. - Memasukkan
kode unik untuk validasi tiket. - Melakukan check-in peserta jika tiket
valid. - Melihat data kehadiran event yang ditugaskan. - Melihat
rekapitulasi event yang ditugaskan.

**Batasan penting:** Panitia hanya boleh mengakses dan mengelola event
yang secara khusus ditugaskan kepadanya. Panitia tidak boleh melihat
atau mengubah data event lain yang tidak menjadi tanggung jawabnya,
kecuali ada izin yang secara eksplisit diberikan oleh Admin.

### 2.3 Admin

Admin bertanggung jawab terhadap pengelolaan sistem secara keseluruhan.

Hak akses: - Login dan logout. - Mengelola akun pengguna. - Menetapkan
role pengguna. - Membuat dan mengelola seluruh event. - Menentukan kuota
peserta event. - Menugaskan Panitia ke event tertentu. - Melihat data
registrasi seluruh event. - Memantau data kehadiran. - Melihat
rekapitulasi keseluruhan sistem.

## 3. Ruang Lingkup Produk

### 3.1 In Scope

Fitur yang termasuk dalam proyek: 1. Registrasi akun dan login. 2.
Autentikasi dan otorisasi berdasarkan role. 3. Pengelolaan pengguna. 4.
Pengelolaan event. 5. Penetapan kuota peserta. 6. Penugasan Panitia ke
event. 7. Daftar dan detail event. 8. Registrasi peserta. 9. Validasi
aturan jadwal pendaftaran. 10. Pembuatan e-ticket otomatis. 11.
Pembuatan kode tiket unik berbentuk teks. 12. Validasi tiket oleh
Panitia. 13. Check-in peserta. 14. Pencatatan waktu dan petugas
check-in. 15. Rekapitulasi kehadiran.

### 3.2 Out of Scope

Fitur yang tidak termasuk: - QR Code atau barcode. - Payment gateway. -
Pembayaran tiket online. - Penjualan tiket berbayar. - Integrasi sistem
akademik kampus. - Integrasi dengan aplikasi pihak ketiga yang belum
disetujui.

## 4. Aturan Bisnis Utama

Bagian ini merupakan ketentuan yang wajib diterapkan dalam frontend,
backend, dan database.

### BR-01 --- Satu Registrasi per Peserta untuk Event yang Sama

Seorang peserta hanya boleh melakukan satu registrasi aktif/berhasil
untuk event yang sama. Sistem harus mencegah pendaftaran ganda pada
event yang sama.

### BR-02 --- Peserta Boleh Mengikuti Event Berbeda pada Hari yang Sama dengan Syarat Tidak Bentrok

Peserta boleh mendaftar lebih dari satu event pada tanggal yang sama
apabila jadwal event tidak saling bertabrakan.

Aturannya: - Waktu selesai event sebelumnya harus lebih awal dari atau
sama dengan waktu mulai event berikutnya. - Jika jadwal dua event saling
tumpang tindih, sistem harus menolak registrasi event yang menyebabkan
bentrok. - Pemeriksaan dilakukan berdasarkan tanggal, waktu mulai, dan
waktu selesai event. - Pemeriksaan bentrok berlaku untuk event yang
telah berhasil didaftarkan oleh peserta. - Backend wajib melakukan
pemeriksaan ini; validasi frontend hanya membantu pengalaman pengguna
dan tidak boleh menjadi satu-satunya pengaman.

**Contoh:** - Event A: 09.00--11.00. - Event B: 11.00--13.00. - Peserta
boleh mendaftar keduanya karena Event A selesai tepat saat Event B
dimulai. - Event C: 10.30--12.00. - Peserta tidak boleh mendaftar Event
C jika sudah terdaftar pada Event A karena jadwalnya bertabrakan.

### BR-03 --- Kuota Event Wajib Dibatasi

Setiap event harus memiliki kapasitas maksimum peserta yang ditetapkan
Admin.

Aturan: - Jumlah registrasi berhasil tidak boleh melebihi kuota. - Jika
kuota telah terpenuhi, sistem menutup registrasi event tersebut. -
Sistem harus mencegah dua permintaan terakhir secara bersamaan membuat
jumlah peserta melampaui kuota. - Kuota dan jumlah peserta terdaftar
ditampilkan dengan jelas kepada pengguna sesuai kebutuhan desain.

### BR-04 --- Kode Tiket Unik

Setiap registrasi yang berhasil menghasilkan satu e-ticket dengan kode
unik berbentuk teks.

Kode harus: - Unik di seluruh sistem. - Tidak boleh duplikat. - Disimpan
di database. - Terhubung dengan peserta, event, dan registrasi. - Tidak
menggunakan QR Code atau barcode.

### BR-05 --- Tiket Hanya Dapat Digunakan Satu Kali

Tiket yang sudah berhasil digunakan untuk check-in tidak dapat digunakan
kembali. Pemeriksaan dan perubahan status wajib dilakukan di backend
secara aman.

### BR-06 --- Pembatasan Akses Panitia

Panitia hanya dapat melihat dan menjalankan tindakan terhadap event yang
ditugaskan kepadanya. Pemeriksaan izin wajib dilakukan di backend pada
setiap endpoint terkait event, peserta, tiket, dan kehadiran.

### BR-07 --- Check-in

Check-in hanya dapat dilakukan oleh Panitia yang ditugaskan pada event
terkait atau Admin sesuai kewenangannya. Ketika check-in berhasil,
sistem menyimpan status tiket, waktu check-in, dan identitas petugas.

## 5. Functional Requirements

### FR-01 --- Authentication dan Authorization

Sistem harus menyediakan: - Registrasi akun peserta. - Login dan
logout. - Penyimpanan password dalam bentuk hash. - Pengelolaan sesi
atau token autentikasi yang aman. - Middleware atau mekanisme pembatasan
akses berdasarkan role. - Penolakan akses apabila pengguna tidak
memiliki izin.

Akun Admin dan Panitia dibuat atau ditetapkan oleh Admin. Pengguna tidak
boleh memilih role Admin atau Panitia secara bebas melalui registrasi
publik.

### FR-02 --- Event Management

Admin dapat: - Membuat event. - Melihat seluruh event. - Mengubah
informasi event. - Mengatur tanggal dan waktu mulai serta selesai. -
Mengatur lokasi. - Mengatur kuota peserta. - Mengatur periode registrasi
jika fitur tersebut disetujui dalam desain final. - Mengubah status
publikasi event. - Mengelola penugasan Panitia. - Menghapus atau
mengarsipkan event sesuai aturan data yang ditetapkan.

Informasi minimal event: - Nama event. - Deskripsi. - Poster atau gambar
event (opsional jika belum tersedia). - Tanggal. - Waktu mulai. - Waktu
selesai. - Lokasi. - Kuota maksimum. - Status event atau publikasi.

### FR-03 --- Event Discovery

Peserta dapat: - Melihat daftar event yang dipublikasikan. - Melihat
detail event. - Melihat tanggal, waktu, lokasi, dan sisa kuota. -
Mengetahui apabila event penuh atau tidak tersedia untuk didaftarkan.

### FR-04 --- Event Registration

Alur: 1. Peserta login. 2. Peserta memilih event. 3. Sistem menampilkan
detail event. 4. Peserta menekan tombol daftar. 5. Backend memeriksa
apakah peserta sudah terdaftar pada event tersebut. 6. Backend memeriksa
bentrok jadwal dengan event lain yang sudah didaftarkan peserta. 7.
Backend memeriksa kuota event. 8. Jika seluruh pemeriksaan lolos, sistem
menyimpan registrasi. 9. Sistem membuat kode tiket unik. 10. Sistem
menampilkan e-ticket kepada peserta.

Jika salah satu pemeriksaan gagal, registrasi ditolak dengan pesan yang
menjelaskan alasannya.

### FR-05 --- E-Ticket

E-ticket minimal menampilkan: - Nama peserta. - Nama event. - Tanggal
event. - Waktu mulai dan selesai. - Lokasi event. - Kode tiket unik. -
Status tiket.

Tiket dapat dilihat oleh peserta yang memiliki tiket tersebut. Pengguna
lain tidak boleh mengakses tiket peserta tanpa izin.

### FR-06 --- Ticket Validation

Panitia membuka event yang ditugaskan kepadanya, kemudian memasukkan
kode unik ke kolom validasi.

Backend memeriksa: 1. Apakah kode tiket ditemukan? 2. Apakah tiket
terkait dengan event yang sedang ditangani? 3. Apakah tiket sudah
digunakan? 4. Apakah tiket memenuhi syarat untuk check-in?

Kemungkinan hasil: - Valid dan belum digunakan. - Kode tidak
ditemukan. - Tiket sudah digunakan. - Tiket bukan untuk event yang
sedang ditangani. - Panitia tidak memiliki akses ke event tersebut.

### FR-07 --- Check-in

Jika tiket valid: 1. Panitia menekan tombol Check-in. 2. Backend
memastikan tiket belum digunakan. 3. Backend mengubah status tiket
menjadi telah digunakan. 4. Backend mencatat waktu check-in. 5. Backend
mencatat identitas Panitia. 6. Sistem memperbarui rekapitulasi
kehadiran.

Proses harus atomik atau menggunakan transaksi database agar dua
permintaan bersamaan tidak dapat menggunakan tiket yang sama.

### FR-08 --- Attendance Management

Panitia dapat melihat kehadiran event yang ditugaskan kepadanya. Admin
dapat melihat kehadiran seluruh event.

Informasi yang ditampilkan: - Nama peserta. - Kode tiket. - Status
kehadiran. - Waktu check-in jika sudah hadir. - Petugas yang melakukan
check-in jika tersedia.

### FR-09 --- Dashboard

**Dashboard Peserta** - Ringkasan event yang didaftarkan. - Tiket yang
dimiliki. - Event mendatang. - Riwayat event.

**Dashboard Panitia** - Event yang ditugaskan. - Jumlah peserta
terdaftar per event. - Jumlah peserta sudah check-in. - Jumlah peserta
belum check-in. - Aktivitas check-in.

**Dashboard Admin** - Total pengguna. - Total event. - Total
registrasi. - Total peserta hadir. - Ringkasan kapasitas dan penggunaan
kuota. - Ringkasan event.

## 6. Sitemap

### Public

-   Landing Page.
-   Daftar Event.
-   Detail Event.
-   Login.
-   Registrasi Peserta.

### Peserta

-   Dashboard Peserta.
-   Daftar Event.
-   Detail Event.
-   Registrasi Event.
-   Tiket Saya.
-   Detail E-Ticket.
-   Riwayat Event.
-   Profil.

### Panitia

-   Dashboard Panitia.
-   Event yang Ditugaskan.
-   Detail Event.
-   Daftar Peserta.
-   Validasi Tiket.
-   Check-in.
-   Rekap Kehadiran.

### Admin

-   Dashboard Admin.
-   Manajemen Pengguna.
-   Manajemen Event.
-   Penugasan Panitia.
-   Manajemen Registrasi.
-   Monitoring Kehadiran.
-   Laporan dan Rekapitulasi.

## 7. User Flow

### 7.1 Registrasi Peserta

Landing Page → Daftar Event → Detail Event → Login (jika belum login) →
Daftar Event → Pemeriksaan duplikasi, jadwal, dan kuota → Registrasi
Berhasil → Kode Unik Dibuat → E-Ticket.

### 7.2 Registrasi dengan Jadwal Bentrok

Peserta memilih event → Backend memeriksa jadwal → Ditemukan bentrok
dengan event yang sudah didaftarkan → Registrasi ditolak → Sistem
menampilkan event yang bentrok dan waktu bentroknya.

### 7.3 Validasi dan Check-in

Login Panitia → Dashboard → Pilih Event yang Ditugaskan → Masukkan Kode
Unik → Backend Validasi → Tiket Valid → Check-in → Status tiket berubah
→ Kehadiran tersimpan.

Jika tiket tidak valid atau sudah digunakan, sistem menampilkan alasan
penolakan dan tidak mengubah data kehadiran.

### 7.4 Admin

Login Admin → Dashboard → Kelola Pengguna/Event → Atur Kuota → Tugaskan
Panitia → Pantau Registrasi dan Kehadiran → Lihat Rekapitulasi.

## 8. Kebutuhan Database Awal

Tabel konseptual yang direkomendasikan:

  Tabel             Fungsi
  ----------------- ----------------------------------------------------
  users             Data akun, identitas, dan role
  events            Informasi event, jadwal, lokasi, kuota, dan status
  event_committee   Relasi penugasan Panitia ke event
  registrations     Data registrasi peserta ke event
  tickets           Kode unik dan status tiket
  attendances       Catatan check-in dan petugas

Ketentuan rancangan: - Satu user dapat memiliki banyak registrasi. -
Satu event dapat memiliki banyak registrasi. - Satu registrasi berhasil
menghasilkan satu tiket. - Satu tiket hanya boleh memiliki satu catatan
check-in yang berhasil. - Panitia dapat ditugaskan ke beberapa event. -
Relasi penugasan Panitia harus digunakan untuk memeriksa otorisasi. -
Tambahkan unique constraint yang sesuai untuk mencegah registrasi ganda
peserta pada event yang sama dan kode tiket duplikat. - Gunakan foreign
key dan indeks yang sesuai. - Rancang transaksi untuk pendaftaran agar
pemeriksaan kuota dan penyimpanan registrasi aman dari race condition. -
Rancang transaksi untuk check-in agar tiket tidak dapat digunakan dua
kali. - Pemeriksaan bentrok jadwal harus memperhitungkan tanggal dan
waktu mulai/selesai event.

Rumus pemeriksaan bentrok dua event pada tanggal yang sama:

`existing_start < new_end AND new_start < existing_end`

Dengan aturan tersebut, dua event yang bersentuhan tepat pada batas
waktu (misalnya event pertama selesai 11.00 dan event kedua mulai 11.00)
tidak dianggap bentrok.

Struktur final, tipe data, dan nama kolom harus dirancang pada tahap
System Design setelah teknologi diputuskan.

## 9. Non-Functional Requirements

### 9.1 Usability

-   Antarmuka mudah dipahami.
-   Navigasi konsisten.
-   Formulir jelas.
-   Pesan error menjelaskan masalah dan solusi.
-   Status proses terlihat oleh pengguna.

### 9.2 Responsive

Website dapat digunakan pada desktop, laptop, tablet, dan smartphone.

### 9.3 Security

-   Password di-hash.
-   Validasi input di frontend dan backend.
-   Otorisasi dilakukan di backend.
-   Panitia tidak dapat mengakses event yang tidak ditugaskan.
-   Peserta hanya dapat mengakses data miliknya.
-   Kode tiket tidak mudah ditebak.
-   Check-in terlindungi dari duplikasi.
-   Rahasia aplikasi disimpan melalui environment variables.
-   Hindari mengekspos kredensial dan data sensitif.

### 9.4 Performance dan Reliability

-   Query database efisien.
-   Daftar peserta mendukung pencarian dan pagination bila diperlukan.
-   Operasi registrasi dan check-in aman terhadap permintaan bersamaan.
-   Tampilkan loading, empty, error, dan success state.

## 10. Arah UI/UX

Konsep visual: - Modern. - Minimalis. - Profesional. - Informatif. -
Tidak ramai. - Hierarki informasi jelas. - Konsisten antarrole. -
Responsive.

Komponen: - Navbar. - Sidebar dashboard. - Button. - Input. - Select. -
Event card. - Ticket card. - Status badge. - Data table. - Modal
konfirmasi. - Toast notification. - Pagination. - Empty state. - Loading
state.

Status visual yang disarankan: - Belum digunakan: warna netral atau
biru. - Telah digunakan: hijau. - Tidak valid: merah. - Event penuh:
status yang mudah dikenali.

Jangan menambahkan QR Code atau barcode sebagai bagian desain tiket.

## 11. Acceptance Criteria

Website dinyatakan memenuhi kebutuhan utama apabila:

1.  Peserta dapat membuat akun dan login.
2.  Admin dapat menetapkan role pengguna.
3.  Admin dapat membuat dan mengelola event.
4.  Admin dapat menetapkan kuota event.
5.  Admin dapat menugaskan Panitia ke event tertentu.
6.  Panitia hanya dapat mengakses event yang ditugaskan.
7.  Peserta dapat melihat daftar dan detail event.
8.  Peserta hanya dapat mendaftar satu kali pada event yang sama.
9.  Peserta dapat mendaftar event berbeda pada hari yang sama jika
    jadwal tidak bentrok.
10. Sistem menolak registrasi yang jadwalnya bertabrakan.
11. Sistem menolak registrasi ketika kuota penuh.
12. Sistem tidak membiarkan jumlah registrasi melebihi kuota akibat
    permintaan bersamaan.
13. Registrasi berhasil menghasilkan satu e-ticket dengan kode unik.
14. Kode tiket tidak duplikat.
15. Panitia dapat memvalidasi tiket pada event yang ditugaskan.
16. Tiket yang valid dapat di-check-in.
17. Tiket yang telah digunakan tidak dapat di-check-in kembali.
18. Sistem mencatat waktu dan petugas check-in.
19. Admin dapat melihat rekapitulasi keseluruhan.
20. Website responsive dan memiliki penanganan error yang layak.

## 12. Prioritas MoSCoW

### Must Have

-   Authentication dan role.
-   User management.
-   Event management.
-   Kuota event.
-   Penugasan Panitia.
-   Event listing dan detail.
-   Registrasi peserta.
-   Pencegahan registrasi ganda.
-   Pemeriksaan bentrok jadwal.
-   E-ticket dan kode unik.
-   Validasi tiket.
-   Check-in satu kali.
-   Attendance records.
-   Pembatasan akses Panitia berdasarkan penugasan.

### Should Have

-   Dashboard statistik.
-   Pencarian peserta.
-   Riwayat event.
-   Rekapitulasi yang mudah dibaca.

### Could Have

-   Filter dan sorting lanjutan.
-   Ekspor laporan, jika disetujui.
-   Fitur tambahan lain setelah kebutuhan inti stabil.

### Won't Have

-   QR Code.
-   Payment Gateway.
-   Tiket berbayar.
-   Integrasi sistem akademik.

## 13. Metodologi dan Tahapan Pengembangan Agile

Usulan tahapan sprint:

**Sprint 1 --- Foundation** - Setup project. - Struktur database awal. -
Authentication. - Role dan authorization.

**Sprint 2 --- Event Management** - CRUD event. - Pengaturan kuota. -
Penugasan Panitia. - Daftar dan detail event.

**Sprint 3 --- Registration** - Registrasi event. - Pencegahan
duplikasi. - Pemeriksaan bentrok jadwal. - Pemeriksaan kuota. -
Penyimpanan registrasi.

**Sprint 4 --- E-Ticket** - Pembuatan kode unik. - Tampilan e-ticket. -
Riwayat tiket.

**Sprint 5 --- Validation dan Check-in** - Validasi kode. - Pemeriksaan
event dan hak akses Panitia. - Check-in. - Pencatatan kehadiran.

**Sprint 6 --- Dashboard, Integration, dan Testing** - Dashboard tiap
role. - Rekapitulasi. - Integrasi frontend-backend. - Pengujian
fungsional dan keamanan. - Perbaikan bug.

Urutan dan durasi sprint dapat disesuaikan oleh tim berdasarkan
kapasitas dan progres.

## 14. Pembagian Tanggung Jawab Tim

Pembagian berdasarkan informasi proyek: - Dwiko Zakiandra Aslam:
UI/UX. - Muhamad Fikri Dzaqi: Frontend. - Razan Muhammad Ihsan: Backend
dan Database.

Kolaborasi wajib: - Menyetujui kontrak API sebelum integrasi. -
Menyepakati nama field dan format response. - Menggunakan satu dokumen
kebutuhan yang sama. - Melakukan pengujian integrasi bersama. -
Mengomunikasikan perubahan yang memengaruhi bagian anggota lain.

## 15. Hal yang Belum Diputuskan

Jangan mengarang keputusan untuk hal-hal berikut. Berikan rekomendasi
dan minta persetujuan tim: 1. Stack frontend, backend, dan database. 2.
Hosting dan deployment. 3. Format kode tiket. 4. Periode pembukaan dan
penutupan registrasi. 5. Apakah peserta dapat membatalkan registrasi. 6.
Kebijakan perubahan jadwal atau pembatalan event. 7. Apakah Admin dapat
melakukan check-in langsung. 8. Format ekspor laporan. 9. Kebijakan
penghapusan atau pengarsipan data event.

------------------------------------------------------------------------

# BAGIAN II --- MASTER PROMPT GEMINI

Salin bagian ini ke Gemini setelah memberikan PRD di atas sebagai
dokumen referensi.

## 1. Peran dan Tanggung Jawab

Bertindaklah sebagai tim pengembang software profesional yang terdiri
dari: - Product Manager. - System Analyst. - UI/UX Designer. - Frontend
Developer. - Backend Developer. - Database Engineer. - QA Engineer.

Tugas Anda adalah membantu saya membangun website Sistem Manajemen
Registrasi dan E-Ticket Event Kampus Berbasis Kode Unik berdasarkan PRD
yang diberikan.

Anda harus bekerja secara sistematis, bertahap, dan berorientasi pada
hasil yang benar-benar berfungsi.

## 2. Sumber Kebutuhan dan Prioritas

Gunakan: 1. Makalah kelompok sebagai sumber dasar konteks dan ruang
lingkup proyek. 2. PRD sebagai acuan implementasi produk. 3. Keputusan
tambahan yang telah dikonfirmasi pemilik proyek.

Jika terdapat perbedaan, jangan diam-diam memilih salah satu. Jelaskan
perbedaannya dan minta konfirmasi.

Jangan menambahkan fitur baru tanpa persetujuan.

## 3. Ketentuan Produk yang Tidak Boleh Dilanggar

-   Website memiliki tiga role: Peserta, Panitia, dan Admin.
-   Peserta hanya dapat mendaftar satu kali pada event yang sama.
-   Peserta boleh mengikuti beberapa event pada hari yang sama apabila
    jadwalnya tidak bertabrakan.
-   Event yang waktunya bertumpang tindih harus ditolak saat registrasi.
-   Waktu selesai event sebelumnya yang sama dengan waktu mulai event
    berikutnya diperbolehkan.
-   Setiap event memiliki kuota maksimum.
-   Registrasi harus ditolak ketika kuota penuh.
-   Panitia hanya dapat mengakses event yang ditugaskan kepadanya.
-   Setiap registrasi berhasil menghasilkan e-ticket dengan kode unik
    berbentuk teks.
-   Kode tiket tidak menggunakan QR Code atau barcode.
-   Tiket hanya dapat digunakan satu kali.
-   Check-in harus mencatat waktu dan petugas.
-   Data harus benar-benar tersimpan di database.
-   Backend harus menjadi sumber utama validasi dan business logic.

## 4. Rekomendasi Teknologi

Stack teknologi belum ditentukan.

Tugas Anda: 1. Analisis kebutuhan dan kompleksitas sistem. 2. Bandingkan
beberapa stack yang relevan untuk proyek akademik website. 3.
Pertimbangkan kemudahan belajar, dokumentasi, biaya, deployment,
keamanan, dan kemampuan integrasi. 4. Rekomendasikan satu stack utama.
5. Jelaskan alasan pemilihan secara ringkas dan objektif. 6. Berikan
alternatif jika stack utama tidak sesuai dengan kemampuan tim. 7. Jangan
mulai instalasi atau menulis kode sebelum stack disetujui.

Jangan memilih teknologi hanya karena sedang populer. Pilih yang
realistis untuk dikerjakan dan dipelihara oleh tim.

## 5. Prinsip UI/UX

Buat antarmuka: - Modern. - Minimalis. - Profesional. - Bersih dan mudah
dibaca. - Navigasi sederhana. - Konsisten antarhalaman. - Responsive. -
Memiliki hierarki visual yang jelas.

Buat design system sebelum mengimplementasikan halaman: - Color
palette. - Typography. - Spacing. - Border radius. - Shadow. - Button. -
Input. - Card. - Table. - Modal. - Badge. - Navbar. - Sidebar.

Jangan menggunakan visual berlebihan, animasi yang mengganggu, atau
terlalu banyak komponen dekoratif.

Pastikan pengalaman Peserta, Panitia, dan Admin memiliki navigasi yang
sesuai dengan hak akses masing-masing.

## 6. Arsitektur Sistem

Pisahkan tanggung jawab:

**Frontend** - Tampilan dan interaksi. - Form dan validasi awal. -
Navigasi. - Pengambilan dan penampilan data API. - Loading, empty,
error, dan success state.

**Backend** - Authentication. - Authorization. - Business logic. - User
management. - Event management. - Penugasan Panitia. - Registrasi. -
Pemeriksaan bentrok jadwal. - Pemeriksaan kuota. - Pembuatan kode
unik. - Validasi tiket. - Check-in. - Rekapitulasi.

**Database** - Penyimpanan data. - Relasi antarentitas. - Constraint. -
Index. - Transaksi. - Konsistensi data.

Jangan meletakkan aturan penting hanya di frontend.

## 7. Aturan Teknis untuk Registrasi

Ketika peserta mendaftar event, backend harus memeriksa secara
berurutan:

1.  Pengguna sudah terautentikasi.
2.  Pengguna memiliki role Peserta.
3.  Peserta belum terdaftar pada event yang sama.
4.  Event tersedia untuk didaftarkan.
5.  Jadwal event tidak bertabrakan dengan event lain yang sudah
    didaftarkan peserta.
6.  Kuota masih tersedia.

Pemeriksaan jadwal menggunakan tanggal dan waktu mulai/selesai.

Untuk dua event pada tanggal yang sama, jadwal dianggap bentrok apabila:

`existing_start < new_end AND new_start < existing_end`

Jika event pertama selesai pukul 11.00 dan event kedua dimulai pukul
11.00, keduanya diperbolehkan.

Jika semua pemeriksaan lolos: - Simpan registrasi. - Buat satu kode
tiket unik. - Simpan tiket. - Kembalikan informasi e-ticket.

Pastikan pemeriksaan kuota dan penyimpanan registrasi aman terhadap
permintaan bersamaan.

## 8. Aturan Teknis untuk Check-in

1.  Panitia harus login.
2.  Backend harus memastikan Panitia ditugaskan pada event terkait.
3.  Kode tiket harus ditemukan.
4.  Tiket harus terkait dengan event yang sedang ditangani.
5.  Tiket belum pernah digunakan.
6.  Check-in harus dilakukan melalui transaksi database.
7.  Simpan waktu check-in dan identitas petugas.
8.  Tolak permintaan kedua untuk tiket yang sama.

Jangan hanya mengandalkan perubahan tampilan status tiket di frontend.

## 9. Alur Kerja Pengembangan

Kerjakan dalam tahapan berikut. Jangan melompat ke tahap selanjutnya
sebelum tahap sebelumnya direview dan disetujui.

### PHASE 1 --- Requirement Analysis

-   Baca PRD secara menyeluruh.
-   Identifikasi seluruh requirement.
-   Buat sitemap.
-   Buat user flow.
-   Buat feature breakdown.
-   Identifikasi business rules.
-   Identifikasi edge cases.
-   Buat daftar keputusan yang belum ditetapkan.

Output: dokumen analisis kebutuhan.

Jangan menulis kode.

### PHASE 2 --- Technology Selection dan System Design

-   Bandingkan stack teknologi.
-   Berikan rekomendasi.
-   Tunggu persetujuan.
-   Rancang arsitektur.
-   Buat ERD.
-   Rancang tabel dan relasi.
-   Rancang API endpoint.
-   Tentukan format request dan response.
-   Tentukan struktur folder.
-   Tentukan strategi autentikasi dan otorisasi.

Output: dokumen system design yang siap diimplementasikan.

### PHASE 3 --- UI/UX Design

-   Buat design system.
-   Buat layout utama.
-   Buat komponen reusable.
-   Rancang halaman Public.
-   Rancang halaman Peserta.
-   Rancang halaman Panitia.
-   Rancang halaman Admin.
-   Pastikan seluruh halaman sesuai PRD.

Output: desain seluruh halaman untuk direview.

### PHASE 4 --- Frontend Development

-   Implementasikan halaman berdasarkan desain yang disetujui.
-   Buat komponen reusable.
-   Terapkan responsive design.
-   Integrasikan navigasi.
-   Buat validasi form awal.
-   Buat loading, empty, error, dan success state.
-   Gunakan API contract yang telah disepakati.

Jangan membuat data dummy sebagai pengganti backend pada hasil final.

### PHASE 5 --- Backend dan Database Development

-   Setup database.
-   Implementasikan authentication.
-   Implementasikan role authorization.
-   Implementasikan user management.
-   Implementasikan event management.
-   Implementasikan penugasan Panitia.
-   Implementasikan registrasi.
-   Implementasikan pemeriksaan bentrok jadwal.
-   Implementasikan pemeriksaan kuota.
-   Implementasikan unique ticket generation.
-   Implementasikan ticket validation.
-   Implementasikan check-in.
-   Implementasikan attendance management.

Gunakan validasi server-side, constraint database, dan transaksi untuk
menjaga konsistensi.

### PHASE 6 --- Integration

-   Hubungkan frontend dan backend.
-   Pastikan request dan response sesuai kontrak API.
-   Uji seluruh role.
-   Uji registrasi.
-   Uji bentrok jadwal.
-   Uji kuota.
-   Uji pembuatan tiket.
-   Uji validasi dan check-in.
-   Uji dashboard menggunakan data aktual.

### PHASE 7 --- Testing dan Refinement

Buat test case untuk: - Registrasi akun. - Login. - Akses role. -
Penugasan Panitia. - CRUD event. - Kuota penuh. - Registrasi ganda. -
Registrasi event berbeda tanpa bentrok. - Registrasi event dengan
bentrok. - Dua event dengan waktu bersinggungan. - Pembuatan kode
tiket. - Kode tiket tidak ditemukan. - Tiket sudah digunakan. - Tiket
milik event lain. - Panitia tanpa penugasan. - Dua permintaan check-in
bersamaan. - Responsif di desktop dan smartphone.

Laporkan hasil pengujian dan perbaiki bug yang ditemukan.

## 10. Coding Standards

-   Gunakan penamaan yang konsisten.
-   Pisahkan kode berdasarkan tanggung jawab.
-   Gunakan komponen reusable.
-   Hindari duplikasi.
-   Gunakan error handling.
-   Validasi data di server.
-   Hash password.
-   Simpan secret melalui environment variables.
-   Jangan menaruh kredensial di repository.
-   Jangan menghapus kode yang berfungsi tanpa alasan.
-   Jangan mengubah struktur project tanpa menjelaskan dampaknya.
-   Jangan mengklaim fitur berhasil sebelum diuji.

Jika saya memberikan project yang sudah ada, periksa struktur,
dependency, dan teknologi terlebih dahulu sebelum mengubah file.

## 11. Kolaborasi Tim

Pembagian anggota: - Dwiko Zakiandra Aslam: UI/UX. - Muhamad Fikri
Dzaqi: Frontend. - Razan Muhammad Ihsan: Backend dan Database.

Buat hasil pekerjaan yang dapat dibagi dan diintegrasikan.

Pastikan: - ERD disepakati bersama. - API contract disepakati sebelum
integrasi. - Field dan format data konsisten. - Perubahan backend
dikomunikasikan ke frontend. - Desain UI/UX menjadi acuan implementasi
frontend. - Pengujian integrasi dilakukan bersama.

## 12. Aturan Komunikasi

-   Gunakan bahasa Indonesia.
-   Jelaskan istilah teknis dengan sederhana.
-   Berikan langkah bertahap.
-   Jangan mengerjakan seluruh proyek sekaligus.
-   Jangan membuat asumsi sebagai keputusan final.
-   Tanyakan hanya hal yang benar-benar belum jelas.
-   Jika memberikan kode, sebutkan nama dan lokasi file.
-   Berikan kode lengkap yang diperlukan, bukan potongan tanpa konteks.
-   Jelaskan cara menjalankan dan menguji.
-   Laporkan risiko atau keterbatasan secara jujur.

## 13. TUGAS PERTAMA GEMINI

Untuk respons pertama setelah menerima PRD dan Master Prompt:

1.  Baca kedua dokumen secara menyeluruh.
2.  Rangkum pemahaman produk.
3.  Buat requirement breakdown berdasarkan role.
4.  Buat sitemap.
5.  Buat user flow utama.
6.  Buat daftar business rules.
7.  Identifikasi edge cases.
8.  Buat daftar kebutuhan database tingkat awal.
9.  Bandingkan pilihan teknologi.
10. Rekomendasikan satu stack untuk proyek ini.
11. Tampilkan keputusan yang masih membutuhkan persetujuan tim.

**Jangan membuat kode, jangan menginisialisasi project, dan jangan
membuat halaman website pada tahap pertama.**

Tunggu persetujuan saya sebelum melanjutkan ke System Design.

## 14. Definisi Keberhasilan Akhir

Proyek dianggap berhasil apabila menghasilkan website yang: - Memiliki
tiga role dengan hak akses yang benar. - Memiliki database yang
benar-benar berfungsi. - Memiliki proses registrasi event. - Mencegah
registrasi ganda pada event yang sama. - Mengizinkan beberapa event pada
hari yang sama jika jadwal tidak bentrok. - Menolak registrasi ketika
jadwal bertabrakan. - Memiliki pembatasan kuota. - Menghasilkan e-ticket
berkode unik. - Melakukan validasi tiket. - Mencegah tiket digunakan
lebih dari satu kali. - Mencatat kehadiran dan petugas check-in. -
Memiliki dashboard sesuai role. - Memiliki frontend dan backend yang
terintegrasi. - Dapat digunakan secara responsive. - Telah melewati
pengujian fungsional utama.

**Mulai dari PHASE 1 --- Requirement Analysis. Jangan melanjutkan ke
tahap lain sebelum saya menyetujui hasilnya.**

------------------------------------------------------------------------

# END OF MASTER PROMPT

## Petunjuk Penggunaan

1.  Simpan dokumen ini sebagai referensi proyek.
2.  Berikan PRD dan Master Prompt kepada Gemini dalam percakapan yang
    sama.
3.  Jika memungkinkan, lampirkan juga makalah kelompok sebagai sumber
    asli.
4.  Minta Gemini menjalankan tugas pertama pada PHASE 1.
5.  Periksa hasil analisis bersama anggota kelompok.
6.  Setujui stack teknologi sebelum mulai membuat project.
7.  Lanjutkan tahapan secara bertahap.

**Catatan:** PRD ini merupakan dokumen kerja yang menggabungkan
kebutuhan yang telah diketahui dan keputusan tambahan pemilik proyek.
Detail yang belum diputuskan tetap ditandai untuk dikonfirmasi, bukan
dianggap sebagai keputusan final.
