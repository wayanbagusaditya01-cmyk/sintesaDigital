# RANCANGAN HALAMAN DAN ISINYA

**Project:** Sintesa Digital
**Version:** 1.0.0
**Status:** Draft

File ini merupakan rencana halaman, komponen, partial, dan bagian lainnya apa saja yang akan dibuat, beserta isinya.

---

# 1. Daftar Halaman, Komponen, Partial, dan Lain-lain

Daftar peran berikut masih berupa rancangan. Hak akses final harus ditetapkan
terpisah dan diterapkan di backend, bukan hanya dengan menyembunyikan menu.

| Peran           | Keterangan                                                        |
| --------------- | ----------------------------------------------------------------- |
| Publik          | Dapat mengakses halaman tanpa login                               |
| Calon Siswa     | Pengguna yang sedang mengikuti proses pendaftaran SPMB            |
| Siswa           | Siswa yang sudah terdaftar sebagai siswa aktif/alumni sesuai izin |
| Guru            | Guru sekolah                                                      |
| Guru BK         | Guru dengan tugas dan izin khusus Bimbingan Konseling             |
| Staff           | Tenaga kependidikan/staf sekolah                                  |
| Admin           | Administrator aplikasi                                            |
| Panitia SPMB    | Petugas yang diberi akses mengelola penerimaan siswa              |
| Koordinator PKL | Petugas yang diberi akses mengelola program PKL                   |
| Pembimbing PKL  | Pembimbing sekolah atau industri sesuai penugasannya              |
| Semua Pengguna  | Pengguna yang sudah login; akses tetap mengikuti peran dan izin   |

## 1.1. Daftar Halaman

Kolom :
**Nama Halaman** menunjukkan halaman atau menu utama.
**Subpages** dikelompokkan di bawah menu tersebut dan tidak harus semuanya ditampilkan sebagai
menu navigasi. Formulir tambah/ubah dan detail dapat menjadi aksi atau halaman
turunan, bukan menu utama.

### 1.1.1. Halaman Utama dan Kelompok Modul Admin

| No. | Nama Halaman       | Subpages                                                                                                                                                               | Isi Halaman                                                                                                                                | Modul Milik |
| :-: | ------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ | ----------- |
|  1  | Beranda            | Ringkasan; Tugas yang Perlu Ditindaklanjuti; Aktivitas Terbaru                                                                                                         | Ringkasan lintas modul dan pintasan yang sesuai izin admin.                                                                                | Core        |
|  2  | Data Warga Sekolah | Siswa; Guru dan Staff; Wali; Detail Warga Sekolah                                                                                                                      | Pengelolaan informasi identitas dan kontak. Ringkasan riwayat dapat ditampilkan sesuai izin; transaksi tetap dikelola di modul pemiliknya. | Core        |
|  3  | Pengguna           | Daftar Akun; Detail Akun; Penetapan Peran                                                                                                                              | Pengelolaan akun login, status, dan peran tanpa menduplikasi profil orang.                                                                 | Core        |
|  4  | Konfigurasi        | Identitas Sekolah; Pengaturan Umum/Modul; Peran dan Hak Akses                                                                                                          | Identitas sekolah serta konfigurasi sistem dan izin.                                                                                       | Core        |
|  5  | SPMB               | Ringkasan; Pendaftar dan Verifikasi; Pengaturan Penerimaan; Daftar Ulang; Keuangan                                                                                     | Alur penerimaan, berkas, kuota, daftar ulang, pembayaran, kuitansi, refund, dan diskon bila digunakan.                                     | SPMB        |
|  6  | Kesiswaan          | Presensi Harian; Izin; Pelanggaran dan Tindak Lanjut; Konseling; Pengumuman; Tugas dan Pengumpulan                                                                     | Pengelolaan proses kesiswaan. Informasi konseling dibatasi untuk petugas berwenang.                                                        | Kesiswaan   |
|  7  | PKL                | Periode; Tempat PKL; Pembimbing; Penempatan; Absensi; Jurnal; Review dan Nilai                                                                                         | Pengelolaan data dan proses PKL sesuai izin admin.                                                                                         | PKL         |
|  8  | Akademik           | Tahun Ajaran dan Semester; Tingkat, Jurusan, Kelas, dan Mata Pelajaran; Jadwal dan Penugasan; Kehadiran Pembelajaran; Jurnal; Kenaikan/Perpindahan Kelas; Piket; Rekap | Pengelolaan referensi dan proses akademik. Riwayat enrollment dipertahankan saat siswa naik atau berpindah kelas.                          | Akademik    |
|  9  | Ujian              | Bank Soal; Paket Soal; Jadwal dan Peserta; Kartu Ujian; Ruang dan Penempatan; Pengawasan; Pemantauan dan Permintaan Akses; Penilaian; Rekapitulasi                     | Pengelolaan ujian dan pelaksanaannya sesuai izin admin.                                                                                    | Ujian       |
| 10  | Log Aktivitas      | Semua Aktivitas; Filter; Detail Aktivitas                                                                                                                              | Pencarian aktivitas lintas modul berdasarkan pengguna, modul, jenis aksi, dan waktu.                                                       | Core        |
| 11  | Profil Saya        | Informasi Profil; Keamanan Akun                                                                                                                                        | Informasi profil dan pengaturan akun pribadi.                                                                                              | Core        |

