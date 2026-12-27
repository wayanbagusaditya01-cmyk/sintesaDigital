# Audit Kesesuaian Database Lintas Modul

## A. Ringkasan Eksekutif

Audit ini membandingkan source code asli lima modul dengan migration database utama:

- Ujian Online: `C:/laragon/www/Ujian-Online-OB`
- SPMB: `C:/laragon/www/SPMB`
- SIPKL/PKL: `C:/laragon/www/SiPKL`
- Kesiswaan: `C:/laragon/www/Kesiswaan`
- Akademik/Jaliwir: `C:/laragon/www/akademik`
- Database target: `C:/laragon/www/Ujian-Online-OB - Copy (2)/database/migrations 2`

Status keseluruhan saat ini: **LULUS DENGAN CATATAN**.

Database target sudah menyediakan fondasi identitas, master akademik, akun, periode,
berkas, notifikasi, dan domain transaksi untuk sebagian besar modul. Namun, database
belum siap dinyatakan sebagai database produksi terpadu sebelum:

1. Identitas Core menggunakan jalur relasi yang konsisten dan tidak menghasilkan duplikasi.
2. Jalur siswa standar disepakati untuk seluruh transaksi.
3. Constraint unik modul divalidasi pada MySQL atau PostgreSQL.
4. Database sumber kelima aplikasi diperiksa dan dipetakan secara aktual.
5. Data dan migration nyata dari source lama tidak dicampur ke database utama.

## Struktur Database Reorganisasi

Migration pada `database/migrations` tersusun menjadi 20 file fungsional:

- 000000: konfigurasi sekolah.
- 000001: identitas, akun, dan RBAC.
- 000002: profil individu, termasuk siswa, guru, staf, administrator, dan wali.
- 000003: master akademik, enrollment, dan penugasan.
- 000004: layanan bersama lintas modul.
- 000005: cache dan queue runtime.
- 000006–000009: domain Ujian.
- 000010–000011: domain SPMB.
- 000012–000015: domain Kesiswaan.
- 000016–000017: domain PKL.
- 000018–000019: domain Akademik.

## Penyatuan Tabel Lintas Modul

Tabel yang disatukan:

- `people`, `users`, dan profil khusus menjadi sumber identitas Core.
- `academic_years`, `semesters`, `classes`, `student_enrollments`, dan `subjects`
  menjadi master akademik Core.
- `guardians` dan `student_guardians` dipakai lintas modul.
- `rooms` menjadi master ruang fisik bersama.
- `notifications` menjadi pesan pribadi per pengguna.
- `activity_logs` menjadi audit lintas modul.
- `file_assets` menjadi metadata lampiran lintas modul.
- Jurnal mengajar hanya disimpan pada `academic_teaching_journals`.
- Pengumuman dipertahankan terpisah dari notifikasi karena bersifat siaran.

Tabel yang sengaja tidak digabung:

- Absensi Kesiswaan, Akademik, dan PKL memiliki konteks transaksi berbeda.
- Jadwal Ujian dan jadwal pembelajaran memiliki periode dan aturan berbeda.
- Periode SPMB, PKL, dan akademik tidak disamakan.
- Nilai Ujian, nilai PKL, tugas, dan rapor memiliki pemilik proses berbeda.

## Struktur Reorganisasi Migration

Migration pada `database/migrations 2` disusun ulang dari 27 file menjadi
20 file fungsional dengan urutan 000000–000019:

1. Konfigurasi sekolah.
2. Identitas, akun, dan RBAC.
3. Profil individu dan wali.
4. Master akademik, enrollment, dan penugasan.
5. Layanan bersama lintas modul.
6. Infrastruktur runtime Laravel.
7. Bank soal Ujian.
8. Jadwal Ujian.
9. Pengerjaan Ujian.
10. Pengawasan dan audit Ujian.
11. Pendaftaran SPMB.
12. Keuangan SPMB.
13–16. Transaksi Kesiswaan.
17–18. Domain PKL.
19–20. Domain Akademik.
21. Mapping identitas lama lintas proyek.

