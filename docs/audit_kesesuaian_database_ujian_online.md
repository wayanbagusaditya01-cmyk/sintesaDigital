# Audit Kesesuaian Database Ujian Online

## A. Ringkasan Eksekutif

Source code Ujian Online asli diperiksa pada `C:/laragon/www/Ujian-Online-OB`,
bukan pada folder copy. Database target diperiksa pada
`C:/laragon/www/Ujian-Online-OB - Copy (2)/database/migrations 2`.

Status awal: **LULUS DENGAN CATATAN**.

Kebutuhan utama bank soal, jadwal, kelas peserta, ruangan, sesi pengerjaan,
snapshot soal, jawaban, penilaian esai, pelanggaran, permintaan akses, susulan,
dan riwayat kegiatan dapat dipetakan ke database target. Beberapa adaptasi source
code diperlukan pada identitas siswa/guru dan riwayat kelas.

Belum ada bukti pengujian pada MySQL/PostgreSQL utama dan database asli belum
diperiksa langsung.

## B. Hasil Code Tracing

| Fitur | Alur Kode | Tabel Lama | Operasi Database | Keterangan |
|---|---|---|---|---|
| Login dan profil akun | `routes/web.php` -> `AuthController` -> `Pengguna` | `pengguna`, `level_akses`, profil guru/siswa/admin | Read / Update / Transaction | Akun lama terhubung ke peran dan satu profil domain. |
| Master siswa dan kelas | `PenggunaController`, `Siswa`, `Kelas`, `SiswaKelas` | `siswa`, `kelas`, `kelas_siswa`, `tahun_ajaran` | Read / Insert / Update / Delete | Riwayat kelas dipisahkan melalui tabel penempatan lama. |
| Bank soal | `GuruController`, `BankSoalController` -> `Soal`, `PilihanJawaban` | `soal`, `pilihan_jawaban` | CRUD | Mendukung pilihan ganda, benar/salah, dan esai. |
| Paket soal | `PaketSoalController` -> `PaketSoal` | `paket_soal`, item paket | CRUD | Kumpulan soal dapat digunakan kembali pada jadwal. |
| Jadwal ujian | `JadwalUjianController` -> `JadwalUjian` | `jadwal_ujian`, `jadwal_kelas`, `jadwal_ruangan`, `tahun_ajaran` | CRUD / Transaction | Mendukung kelas peserta, ruangan, tahun ajaran, status, dan susulan. |
| Pelaksanaan ujian | `SiswaController` -> `SesiUjian` -> `FinalisasiSesiUjian` | `sesi_ujian`, `jawaban_murid`, `detail_soal_ujian` | Insert / Update / Transaction | Membuat satu sesi per siswa pada ujian; menyimpan jawaban dan skor akhir. |
| Snapshot soal | `FinalisasiSesiUjian` dan relasi detail | `detail_soal_ujian`, `soal`, `pilihan_jawaban` | Read / Insert jawaban | Target perlu mempertahankan snapshot agar soal lama tidak mengubah histori. |
| Penilaian esai | `PenilaianController` -> `PerhitunganNilaiUjian` | `jawaban_murid` | Update / Read | Skor manual memengaruhi nilai akhir dan status kelulusan penilaian. |
| Penanda ragu | `SiswaController` -> `PenandaRagu` | `penanda_ragu` | Insert / Delete / Read | Unik per sesi dan soal. |
| Pelanggaran dan pemulihan | `SiswaController`, `PutuskanPermintaanAkses` | `pelanggaran`, `permintaan_akses`, `sesi_ujian` | Insert / Update / Transaction | Menyimpan pelanggaran fokus, siklus, dan pemulihan akses. |
| Pengawasan ruang | `PengawasanController`, `PenempatanRuanganController` | `pengawas`, `jadwal_ruangan`, `penempatan_ruangan` | CRUD / Update | Guru diberikan izin ruang dan siswa ditempatkan ke ruang tertentu. |
| Rekapitulasi dan ekspor | `RekapitulasiController`, `PenilaianController` | sesi, jawaban, siswa, kelas, tahun ajaran | Read / Export | Nilai pilihan dan esai direkap dengan konteks akademik. |
| Kenaikan kelas | `KenaikanKelasController` | `kelas_siswa`, `riwayat_kenaikan_kelas` | Transaction | Menyalin atau memperbarui penempatan kelas historis. |