**Status implementasi SPMB:** Beranda panitia kini memiliki ringkasan pendaftar,
status verifikasi, siklus, peminat/kuota per program, pintasan pengelolaan, dan
daftar pendaftaran terbaru. Halaman data masih memakai workspace CRUD terpadu;
portal publik dan workflow pendaftaran, verifikasi, serta keuangan dari aplikasi
SPMB lama belum dipindahkan.

**Status implementasi UI modul:** Beranda SPMB, Ujian, PKL, Kesiswaan, dan
Akademik memakai ringkasan operasional yang mengacu pada source masing-masing.
Navigasi beranda menautkan subhalaman data terdaftar per area kerja tanpa
menggandakan tabel bersama seperti profil siswa, akun, kelas, dan tahun ajaran.
Workspace tiap area menampilkan kartu subhalaman dengan aksen per modul; daftar,
detail, dan formulir data juga menyediakan navigasi ke halaman lain dalam alur
yang sama.
Menu Ujian menggunakan alur administrator dari source Ujian Online (Bank Soal,
Kartu Asesmen, Kelola Asesmen, Pengawasan, Buka Akses, dan Rekapitulasi), bukan
daftar tabel pendukung sebagai subhalaman. Data snapshot tetap internal.
Akademik memiliki ringkasan jadwal, presensi, jurnal, dan piket; Kesiswaan tidak
menampilkan isi konseling rahasia.
Tabel snapshot soal dan pilihan ujian tetap disimpan untuk menjaga isi pengerjaan
tetap konsisten, tetapi tidak ditampilkan sebagai subhalaman CRUD mandiri.

Ini belum berarti seluruh UI dan workflow dari kelima aplikasi lama telah
dipindahkan. Portal peran (calon siswa, siswa, guru, BK, koordinator/pembimbing
PKL), pendaftaran bertahap SPMB, pengerjaan ujian, presensi/scan, persetujuan,
review, penilaian, serta laporan khusus masih perlu dipetakan dan dibangun
sebagai subhalaman operasional. Workspace CRUD terpadu bukan pengganti alur
tersebut; pembatasan akses tiap peran juga harus diterapkan di backend.

### 1.1.2. Halaman Utama dan Kelompok Modul Guru