## B. Ruang Lingkup dan Metode

Audit source code memeriksa:

- Route dan controller yang memulai proses.
- Model dan relationship.
- Migration database source.
- Query Builder dan transaksi database.
- Validasi, status, constraint, dan proses riwayat.
- Dokumen dan migration database target.

Database target menjadi acuan utama. Source code lama digunakan untuk memahami
kebutuhan bisnis, bukan untuk menyalin semua tabel lama.

## C. Hasil Code Tracing

### C.1. Ujian Online

Fitur utama yang ditelusuri:

- Autentikasi, profil, dan peran pengguna.
- Master siswa, guru, kelas, mata pelajaran, dan tahun ajaran.
- Bank soal, paket soal, opsi jawaban, jadwal, ruang, dan peserta.
- Sesi pengerjaan, jawaban, penilaian, snapshot soal, dan penanda ragu.
- Pelanggaran fokus, pemulihan akses, permintaan akses, dan pengawasan.
- Ujian susulan, rekapan nilai, dan ekspor.

Referensi utama:

- Route: [routes/web.php](../../Ujian-Online-OB/routes/web.php)
- Jadwal: [JadwalUjianController.php](../../Ujian-Online-OB/app/Http/Controllers/Admin/JadwalUjianController.php)
- Pelaksanaan siswa: [SiswaController.php](../../Ujian-Online-OB/app/Http/Controllers/Siswa/SiswaController.php)
- Penilaian: [PenilaianController.php](../../Ujian-Online-OB/app/Http/Controllers/Guru/PenilaianController.php)
- Finalisasi sesi: [FinalisasiSesiUjian.php](../../Ujian-Online-OB/app/Services/FinalisasiSesiUjian.php)
- Perhitungan nilai: [PerhitunganNilaiUjian.php](../../Ujian-Online-OB/app/Services/PerhitunganNilaiUjian.php)

Temuan:

- Sesi lama terhubung langsung ke `id_siswa`.
- Kelas histori menggunakan `kelas_siswa` dengan ID pengguna dan ID siswa.
- Jadwal memiliki kelas, bidang, tahun ajaran, susulan, ruang, dan status pelaksanaan.
- Finalisasi menyimpan jawaban, menghitung bobot, dan menilai esai secara terpisah.
- Snapshot soal diperlukan agar perubahan bank soal tidak mengubah attempt lama.
- Target sudah menyediakan domain Ujian yang menyimpan snapshot soal dan jawaban.

### C.2. SPMB

Fitur utama yang ditelusuri:

- Registrasi calon siswa.
- Gelombang, jalur, jurusan, kuota, dan pilihannya.
- Berkas persyaratan dan verifikasi panitia.
- Pembayaran, rincian komponen, refund, dan daftar ulang.
- Log aktivitas admin.
- Pengaturan sekolah dan panitia.

Referensi utama:

- Route: [routes/web.php](../../SPMB/routes/web.php)
- Pendaftaran: [PendaftaranController.php](../../SPMB/app/Http/Controllers/PendaftaranController.php)
- Administrasi: [AdminController.php](../../SPMB/app/Http/Controllers/AdminController.php)
- Keuangan: [KeuanganController.php](../../SPMB/app/Http/Controllers/KeuanganController.php)
- Migration inti: [2026_10_05_000000_create_registration_core_tables.php](../../SPMB/database/migrations/2026_10_05_000000_create_registration_core_tables.php)
- Migration keuangan: [2026_10_27_155200_create_keuangan_tables.php](../../SPMB/database/migrations/2026_10_27_155200_create_keuangan_tables.php)

Temuan:

- Calon siswa belum menjadi siswa resmi sampai proses penerimaan selesai.
- NISN wajib unik pada proses pendaftaran.
- Pendaftaran dapat disimpan sebagai pendaftar dengan status berkas.
- Kuota per jalur dan jurusan dihitung melalui query aplikasi.
- Pembayaran harus mempertahankan kuitansi, alokasi item, refund, dan petugas.
- Log aktivitas dapat memakai layanan Core setelah entitas transaksi tetap dipisahkan.
- Jurusan SPMB dapat dipetakan ke `departments`; kuota harus berada pada program/gelombang domain SPMB.

### C.3. SIPKL/PKL

Fitur utama yang ditelusuri:

- Periode PKL.
- Tempat PKL, jadwal kerja, dan hari libur.
- Pembimbing sekolah dan industri.
- Penempatan siswa lintas periode.
- Absensi dengan GPS.
- Jurnal kegiatan dan lampiran.
- Review jurnal.
- Rubrik nilai dan penerbitan nilai.
- Notifikasi dan log aktivitas.

Referensi utama:

- Route: [routes/web.php](../../SiPKL/routes/web.php)
- Penempatan: [Placement.php](../../SiPKL/app/Models/Placement.php)
- Absensi: [AttendanceController.php](../../SiPKL/app/Http/Controllers/Student/AttendanceController.php)
- Jurnal: [JournalController.php](../../SiPKL/app/Http/Controllers/Student/JournalController.php)
- Penilaian: [MentorGradeController.php](../../SiPKL/app/Http/Controllers/Mentor/MentorGradeController.php)
- Migration: [database/migrations](../../SiPKL/database/migrations)

Temuan:

- Source lama memiliki unique tunggal pada penempatan siswa.
- Absensi, jurnal, dan nilai lama masih berhubungan langsung ke siswa atau mentor.
- Struktur terbaru sudah menambah placement sebagai konteks transaksi target.
- Pembimbing industri tidak harus memiliki akun.
- Pembimbing sekolah dapat terhubung ke `teacher_profiles`.
- Penilaian memiliki skor akhir dan detail rubrik berbasis jenis pembimbing.
- Target menyimpan jurnal review sebagai riwayat terpisah.

### C.4. Kesiswaan

Fitur utama yang ditelusuri:

- Profil siswa dan akun.
- Absensi, izin, dan presensi.
- Konseling.
- Pelanggaran, poin, bukti, dan tindak lanjut.
- Ekstrakurikuler, keanggotaan, dan prestasi.
- Jadwal pelajaran dan tugas.
- Pengumpulan tugas dan penilaian.
- Jurnal mengajar.
- Piket dan pengumuman.

Referensi utama:

- Route: [routes/web.php](../../Kesiswaan/routes/web.php)
- Profil siswa: [Siswa.php](../../Kesiswaan/app/Models/Siswa.php)
- Pelanggaran: [PelanggaranSiswa.php](../../Kesiswaan/app/Models/PelanggaranSiswa.php)
- Absensi: [Absensi.php](../../Kesiswaan/app/Models/Absensi.php)
- Jadwal pelajaran: [JadwalPelajaran.php](../../Kesiswaan/app/Models/JadwalPelajaran.php)
- Jurnal mengajar: [JurnalMengajar.php](../../Kesiswaan/app/Models/JurnalMengajar.php)
- Migration: [database/migrations](../../Kesiswaan/database/migrations)

Temuan:

- Identitas siswa dan guru memiliki tabel duplikat lama.
- Kesiswaan menyimpan kelas dan tahun ajaran sebagai teks pada beberapa tabel.
- Poin pelanggaran adalah transaksi historis dengan snapshot poin sebelum dan sesudah.
- Konseling sensitif harus dipisahkan dari pelanggaran.
- Absensi harian Kesiswaan berbeda dari absensi pembelajaran dan PKL.
- Jurnal mengajar pernah memiliki duplikasi dengan tabel Akademik dan sudah dihapus pada Koreksi Fondasi.

### C.5. Akademik/Jaliwir

Fitur utama yang ditelusuri:

- Master guru, siswa tingkat X/XI/XII, dan mata pelajaran.
- Jadwal guru dan jadwal siswa.
- Absensi guru dan siswa.
- Jurnal mengajar.
- Guru piket dan piket pengganti.
- Rekap siswa, guru, dan jurnal.

Referensi utama:

- Route: [routes/web.php](../../akademik/routes/web.php)
- Guru: [Guru.php](../../akademik/app/Models/Guru.php)
- Jadwal: [Jadwal.php](../../akademik/app/Models/Jadwal.php)
- Jurnal: [Jurnal.php](../../akademik/app/Models/Jurnal.php)
- Controller guru: [GuruController.php](../../akademik/app/Http/Controllers/GuruController.php)
- Migration Jaliwir: [migrations](../../Downloads/migrations%20jaliwir/migrations)

Temuan:

- Jaliwir membagi siswa menjadi tiga tabel berdasarkan tingkat.
- Jadwal guru dan jadwal murid merupakan representasi jadwal berbasis teks.
- Tidak ditemukan bukti migration nilai akademik, komponen nilai, atau rapor yang lengkap.
- Jurnal mengajar dapat dipetakan ke domain Akademik, bukan Kesiswaan.
- Piket guru dan pengganti memiliki data jadwal dan tanggal yang nyata.

## D. Inventarisasi Kebutuhan

| Modul | Identitas/Master | Transaksi Utama | Histori dan Audit | Status |
|---|---|---|---|---|
| Ujian | Siswa, guru, kelas, mata pelajaran, ruang | Jadwal, soal, attempt, jawaban, nilai, susulan | Snapshot soal, pelanggaran, aktivitas, nilai manual | Cukup |
| SPMB | Calon siswa, wali, jurusan, jalur, gelombang | Pendaftaran, verifikasi, dokumen, pembayaran | Status berkas, kuitansi, refund, daftar ulang | Cukup |
| PKL | Siswa, guru, tempat, periode | Penempatan, absensi, jurnal, review, nilai | Perubahan penempatan, periode, review | Cukup |
| Kesiswaan | Siswa, guru, kelas, wali | Absensi, izin, konseling, pelanggaran, prestasi | Poin, tindak lanjut, bukti, histori enrollment | Cukup |
| Akademik | Siswa, guru, kelas, mata pelajaran | Jadwal, absensi pembelajaran, jurnal, piket | Enrollment, periode, replacement | Cukup sebagian |

## E. Matriks Pemetaan Database