## C. Inventarisasi Kebutuhan

### Identitas dan Master

- Identitas siswa harus menggunakan `student_profiles`.
- Identitas guru harus menggunakan `teacher_profiles`.
- Akun login harus menggunakan `users`.
- Mata pelajaran digunakan oleh jadwal, soal, dan ujian.
- Tahun ajaran dan semester harus tetap terhubung ke jadwal ujian.
- Kelas peserta harus menggunakan enrollment atau class sesuai konteks.
- Ruang ujian tetap memiliki master dan penugasan siswa.

### Transaksi Utama

- Jadwal ujian reguler dan susulan.
- Paket dan detail soal beserta bobot.
- Snapshot soal untuk attempt.
- Sesi pengerjaan, jawaban, penanda ragu, dan skor.
- Pelanggaran fokus, blokir, permintaan akses, dan keputusan pemulihan.
- Penugasan pengawas, ruangan, dan kartu ujian.
- Rekapitulasi dan ekspor nilai.

### Histori

- Histori soal harus tidak berubah meskipun bank soal diperbarui.
- Histori kelas pada sesi ujian harus tetap dapat ditelusuri.
- Histori susulan harus tetap terhubung ke jadwal induk.
- Riwayat perubahan nilai manual harus dapat dipertahankan pada snapshot jawaban.
- Jejak aktivitas, pelanggaran, dan keputusan akses harus tersimpan.

## D. Matriks Pemetaan

| ID | Kebutuhan | Struktur Lama | Struktur Utama | Keputusan | Alasan |
|---|---|---|---|---|---|
| UJ-001 | Identitas siswa | `siswa` | `student_profiles`, `people`, `users` | Gunakan dengan Penyesuaian | Source lama menyimpan identitas dan akun terpisah. |
| UJ-002 | Riwayat kelas | `kelas_siswa`, `tahun_ajaran`, teks tambahan | `student_enrollments`, `classes`, `academic_years` | Perlu Adaptasi Source Code | Siswa lama menggunakan dua jalur ID pada relasi kelas. |
| UJ-003 | Identitas guru | `guru`, `pengguna` | `teacher_profiles`, `people`, `users` | Gunakan dengan Penyesuaian | Pembuat soal/jadwal dan pengawas harus merujuk guru Core. |
| UJ-004 | Mata pelajaran | `bidang` | `subjects` | Gunakan dengan Penyesuaian | Nama bidang lama menjadi subject/domain akademik. |
| UJ-005 | Jadwal ujian | `jadwal_ujian` | `exam_schedules` | Gunakan dengan Penyesuaian | Status, tipe asesmen, semester, dan susulan dapat dipetakan. |
| UJ-006 | Kelas peserta | `jadwal_kelas` | `exam_classes` | Pertahankan sebagai Domain Modul | Relasi jadwal-kelas tetap milik Ujian. |
| UJ-007 | Ruangan dan penempatan | `ruangan`, `jadwal_ruangan`, `penempatan_ruangan` | `rooms`, `exam_room_sessions`, `exam_room_students` | Gunakan dengan Penyesuaian | Ruang fisik dipusatkan pada `rooms`; sesi dan penempatan tetap milik Ujian. |
| UJ-008 | Soal dan opsi | `soal`, `pilihan_jawaban` | `questions`, `answer_options` | Pertahankan sebagai Domain Modul | Strukturnya mendukung tipe soal dan bank soal. |
| UJ-009 | Sesi pengerjaan | `sesi_ujian` | `exam_attempts` | Perlu Penyesuaian Struktur | Gunakan enrollment sebagai konteks siswa; tentukan unique attempt. |
| UJ-010 | Jawaban dan snapshot | `jawaban_murid`, `detail_soal_ujian` | `exam_attempt_questions`, `exam_attempt_options`, `exam_answers` | Pertahankan sebagai Domain Modul | Target lebih kuat untuk histori karena memiliki snapshot. |
| UJ-011 | Penanda ragu | `penanda_ragu` | `exam_marked_questions` | Gunakan Langsung | Konsep dan constraint unik sudah tersedia. |
| UJ-012 | Permintaan akses | `permintaan_akses` | `exam_access_requests` | Gunakan Langsung | Satu permintaan per attempt sudah dimodelkan. |
| UJ-013 | Pelanggaran fokus | kolom di `sesi_ujian` dan `pelanggaran` | `exam_attempts`, `exam_violations` | Gunakan dengan Penyesuaian | Counter ringkas dan detail historis dipertahankan. |
| UJ-014 | Pengawasan guru | `pengawas` | `exam_proctors`, `teacher_room_monitoring_permissions` | Pertahankan sebagai Domain Modul | Penugasan pengawas tetap diperlukan. |
| UJ-015 | Kartu ujian | `kartu_ujian` | `exam_cards` | Gunakan dengan Penyesuaian | Target menggunakan profil siswa dan hash token. |
| UJ-016 | Susulan | `jadwal_ujian.id_jadwal_induk`, `peserta_ujian_susulan` | `exam_schedules.makeup_of_schedule_id`, `makeup_exam_candidates` | Gunakan Langsung | Histori induk dan peserta susulan tersedia. |
| UJ-017 | Rekap nilai | query lintas session/jawaban | `exam_attempts`, `exam_answers`, `exam_attempt_questions` | Gunakan dengan Penyesuaian | Nilai dihitung dari snapshot bobot dan jawaban. |