| No. | Nama Halaman | Subpages                                                                                 | Isi Halaman                                                                                                      | Modul Milik |
| :-: | ------------ | ---------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------- | ----------- |
|  1  | Beranda      | Ringkasan Mengajar; Jadwal Hari Ini; Tugas yang Perlu Ditindaklanjuti                    | Ringkasan jadwal, kelas, dan pekerjaan yang dapat diakses guru.                                                  | Core        |
|  2  | Akademik     | Jadwal Mengajar; Kehadiran Siswa; Jurnal Mengajar; Rekap                                 | Melihat jadwal, mencatat kehadiran siswa dalam pembelajaran, mengisi jurnal, dan melihat rekap sesuai penugasan. | Akademik    |
|  3  | Kesiswaan    | Tugas; Pengumpulan Siswa; Pengajuan Izin; Rekap Presensi                                 | Mengelola tugas dan melihat informasi kesiswaan sesuai izin. Pencatatan pelanggaran hanya jika diberi wewenang.  | Kesiswaan   |
|  4  | Ujian        | Bank Soal; Paket Soal; Jadwal; Pemantauan; Penilaian Esai; Permintaan Akses; Rekap Nilai | Membuat/mengelola soal dan jadwal, memantau ujian, menilai esai, serta melihat rekap sesuai penugasan.           | Ujian       |
|  5  | Profil Saya  | Informasi Profil; Keamanan Akun                                                          | Melihat dan memperbarui informasi pribadi yang diizinkan.                                                        | Core        |

### 1.1.3. Halaman Utama dan Kelompok Modul Siswa

| No. | Nama Halaman | Subpages                                                                                                     | Isi Halaman                                                                                                                                                | Modul Milik |
| :-: | ------------ | ------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------- |
|  1  | Beranda      | Jadwal Hari Ini; Pengumuman; Tugas dan Ujian Mendatang                                                       | Ringkasan aktivitas siswa sesuai enrollment dan izin.                                                                                                      | Core        |
|  2  | Akademik     | Jadwal Pelajaran; Kehadiran Pembelajaran; Tugas                                                              | Melihat jadwal, informasi mata pelajaran, tugas, dan riwayat kehadiran pembelajaran.                                                                       | Akademik    |
|  3  | Kesiswaan    | Presensi Harian/Scan; Izin; Riwayat; Pelanggaran dan Tindak Lanjut; Konseling; Pengumuman; Pengumpulan Tugas | Melakukan presensi, mengajukan izin/konseling, melihat riwayat dan menindaklanjuti tugas yang diberikan. Informasi sensitif hanya ditampilkan sesuai izin. | Kesiswaan   |
|  4  | Ujian        | Daftar Ujian; Pengerjaan Ujian; Hasil dan Riwayat; Permintaan Akses                                          | Mengikuti ujian, melihat status/hasil yang tersedia, dan meminta pemulihan akses bila diperlukan.                                                          | Ujian       |
|  5  | PKL          | Penempatan; Tempat dan Pembimbing; Absensi; Jurnal; Nilai                                                    | Halaman aktif bagi siswa yang memiliki penempatan PKL.                                                                                                     | PKL         |
|  6  | Profil Saya  | Informasi Profil; Keamanan Akun; PIN Scan                                                                    | Mengelola informasi pribadi dan pengaturan akun yang diizinkan.                                                                                            | Core        |
|  7  | Notifikasi   | Daftar Notifikasi; Status Dibaca                                                                             | Melihat pemberitahuan lintas modul yang ditujukan kepada siswa.                                                                                            | Core        |

### 1.1.4. Halaman Utama dan Kelompok Modul Guru BK

| No. | Nama Halaman | Subpages                                                                            | Isi Halaman                                                                   | Modul Milik |
| :-: | ------------ | ----------------------------------------------------------------------------------- | ----------------------------------------------------------------------------- | ----------- |
|  1  | Beranda BK   | Ringkasan; Tugas Tindak Lanjut; Aktivitas Terbaru                                   | Ringkasan pekerjaan BK sesuai kewenangan.                                     | Kesiswaan   |
|  2  | Kesiswaan    | Data Siswa yang Diizinkan; Presensi dan Izin; Pelanggaran; Tindak Lanjut; Konseling | Mengelola proses BK. Catatan konseling hanya dapat diakses petugas berwenang. | Kesiswaan   |
|  3  | Profil Saya  | Informasi Profil; Keamanan Akun                                                     | Mengelola informasi pribadi yang diizinkan.                                   | Core        |

### 1.1.5. Halaman Utama dan Kelompok Modul Staff