| ID | Kebutuhan | Struktur Lama | Struktur Utama | Keputusan | Alasan |
|---|---|---|---|---|---|
| TM-001 | Identitas siswa | `siswa`, `students`, `tb_murid_*`, `calon_siswa` | `people`, `users`, `student_profiles`, `student_enrollments` | Adaptasi source code | Tidak boleh membuat duplikat identitas lintas modul. |
| TM-002 | Identitas guru | `guru`, `tb_guru`, `mentors` | `teacher_profiles`, `people`, `users` | Adaptasi source code | Pembina industri dapat tidak memiliki akun. |
| TM-003 | Wali | Data orang tua SPMB, wali Jaliwir/Kesiswaan | `guardians`, `student_guardians` | Gunakan dengan penyesuaian | Butuh snapshot SPMB dan relasi wali Jaliwir/Kesiswaan. |
| TM-004 | Jurusan | `jurusan`, `major`, `bidang` | `departments`, `subjects` | Gunakan penyesuaian semantik | Jurusan, mata pelajaran, dan bidang tidak harus disatukan. |
| TM-005 | Kelas dan enrollment | `kelas`, `kelas_siswa`, tabel murid tingkat | `classes`, `student_enrollments` | Gunakan langsung | Menjadi satu jalur histori akademik. |
| TM-006 | Tahun ajaran | Beberapa tabel dan string | `academic_years`, `semesters` | Gunakan langsung | Periode SPMB dan PKL tetap terpisah. |
| TM-007 | Pendaftaran siswa | `pendaftaran`, `calon_siswa` | `admission_applicants`, `admission_applications`, `admission_periods` | Domain modul | Tetap menjadi tanggung jawab SPMB. |
| TM-008 | Ujian | `jadwal_ujian`, `sesi_ujian`, `jawaban_murid` | `exam_schedules`, `exam_attempts`, `exam_answers` | Domain modul | Snapshot dan audit ujian dipertahankan. |
| TM-009 | PKL | `placements`, `attendances`, `journal_entries`, `pkl_grades` | `pkl_*` | Domain modul | Butuh placement sebagai konteks semua transaksi turunannya. |
| TM-010 | Absensi Kesiswaan | `absensi`, `presensi` | `student_attendance_records` | Domain modul | Terpisah dari absensi pembelajaran dan PKL. |
| TM-011 | Pelanggaran dan konseling | `pelanggaran_siswa`, `konseling` | `student_violations`, `counseling_sessions` | Domain modul | Datanya sensitif dan tidak boleh digabung. |
| TM-012 | Tugas dan pengumpulan | `tugas`, `pengumpulan_tugas` | `student_assignments`, `student_assignment_submissions` | Domain modul | Butuh relasi siswa, guru, mata pelajaran, dan kelas. |
| TM-013 | Jadwal Akademik | `tb_mapel_guru`, `tb_mapel_murid` | `academic_schedules`, `teaching_assignments` | Gunakan penyesuaian | Master jadwal harus menggunakan referensi Core. |
| TM-014 | Jurnal mengajar | `jurnal_mengajar`, `tb_jurnal` | `academic_teaching_journals` | Domain Akademik | Duplikasi jurnal Kesiswaan sudah dihapus. |
| TM-015 | Nilai akademik/rapor | Belum terbukti dalam Jaliwir | Belum tersedia | Membutuhkan keputusan tim | Tidak dibuat spekulatif. |
| TM-016 | Ruang fisik | `ruangan`, teks ruang Jaliwir | `rooms` | Digabung | Ruangan dapat dipakai Ujian, Akademik, dan modul lain. |
| TM-017 | Log aktivitas Ujian dan lintas modul | `exam_activity_logs`, `activity_logs` | `activity_logs` | Digabung | Detail attempt disimpan pada subject/metadata. |
| TM-018 | Pengaturan absensi | `student_attendance_settings`, setting sekolah | `school_settings` | Digabung | Mekanisme key-value Core dipakai sebagai setting bersama. |

## F. Analisis Relasi dan Constraint

### F.1. Jalur siswa standar

Jalur identitas yang direkomendasikan:

- Identitas individu: `people`.
- Akun: `users`.
- Profil siswa resmi: `student_profiles`.
- Konteks akademik: `student_enrollment_id`.
- Calon siswa SPMB: `admission_applicants` sampai diterima.

Composite FK siswa/enrollment telah dipasang pada enam tabel Kesiswaan dan satu
absensi Akademik. Hal ini mencegah enrollment milik siswa lain dipakai pada
transaksi tertentu.

### F.2. Constraint Ujian

Constraint penting yang perlu diputuskan:

| Constraint | Tujuan Bisnis | Kondisi yang Diizinkan | Kondisi yang Ditolak | Keputusan |
|---|---|---|---|---|
| `(exam_schedule_id, student_enrollment_id)` | Satu attempt siswa pada satu jadwal | Repeat attempt hanya jika disetujui atau susulan terpisah | Duplikasi attempt reguler tanpa alasan | Membutuhkan konfirmasi tim |
| `(exam_attempt_question_id)` pada jawaban | Satu jawaban per soal dalam attempt | Satu jawaban final | Dua jawaban aktif pada butir sama | Sudah tersedia |
| `(pkl_placement_id, attendance_date)` | Satu absensi per penempatan/tanggal | Absensi pada penempatan berbeda | Duplikasi absensi pada penempatan sama/tanggal sama | Sudah tersedia |
| `(pkl_placement_id, pkl_mentor_id)` | Satu nilai akhir per penempatan/pembimbing | Pembimbing berbeda dapat menilai penempatan | Dua nilai pembimbing yang sama pada penempatan | Sudah tersedia |
| `(student_profile_id, recorded_on)` pada absensi guru | Satu kehadiran guru/tanggal | Satu catatan harian per guru | Duplikasi catatan harian | Sudah tersedia |

