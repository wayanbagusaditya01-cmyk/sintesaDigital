# Inventaris Fitur dan Halaman

Dokumen ini merangkum fitur dari lima aplikasi lama sebagai dasar perancangan
antarmuka SintesaDigital. Inventaris ini membantu menentukan kelompok navigasi,
halaman, dan pola komponen yang perlu dirancang sebelum implementasi frontend.

## Status dan Batasan

- Inventaris disusun dari route aplikasi lama dan dokumen audit database lintas
  modul.
- Ini adalah bahan perancangan, bukan spesifikasi final atau konfirmasi bahwa
  seluruh fitur akan dipindahkan.
- Repository gabungan saat ini masih berupa fondasi: route web utama hanya
  menampilkan halaman `welcome`; halaman modul terpadu belum diimplementasikan.
- Nama peran di bawah mengikuti aplikasi lama untuk memudahkan pemetaan. Model
  peran dan hak akses final perlu disepakati untuk aplikasi gabungan.
- Aksi seperti tambah, ubah, hapus, verifikasi, dan ekspor umumnya merupakan
  bagian dari halaman daftar atau detail, bukan halaman navigasi tersendiri.

## Prinsip Penyusunan Antarmuka

1. Gunakan satu kerangka aplikasi bersama: navigasi, header, pencarian,
   notifikasi, profil, dan konteks tahun ajaran/semester.
2. Tampilkan menu serta ringkasan berdasarkan peran dan hak akses pengguna.
3. Pertahankan alur bisnis khusus tiap modul; jangan menyatukan proses yang hanya
   mirip secara visual tetapi berbeda makna.
4. Gunakan komponen dan pola yang konsisten, khususnya tabel, formulir, filter,
   status, dialog konfirmasi, dan notifikasi.
5. Jaga informasi sensitif—terutama konseling dan data siswa—agar hanya
   ditampilkan kepada peran yang berwenang.

## Inventaris Fitur per Modul

### Core — Layanan Bersama

**Fitur**

- Autentikasi, logout, pemulihan kata sandi, profil, dan pengaturan kata sandi.
- Dashboard sesuai peran.
- Identitas orang, akun, dan hak akses.
- Data siswa, guru, wali, kelas, enrollment, mata pelajaran, tahun ajaran,
  semester, dan ruangan.
- Pengaturan sekolah.
- Notifikasi, file/lampiran, dan log aktivitas lintas modul.

**Kelompok halaman**

- Login, pemulihan kata sandi, dan pengaturan akses.
- Beranda.
- Daftar serta formulir data master.
- Pengelolaan akun dan hak akses.
- Profil dan pengaturan sekolah.
- Notifikasi dan log aktivitas.

### Admission — SPMB

**Pengunjung dan calon siswa**

- Informasi penerimaan, status gelombang, status kuota, syarat, panduan,
  syarat-ketentuan, dan kebijakan privasi.
- Registrasi akun dan formulir pendaftaran bertahap.
- Status pendaftaran dan status verifikasi berkas.
- Revisi/unggah berkas serta kartu pendaftaran.
- Pengaturan kata sandi akun calon siswa.

**Admin/panitia**

- Dashboard dan daftar/detail pendaftar.
- Pemeriksaan dan verifikasi data serta berkas.
- Pengelolaan gelombang, jurusan, dan kuota.
- Daftar ulang.
- Pembayaran, rincian biaya, kuitansi, refund, serta pengelolaan diskon.
- Pengaturan identitas/logo sekolah dan log aktivitas.

**Kelompok halaman**

- Portal informasi penerimaan.
- Registrasi dan wizard pendaftaran.
- Status pendaftaran/kartu calon siswa.
- Dashboard panitia.
- Daftar pendaftar dan detail verifikasi.
- Kuota dan konfigurasi penerimaan.
- Daftar ulang dan keuangan.
- Log aktivitas dan pengaturan.

### Exam — Ujian Online

**Admin**

- Dashboard dan data master sekolah.
- Bank soal dan paket soal.
- Jadwal ujian, kelas peserta, ruang, serta penempatan peserta.
- Kartu ujian dan penugasan pengawas.
- Permintaan akses, pengguna, kenaikan kelas, dan rekapitulasi.

**Guru**

- Dashboard.
- Bank/paket soal dan jadwal ujian.
- Pemantauan sesi ujian.
- Penilaian jawaban esai.
- Penanganan permintaan akses.
- Rekap dan ekspor nilai.