| No. | Nama Halaman          | Subpages                           | Isi Halaman                                                                                                       | Modul Milik      |
| :-: | --------------------- | ---------------------------------- | ----------------------------------------------------------------------------------------------------------------- | ---------------- |
|  1  | Beranda               | Ringkasan Tugas; Aktivitas Terbaru | Menampilkan tugas dan pintasan berdasarkan penugasan staff.                                                       | Core             |
|  2  | Modul yang Ditugaskan | Halaman sesuai unit kerja dan izin | Staff menggunakan halaman modul yang diberikan oleh admin; cakupan spesifik ditentukan berdasarkan jabatan/tugas. | Sesuai penugasan |
|  3  | Profil Saya           | Informasi Profil; Keamanan Akun    | Mengelola informasi pribadi yang diizinkan.                                                                       | Core             |

### 1.1.6. Halaman Utama dan Kelompok Modul Panitia SPMB

| No. | Nama Halaman              | Subpages                                                                  | Isi Halaman                                                               | Modul Milik |
| :-: | ------------------------- | ------------------------------------------------------------------------- | ------------------------------------------------------------------------- | ----------- |
|  1  | Beranda SPMB              | Ringkasan Pendaftar; Berkas Menunggu Verifikasi; Tugas Panitia            | Ringkasan penerimaan sesuai siklus dan area tugas panitia.                | SPMB        |
|  2  | Pendaftar                 | Daftar; Detail Pendaftaran; Verifikasi Data dan Berkas; Kartu Pendaftaran | Memeriksa dan memperbarui status pendaftaran sesuai kewenangan.           | SPMB        |
|  3  | Pengaturan Penerimaan     | Siklus/Periode; Gelombang; Jalur; Program dan Kuota                       | Mengelola konfigurasi hanya jika hak tersebut diberikan kepada panitia.   | SPMB        |
|  4  | Daftar Ulang dan Keuangan | Status Daftar Ulang; Pembayaran; Kuitansi; Refund; Diskon                 | Akses keuangan ditampilkan hanya bagi panitia yang mendapat izin terkait. | SPMB        |
|  5  | Profil Saya               | Informasi Profil; Keamanan Akun                                           | Mengelola informasi pribadi yang diizinkan.                               | Core        |

### 1.1.7. Halaman Utama dan Kelompok Modul Koordinator PKL

| No. | Nama Halaman    | Subpages                                             | Isi Halaman                                              | Modul Milik |
| :-: | --------------- | ---------------------------------------------------- | -------------------------------------------------------- | ----------- |
|  1  | Beranda PKL     | Ringkasan Penempatan; Aktivitas; Tugas Tindak Lanjut | Ringkasan pelaksanaan PKL sesuai periode.                | PKL         |
|  2  | Pengelolaan PKL | Siswa; Periode; Tempat; Pembimbing; Penempatan       | Mengelola referensi dan penempatan siswa PKL.            | PKL         |
|  3  | Laporan PKL     | Absensi; Jurnal; Review; Nilai                       | Melihat laporan yang dibutuhkan koordinator sesuai izin. | PKL         |
|  4  | Profil Saya     | Informasi Profil; Keamanan Akun                      | Mengelola informasi pribadi yang diizinkan.              | Core        |

### 1.1.8. Halaman Utama dan Kelompok Modul Pembimbing PKL

| No. | Nama Halaman         | Subpages                                                                      | Isi Halaman                                                           | Modul Milik |
| :-: | -------------------- | ----------------------------------------------------------------------------- | --------------------------------------------------------------------- | ----------- |
|  1  | Beranda PKL          | Siswa Bimbingan; Jurnal Menunggu Review; Jadwal                               | Ringkasan siswa dan pekerjaan pembimbing.                             | PKL         |
|  2  | Siswa dan Penempatan | Daftar Siswa; Detail Penempatan                                               | Melihat siswa yang ditugaskan kepada pembimbing.                      | PKL         |
|  3  | Pemantauan PKL       | Absensi; Jurnal; Review/Revisi Jurnal; Penilaian; Jadwal Kerja dan Hari Libur | Meninjau perkembangan siswa sesuai tipe pembimbing dan kewenangannya. | PKL         |
|  4  | Profil Saya          | Informasi Profil; Keamanan Akun                                               | Mengelola informasi pribadi yang diizinkan.                           | Core        |