### F.3. Penghapusan Data

- Pelanggaran dan izin Kesiswaan tidak boleh menghapus profil siswa secara otomatis.
- Penempatan PKL tidak boleh menghapus histori absensi, jurnal, dan nilai.
- Jadwal Ujian dapat menghapus attempt turunannya, tetapi master soal tidak boleh
  mengubah snapshot attempt lama.
- SPMB harus memiliki cascade pada verifikasi/dokumen/keuangan yang memang merupakan
  bagian tunggal pendaftaran.

### F.4. Identitas lintas proyek

Database telah menyediakan:

- NIK unik pada `people.national_identity_number`.
- NISN tunggal pada `student_profiles.national_student_number`.

## G. Skenario Pengujian

| ID | Modul | Skenario | Status |
|---|---|---|---|
| MX-001 | Ujian | Jadwal + enrollment + attempt + snapshot soal + jawaban esai | LULUS |
| MX-002 | Ujian | Duplikasi attempt jadwal/enrollment | BELUM DIUJI |
| MX-003 | SPMB | Registrasi, verifikasi, pembayaran, refund | BELUM DIUJI |
| MX-004 | SPMB | Satu siswa diterima dan menjadi student profile | BELUM DIUJI |
| MX-005 | PKL | Perpindahan tempat lintas periode | LULUS di SQLite sebelumnya |
| MX-006 | PKL | Absensi dan jurnal dengan placement yang berbeda | LULUS di SQLite sebelumnya |
| MX-007 | Kesiswaan | Enrollment milik siswa lain ditolak oleh composite FK | LULUS di SQLite sebelumnya |
| MX-008 | Kesiswaan | Konseling terpisah dari pelanggaran | BELUM DIUJI |
| MX-009 | Akademik | Jadwal dan absensi siswa sesuai enrollment | LULUS di SQLite sebelumnya |
| MX-010 | Lintas modul | Siswa yang sama dapat digunakan Ujian, Kesiswaan, PKL, dan Akademik | BELUM DIUJI |

## H. Hasil Pengujian Teknis

- Seluruh migration target pernah dijalankan, di-rollback, dan diterapkan ulang pada
  SQLite database pengujian.
- Migration Koreksi Fondasi lolos penerapan, rollback, dan rerun.
- Uji Ujian pada SQLite berhasil untuk jadwal, enrollment, snapshot soal, jawaban,
  dan skor.
- Uji PKL pada SQLite membuktikan perpindahan tempat dan konteks enrollment.
- Uji Kesiswaan pada SQLite membuktikan composite FK enrollment/siswa.
- Uji Akademik pada SQLite membuktikan absensi guru dan siswa.
- Pengujian MySQL telah dilakukan pada database testing terisolasi:
  seluruh migration berhasil diterapkan, di-rollback, dan diterapkan ulang.
  Ruang bersama, duplikasi attempt Ujian, dan composite student/enrollment
  berhasil diverifikasi.
- PostgreSQL belum diuji.
- Database sumber kelima aplikasi belum diperiksa langsung melalui koneksi database.

Status pengujian:

- Ujian: **LULUS DENGAN CATATAN**
- SPMB: **BELUM DIUJI**
- SIPKL/PKL: **LULUS DENGAN CATATAN**
- Kesiswaan: **LULUS DENGAN CATATAN**
- Akademik/Jaliwir: **LULUS DENGAN CATATAN**

## I. Ketidaksesuaian dan Risiko

### Kritis

- Migrasi, nama index, composite FK, dan tipe kolom telah divalidasi pada MySQL testing.
- Data source kelima aplikasi belum dipetakan ke identitas Core.