**Siswa**

- Dashboard dan daftar ujian.
- Halaman pengerjaan ujian.
- Status pengerjaan, penanda soal ragu, serta hasil ujian.
- Permintaan pemulihan akses saat akses diblokir.
- Riwayat hasil dan profil.

**Kelompok halaman**

- Dashboard peran.
- Bank soal dan editor soal.
- Daftar/detail paket soal.
- Daftar dan formulir jadwal ujian.
- Detail peserta/ruangan/pengawas.
- Pemantauan dan permintaan akses.
- Penilaian dan rekap hasil.
- Ruang pengerjaan ujian siswa.

### Internship — PKL

**Koordinator**

- Dashboard.
- Data siswa, tempat PKL, pembimbing, periode, dan penempatan.

**Siswa**

- Dashboard dan informasi penempatan.
- Informasi tempat serta pembimbing.
- Absensi masuk/pulang dan pengajuan izin.
- Jurnal kegiatan dan lampiran.
- Nilai, profil, serta notifikasi.

**Pembimbing**

- Dashboard dan daftar siswa/penempatan.
- Tinjauan absensi dan jurnal.
- Persetujuan atau permintaan revisi jurnal.
- Penilaian siswa.
- Jadwal kerja dan hari libur.
- Profil.

**Admin**

- Dashboard, akun, hak akses, master data, laporan, dan log aktivitas.

**Kelompok halaman**

- Dashboard peran.
- Daftar dan formulir periode/tempat/pembimbing/penempatan.
- Portal siswa: absensi, jurnal, nilai, dan informasi penempatan.
- Portal pembimbing: siswa, jurnal, absensi, penilaian, dan jadwal.
- Laporan serta pengaturan.

### StudentAffairs — Kesiswaan

**Siswa**

- Dashboard dan pengumuman.
- Presensi/scan kartu melalui portal siswa atau mode kios, izin, dan riwayat.
- Informasi mata pelajaran serta pengumpulan tugas.
- Pengajuan konseling dan informasi tindak lanjut pelanggaran.
- Profil dan pengaturan PIN scan.

**Guru**

- Dashboard dan profil.
- Rekap presensi siswa serta penanganan pengajuan izin sesuai kewenangan.
- Jurnal mengajar.
- Pengelolaan tugas, pengumpulan, dan tinjauan hasil.
- Pencatatan pelanggaran jika diizinkan.

**Guru BK**

- Dashboard dan daftar siswa.
- Pengelolaan pelanggaran, tindak lanjut, dan konseling.
- Verifikasi izin serta rekap presensi.

**Admin**

- Dashboard.
- Data siswa, guru, kelas, akun, jenis pelanggaran, jadwal/penugasan, dan absensi.
- Pengaturan presensi.
- Pengumuman, profil, dan riwayat perubahan.

**Pengunjung**

- Landing page dan informasi/credits aplikasi jika tetap dipertahankan.
- Login dan pemulihan kata sandi.

**Kelompok halaman**

- Dashboard peran dan pengumuman.
- Presensi/scan dan riwayat.
- Daftar siswa/guru/kelas/akun.
- Izin, pelanggaran, konseling, dan tindak lanjut.
- Tugas, pengumpulan, dan jurnal mengajar.
- Pengaturan presensi dan audit perubahan.

**Status integrasi pada SintesaDigital**

- Siswa: ringkasan, presensi GPS dengan foto bukti, riwayat, pengajuan izin,
  jadwal pelajaran, tugas/pengumpulan, konseling, tanggapan pembinaan,
  pengumuman, ekstrakurikuler, dan prestasi.
- Guru: ringkasan kelas, rekap presensi, jurnal mengajar, penerbitan tugas,
  penilaian pengumpulan, dan pelaporan pelanggaran dalam kelas yang ditugaskan.
- Konselor: ringkasan, verifikasi izin, tindak lanjut pelanggaran, serta sesi
  konseling rahasia yang dibatasi ke konselor terkait.
- Admin: dashboard Kesiswaan, pengaturan presensi, serta data operasional pada
  halaman modul dan pengelolaan data umum yang sudah tersedia.
- Mode kios/scan kartu, PIN scan siswa, dan beberapa halaman operasional lama
  yang bergantung pada autentikasi sesi non-akun belum dipindahkan; alur presensi
  yang tersedia saat ini menggunakan akun siswa, GPS, dan foto bukti.