### 1.1.9. Halaman Utama dan Kelompok Modul Calon Siswa

| No. | Nama Halaman       | Subpages                                                                                                    | Isi Halaman                                                           | Modul Milik |
| :-: | ------------------ | ----------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------- | ----------- |
|  1  | Informasi SPMB     | Beranda Penerimaan; Status Gelombang; Status Kuota; Syarat dan Panduan; Syarat-Ketentuan; Kebijakan Privasi | Informasi umum penerimaan dan tautan ke proses pendaftaran.           | SPMB        |
|  2  | Akun Calon Siswa   | Registrasi; Login; Pemulihan Kata Sandi                                                                     | Membuat dan mengelola akses akun calon siswa.                         | SPMB        |
|  3  | Pendaftaran        | Formulir Langkah 1–4; Unggah/Revisi Berkas; Kirim Pendaftaran                                               | Mengisi dan mengirim data pendaftaran bertahap.                       | SPMB        |
|  4  | Status Pendaftaran | Status Verifikasi; Catatan Revisi; Kartu Pendaftaran                                                        | Melihat perkembangan pendaftaran dan memperbaiki berkas jika diminta. | SPMB        |

### 1.1.10. Halaman Utama dan Kelompok Modul Publik

| No. | Nama Halaman                 | Subpages                                                                                               | Isi Halaman                                                                                                              | Modul Milik |
| :-: | ---------------------------- | ------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------ | ----------- |
|  1  | Informasi Sekolah/Penerimaan | Landing Page; Informasi SPMB; Status Gelombang dan Kuota; Panduan; Syarat-Ketentuan; Kebijakan Privasi | Informasi publik yang memang diputuskan untuk tersedia tanpa login. Portal sekolah umum di luar SPMB perlu dikonfirmasi. | Core / SPMB |
|  2  | Login                        | Login; Lupa Kata Sandi                                                                                 | Masuk ke sistem atau memulai pemulihan akun.                                                                             | Core        |

### 1.1.11. Halaman Bersama Semua Pengguna

| No. | Nama Halaman | Subpages                         | Isi Halaman                                                                                | Modul Milik |
| :-: | ------------ | -------------------------------- | ------------------------------------------------------------------------------------------ | ----------- |
|  1  | Profil Saya  | Informasi Profil; Keamanan Akun  | Informasi profil dan pengaturan akun pribadi berdasarkan kolom yang boleh diubah pengguna. | Core        |
|  2  | Notifikasi   | Daftar Notifikasi; Status Dibaca | Pemberitahuan lintas modul yang ditujukan kepada pengguna.                                 | Core        |

Catatan:

- Seorang pengguna dapat memiliki lebih dari satu peran. Navigasi yang tampil
  merupakan gabungan halaman yang diizinkan untuk peran dan penugasan tersebut.
- Menu Akademik menjadi tempat pengelolaan kanonis tahun ajaran dan semester.
  Modul lain memilih data yang sama; periode SPMB dan PKL tetap dikelola di
  modul masing-masing.
- Setiap modul adalah satu kelompok navigasi utama; subpages berada di dalam
  kelompok tersebut. Pendaftar, Daftar Ulang, dan Keuangan, misalnya, merupakan
  subpages SPMB, bukan modul terpisah.
- Pengaturan data khusus modul tetap berada pada modul pemiliknya; tidak semua
  referensi harus dikumpulkan dalam satu menu Data Master.
- Kehadiran siswa saat pembelajaran berada di Akademik, sedangkan presensi
  harian/izin dan pelanggaran berada di Kesiswaan.
- Daftar ini adalah rancangan berdasarkan fitur aplikasi lama dan struktur
  database. Beberapa halaman dan pembagian izin, khususnya untuk Staff dan
  halaman publik, masih perlu dikonfirmasi sebelum implementasi.

## 1.2. Daftar Komponen