### Tinggi

- Jadwal Ujian belum memiliki unique attempt yang pasti.
- Kelas lama Ujian dan Jaliwir dapat menjadi teks yang tidak sinkron.
- RBAC source SPMB, SIPKL, Kesiswaan, dan Jaliwir belum dinormalisasi ke Core.
- Penilaian Akademik dan rapor belum memiliki struktur yang terbukti dari source.

### Sedang

- Koordinat absensi harus disamakan menjadi satu presisi.
- File lama menyimpan path string dan perlu dipetakan ke `file_assets`.
- Tabel log harus dipisahkan sesuai tujuan audit umum dan audit modul.

### Rendah

- Penamaan set status dan enum dapat diselaraskan dengan workflow aplikasi.
- Master ruangan telah dipusatkan pada `rooms`; source code lama tetap membutuhkan
  adaptasi dari nama/ID ruangan lama ke relasi `room_id`.

## J. Rekomendasi Penyesuaian

| Prioritas | Temuan | Rekomendasi | Dampak Modul |
|---|---|---|---|
| Critical | Sumber database asli belum diuji | Periksa schema dan constraint database asli per modul | Semua modul |
| Critical | Dedupe identitas lintas aplikasi | Gunakan NIK/NISN dan relasi identitas Core | Core dan seluruh modul |
| High | Attempt Ujian ganda | Tetapkan unique atau kebijakan repeat/susulan | Ujian |
| High | Jalur enrollment tidak seragam | Gunakan enrollment pada transaksi akademik/historis | Ujian, Kesiswaan, PKL, Akademik |
| High | RBAC lama berbasis teks | Adaptasi source ke roles/permissions Core | Semua modul |
| Medium | Nilai akademik/rapor | Minta data/route/migration aktual sebelum membuat schema | Akademik/Ujian |
| Medium | File lama | Pindahkan referensi ke `file_assets` tanpa memindahkan binary | SPMB, PKL, Kesiswaan |
| Low | Unit koordinat | Samakan presisi GPS di semua tabel absensi | PKL/Kesiswaan |

## K. Dampak terhadap Modul Lain

- Pemindahan identitas ke Core akan memengaruhi seluruh source code lama.
- Composite FK dapat menolak data enrollment yang tidak sinkron.
- Unique attempt Ujian dapat memengaruhi susulan dan repeat exam.
- Pemetaan NISN/NIK harus memperhatikan duplikasi yang sah atau data lama ambigu.
- Jurnal mengajar hanya boleh memiliki satu implementation: domain Akademik.
- Period SPMB, PKL, dan akademik tidak boleh disamakan.
- Konfigurasi cache dan queue sudah menjadi infrastruktur bersama.

## L. Keputusan yang Menunggu Konfirmasi

1. Apakah satu siswa boleh mengikuti satu atau beberapa attempt pada jadwal yang sama.
2. Apakah siswa resmi harus menggunakan satu jalur NISN tunggal lintas semua modul.
3. Bagaimana treatment nilai akademik atau rapor pada Jaliwir.
4. Apakah pembimbing sekolah/industri perlu tambahan person identity atau cukup assignment.
5. Apakah file lama harus dipindahkan saat integrasi atau cukup dipetakan ke `file_assets`.
6. Apakah migration 000014 harus tetap menjadi gap sequence atau harus diberi nama baru.
7. Database pengujian MySQL dan PostgreSQL mana yang menjadi standar resmi.

## M. Kesimpulan Kesiapan

Database target sudah cukup untuk:

- Penyimpanan identitas Core.
- Master akademik.
- Domain Ujian.
- Domain SPMB.
- Domain Kesiswaan.
- Domain PKL.
- Domain Akademik dasar.

Database belum cukup dinyatakan siap sebagai satu database produksi terpadu sampai
uji lintas identitas, constraint, migration MySQL/PostgreSQL, dan pemetaan data
kelima source selesai.