## E. Relasi dan Constraint

Database target sudah menyediakan snapshot soal, jawaban, penanda ragu,
permintaan akses, pelanggaran, pengawas, dan riwayat susulan.

Temuan penting:

1. `exam_attempts` hanya merujuk `student_enrollment_id`; tidak ada
   `student_profile_id` langsung. Ini konsisten dengan jalur historis jika
   source code harus memperluas `student_enrollments`.
2. `exam_attempts` memiliki unique constraint pada
   `(exam_schedule_id, student_enrollment_id)`. Source lama melakukan
   `where` lalu `first` dan membuat sesi hanya satu kali; unique database
   memastikan race condition tidak menghasilkan attempt ganda.
3. `exam_answers` memiliki unique pada `exam_attempt_question_id`, sehingga
   satu soal dalam satu attempt hanya memiliki satu jawaban.
4. `exam_marked_questions` memiliki unique pada attempt question.
5. `exam_access_requests` memiliki unique pada attempt.
6. `makeup_exam_candidates` memiliki unique pada jadwal susulan dan enrollment.
7. Penghapusan jadwal memakai cascade pada attempt dan jawaban. Penghapusan
   master soal memakai null/restrict pada snapshot sesuai kebijakan.

## F. Skenario Pengujian

| ID | Skenario | Hasil yang Diharapkan |
|---|---|---|
| UJ-001 | Buat siswa, enrollment, jadwal, dan attempt | Semua FK terbentuk dan attempt terhubung ke enrollment yang benar. |
| UJ-002 | Mulai dan submit attempt esai | Jawaban tersimpan; skor manual dapat dinilai kemudian; skor akhir dihitung. |
| UJ-003 | Edit atau hapus soal bank setelah attempt | Snapshot attempt tidak berubah. |
| UJ-004 | Tandai satu soal sebagai ragu | Setiap attempt question hanya memiliki satu penanda ragu. |
| UJ-005 | Ajukan permintaan akses setelah diblokir | Satu permintaan menunggu per attempt. |
| UJ-006 | Tambahkan pelanggaran fokus | Counter dan detail pelanggaran tersimpan pada attempt. |
| UJ-007 | Buat jadwal susulan | Jadwal susulan terhubung ke induk dan hanya berisi peserta susulan. |
| UJ-008 | Mencoba duplikasi attempt untuk jadwal/enrollment | Dianggap GAGAL atau perlu ditentukan apakah aplikasi boleh memiliki repeat attempt. |
| UJ-009 | Menempatkan siswa ke ruang ujian | Penempatan mengarah ke sesi ruang dan jadwal yang benar. |