Komponen Blade adalah elemen UI yang dapat digunakan ulang dengan data/slot dan
perilaku yang konsisten. Nama berikut adalah rancangan; implementasikan bertahap
ketika pola tersebut benar-benar dipakai ulang.

| Nama Komponen          | Tanggung Jawab                                                                                | Penggunaan                                              |
| ---------------------- | --------------------------------------------------------------------------------------------- | ------------------------------------------------------- |
| `ui.button`            | Tombol aksi utama, sekunder, tautan, dan aksi berbahaya dengan ukuran serta status konsisten. | Formulir dan toolbar di seluruh modul                   |
| `ui.form-field`        | Label, kontrol input, petunjuk, indikator wajib, dan pesan validasi.                          | Formulir Core dan seluruh modul                         |
| `ui.status-badge`      | Menampilkan status dengan label dan warna yang konsisten.                                     | Pendaftar, pembayaran, presensi, PKL, dan ujian         |
| `ui.alert`             | Pesan kontekstual yang menetap di halaman, seperti peringatan, informasi, sukses, atau error. | Formulir dan halaman proses                             |
| `ui.toast`             | Umpan balik singkat setelah aksi; berbeda dari notifikasi tersimpan.                          | Aksi simpan, ubah, atau hapus                           |
| `ui.data-table`        | Pola tabel untuk header, baris, aksi, dan tampilan responsif.                                 | Daftar data semua modul                                 |
| `ui.empty-state`       | Tampilan ketika data atau hasil pencarian kosong, beserta aksi lanjutan bila ada.             | Tabel, daftar, dan panel                                |
| `ui.confirm-dialog`    | Konfirmasi aksi penting atau destruktif sebelum diproses.                                     | Hapus data, refund, perubahan status, dan proses massal |
| `ui.stat-card`         | Kartu ringkasan metrik dashboard.                                                             | Beranda peran dan ringkasan modul                       |
| `ui.file-upload`       | Pemilihan berkas, nama/jenis berkas, status unggah, dan pesan validasi.                       | Berkas SPMB, tugas, dan jurnal PKL                      |
| `ui.notification-item` | Ringkasan notifikasi tersimpan, status dibaca, waktu, dan tautan tujuan.                      | Menu lonceng dan halaman Notifikasi                     |

Komponen tidak perlu dibuat sekaligus. Gunakan komponen setelah pola UI dipakai
ulang, dan jaga aturan bisnis/otorisasi tetap berada di backend, bukan di dalam
komponen tampilan.

## 1.3. Daftar Partial

Partial Blade adalah fragmen template untuk menyusun bagian halaman atau layout.
Partial dapat menggunakan komponen UI, tetapi tidak menggantikan validasi,
otorisasi, atau proses bisnis.

| Nama Partial                 | Tanggung Jawab                                                                                         | Digunakan Pada                        |
| ---------------------------- | ------------------------------------------------------------------------------------------------------ | ------------------------------------- |
| `partials.app-header`        | Header aplikasi setelah login: identitas aplikasi, pencarian bila tersedia, notifikasi, dan menu akun. | Layout aplikasi                       |
|                              | Navigasi modul dan halaman yang telah disaring sesuai peran/izin pengguna.                             | Layout aplikasi                       |
| `partials.public-header`     | Navigasi untuk halaman publik dan informasi SPMB.                                                      | Layout publik                         |
| `partials.public-footer`     | Informasi kontak, tautan kebijakan, dan informasi umum yang disetujui untuk publik.                    | Layout publik                         |
| `partials.breadcrumbs`       | Menunjukkan posisi halaman dalam hierarki navigasi.                                                    | Halaman modul                         |
| `partials.page-header`       | Judul halaman, keterangan singkat, dan area aksi utama.                                                | Halaman daftar, detail, dan dashboard |
| `partials.flash-messages`    | Menampilkan pesan sekali pakai dari hasil aksi atau validasi server.                                   | Layout setelah login dan formulir     |
| `partials.notification-menu` | Pratinjau notifikasi terbaru dan tautan ke daftar Notifikasi.                                          | Header aplikasi                       |
| `partials.user-menu`         | Menu akun, Profil Saya, pengaturan akun, dan logout.                                                   | Header aplikasi                       |