### Academic — Akademik

**Admin**

- Dashboard/status sekolah.
- Jadwal piket dan pengelolaan guru piket pengganti.
- Rekap siswa, guru, dan jurnal; termasuk pratinjau dan ekspor.

**Guru**

- Dashboard dan jadwal mengajar.
- Absensi siswa.
- Jurnal mengajar.
- Rekap absensi dan ekspor.

**Siswa**

- Dashboard.
- Jadwal pelajaran.
- Status guru.

**Pengunjung**

- Landing page, informasi program, profil guru, dan login jika situs informasi
  lama tetap menjadi bagian dari cakupan.

**Kelompok halaman**

- Dashboard peran.
- Jadwal pelajaran siswa/guru.
- Absensi dan jurnal.
- Piket dan penugasan pengganti.
- Rekap serta ekspor.

## Pola Halaman yang Dapat Digunakan Ulang

| Pola | Penggunaan |
|---|---|
| Dashboard | Ringkasan, aktivitas terbaru, tugas yang perlu ditindaklanjuti |
| Daftar data | Tabel, pencarian, filter, pagination, aksi terpilih |
| Detail data | Informasi utama, status, riwayat, lampiran, dan aksi |
| Formulir | Tambah/ubah data dengan validasi dan umpan balik |
| Wizard | Pendaftaran SPMB bertahap |
| Tinjauan/verifikasi | Pemeriksaan berkas, jurnal, izin, dan permintaan akses |
| Rekap/laporan | Filter periode, ringkasan, pratinjau, cetak/ekspor |
| Alur berstatus | Badge status, timeline, tindakan berikutnya, dan konfirmasi |
| Pengalaman khusus | Ruang ujian, scan kartu, absensi berbasis lokasi |

Setiap pola perlu memiliki keadaan kosong, memuat, berhasil, gagal, dan tidak
memiliki akses jika sesuai dengan alurnya.

## Prioritas Draft Wireframe

Untuk draft awal, rancang layar yang menguji kerangka bersama dan alur paling
representatif terlebih dahulu:

1. Login.
2. Beranda admin terpadu.
3. Beranda guru dan siswa.
4. Daftar master siswa beserta contoh formulir/detail.
5. Daftar dan detail pendaftar SPMB dengan status verifikasi.
6. Jadwal ujian dan alur penilaian.
7. Halaman pengerjaan ujian siswa.
8. Penempatan PKL dan jurnal kegiatan.
9. Presensi serta penanganan kesiswaan.
10. Jadwal dan rekap akademik.

Daftar tersebut adalah prioritas desain, bukan jumlah halaman final. Sebagian
fitur dapat berupa tab atau panel pada satu halaman, bergantung pada alur dan
hasil pemetaan hak akses.

## Hal yang Belum Dipastikan

- Struktur peran dan permission tunggal untuk seluruh aplikasi.
- Apakah portal informasi SPMB menjadi bagian dari aplikasi terpadu atau situs
  publik terpisah.
- Cakupan nilai akademik dan rapor. Audit source Akademik lama belum menemukan
  bukti fitur/struktur rapor yang lengkap; jangan diasumsikan masuk ruang lingkup.
- Perbedaan tampilan atau tindakan untuk admin, panitia, koordinator,
  pembimbing sekolah/industri, guru, guru BK, siswa, dan wali.
- Kebijakan akses data sensitif serta masa retensi datanya.
- Fitur lama mana yang akan dipertahankan, disederhanakan, atau dihentikan.

## Sumber Pemetaan

Route aplikasi lama yang diperiksa:

- Ujian Online: `C:\laragon\www\Ujian-Online-OB\routes\web.php`
- SPMB: `C:\laragon\www\SPMB\routes\web.php`
- PKL: `C:\laragon\www\SiPKL\routes\web.php`
- Kesiswaan: `C:\laragon\www\Kesiswaan\routes\web.php`
- Akademik: `C:\laragon\www\akademik\routes\web.php`

Dokumen pendukung dalam repository ini:

- [Audit kebutuhan lintas modul](./audit_kesesuaian_database_lintas_modul.md)
- [Audit kebutuhan Ujian Online](./audit_kesesuaian_database_ujian_online.md)
- [Development Guideline](./Development%20Guideline.md)