## G. Hasil Pengujian Teknis

- **LULUS**: Skenario sintetis membuat jadwal, enrollment, attempt, snapshot soal,
  jawaban esai, dan skor pada SQLite terpisah.
- **LULUS**: Pemeriksaan foreign key tidak menemukan relasi rusak.
- **LULUS**: Constraint duplikasi attempt tersedia pada
  `(exam_schedule_id, student_enrollment_id)`.
- **LULUS**: Eksekusi migration pada MySQL testing terisolasi, termasuk
  rollback dan penerapan ulang.
- **BELUM DIUJI**: Database asli Ujian yang berisi data belum diperiksa.
- **TIDAK RELEVAN**: Pembuatan source code, controller, route, UI, atau migrasi data.

## H. Ketidaksesuaian

1. Source lama menghubungkan siswa melalui `id_siswa` dan `id_pengguna`;
   target sebaiknya menggunakan enrollment untuk konteks akademik.
2. Kelas siswa lama memiliki dua jalur identitas pada `kelas_siswa`.
3. Target belum menetapkan unique attempt schedule/enrollment secara eksplisit.
4. Source mengandalkan tabel dan nama model lama untuk bidang, tahun ajaran,
   kelas, dan ruangan; source baru perlu adaptasi.
5. Konvensi FK pada penilaian perlu disamakan agar reviewer/guru mengarah ke
   `users` atau `teacher_profiles` secara konsisten.

## I. Rekomendasi

| Prioritas | Temuan | Rekomendasi |
|---|---|---|
| High | Jalur siswa ganda | Gunakan `student_enrollment_id` pada attempt dan sanksi historis. |
| High | Duplikasi attempt | Tambahkan atau konfirmasi unique `(exam_schedule_id, student_enrollment_id)` sesuai aturan satu pengerjaan. |
| High | Kelas siswa lama | Adaptasi source ke `student_enrollments` berdasarkan tahun ajaran jadwal. |
| Medium | Identitas guru | Gunakan `teacher_profiles` untuk pembuat, pengawas, dan penugasan; `users` untuk actor/log. |
| Medium | Ruangan khusus ujian | Gunakan master bersama `rooms`; pertahankan sesi dan penempatan ruangan Ujian pada tabel domain. |
| Low | Penamaan FK | Samakan pola `*_user_id` dan `*_teacher_profile_id` pada migration tambahan jika diperlukan. |

## J. Dampak Modul Lain

Perubahan identitas siswa dapat memengaruhi Akademik, Kesiswaan, PKL, dan SPMB.
Migration tambahan untuk Ujian tidak boleh mengubah tabel Core tanpa bukti.
`student_enrollments` dapat menjadi pemersatu konteks siswa lintas modul.

## K. Kesimpulan Kesiapan

Database target sudah cukup untuk kebutuhan Ujian utama, tetapi source code lama
belum dapat dipindahkan tanpa adaptasi relasi identitas dan enrollment.

Belum siap dinyatakan sebagai database produksi terpadu sampai:

1. aturan attempt tunggal/ganda diputuskan;
2. jalur identitas siswa diselesaikan;
3. database sumber diuji dan dipetakan;
4. MySQL/PostgreSQL testing dijalankan.