Layout penuh seperti `layouts.app` atau `layouts.guest` sebaiknya tetap dibedakan
dari partial: layout menyediakan kerangka halaman, sedangkan partial menyusun
bagian di dalamnya. Nama dan lokasi file di atas adalah usulan mengikuti struktur
folder `resources/views` yang sudah tersedia.

## 1.4. Daftar Error

Tidak semua error membutuhkan halaman tersendiri. Error akses atau gangguan
layanan dapat memakai halaman error; kesalahan input dan kegagalan aksi lebih
baik dijelaskan pada bagian halaman yang sedang digunakan.

### 1.4.1. Halaman Error

| Kondisi                                | Perilaku/Tampilan                                                                                              | Pesan atau Tindakan                                                                  |
| -------------------------------------- | -------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| 401 — Belum login                      | Arahkan ke halaman login atau tampilkan halaman autentikasi sesuai alur.                                       | Jelaskan bahwa pengguna perlu login untuk melanjutkan.                               |
| 403 — Tidak memiliki akses             | Tampilkan halaman akses ditolak tanpa membocorkan detail data yang dilindungi.                                 | Beri tautan kembali ke Beranda atau arahan menghubungi admin.                        |
| 404 — Halaman/data tidak ditemukan     | Tampilkan halaman tidak ditemukan; jangan tampilkan data yang sudah dihapus atau tidak tersedia bagi pengguna. | Beri tautan ke Beranda atau halaman sebelumnya.                                      |
| 419 — Sesi/token kedaluwarsa           | Beri tahu pengguna bahwa sesi berakhir dan minta mereka memuat ulang atau login kembali.                       | Peringatkan bahwa perubahan yang belum disimpan mungkin perlu diulang.               |
| 429 — Terlalu banyak permintaan        | Tampilkan pemberitahuan pembatasan sementara dan waktu tunggu bila tersedia.                                   | Minta pengguna menunggu sebelum mencoba lagi.                                        |
| 500 — Gangguan tak terduga             | Tampilkan pesan umum; jangan tampilkan stack trace, query, atau detail teknis.                                 | Sarankan mencoba kembali atau menghubungi admin; catat rincian teknis di log server. |
| 503 — Layanan sementara tidak tersedia | Tampilkan halaman layanan tidak tersedia atau pemeliharaan.                                                    | Minta pengguna mencoba kembali nanti.                                                |
| Koneksi/timeout                        | Tampilkan status gagal memuat atau mengirim data tanpa menghapus input yang masih tersedia.                    | Sediakan tindakan coba lagi jika aman dilakukan.                                     |

### 1.4.2. Error di Dalam Halaman

| Kondisi                                    | Penempatan Pesan                                                                          | Penanganan                                                                                       |
| ------------------------------------------ | ----------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| Validasi formulir (422)                    | Di dekat field yang bermasalah, dengan ringkasan di bagian atas bila error banyak.        | Pertahankan input yang valid dan jelaskan cara memperbaiki field.                                |
| Aksi gagal disimpan/diproses               | Alert pada halaman atau toast; gunakan pesan yang tetap terlihat untuk kegagalan penting. | Jelaskan bahwa aksi gagal dan langkah aman berikutnya; jangan menampilkan status berhasil palsu. |
| Berkas tidak valid/gagal diunggah          | Di area unggah dan pada berkas terkait.                                                   | Jelaskan jenis/ukuran yang diterima atau bahwa unggah gagal; izinkan mencoba kembali.            |
| Data berubah atau status tidak lagi sesuai | Pada halaman detail/formulir yang sedang dibuka.                                          | Minta pengguna memuat ulang dan meninjau perubahan terbaru sebelum mengulang aksi.               |

Pesan untuk pengguna menggunakan bahasa yang jelas dan tidak menyalahkan pengguna.
Detail teknis disimpan di log aplikasi, bukan ditampilkan di halaman. Keadaan kosong
(misalnya belum ada data) bukan error; gunakan komponen empty state untuk itu.
