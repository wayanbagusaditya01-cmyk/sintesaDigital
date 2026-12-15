# Reorganisasi Migration Database

## Struktur Baru

Migration database utama menggunakan urutan 000000–000019 berdasarkan fungsi dan dependency.

| Nomor  | Fungsi                    | Isi utama                                                                                         |
| ------ | ------------------------- | ------------------------------------------------------------------------------------------------- |
| 000000 | Konfigurasi sekolah       | Profil, setting, modules, school_modules                                                          |
| 000001 | Identitas dan akun        | people, users, roles, permissions, user_roles, role_permissions, sessions                         |
| 000002 | Profil individu           | Student, teacher, staff, admin, guardians, student_guardians                                      |
| 000003 | Master akademik           | Academic years, semesters, grade levels, departments, classes, enrollments, subjects, assignments |
| 000004 | Layanan bersama           | rooms, notifications, file_assets, activity_logs, school_calendar_events                          |
| 000005 | Infrastruktur runtime     | cache, jobs, failed_jobs, job_batches                                                             |
| 000006 | Bank soal Ujian           | packages, questions, answer_options                                                               |
| 000007 | Jadwal Ujian              | schedules, exam classes/items/rooms/cards/makeup                                                  |
| 000008 | Pengerjaan Ujian          | attempts, snapshots, answers, marked questions                                                    |
| 000009 | Pengawasan Ujian          | permissions, proctors, violations, access requests                                                |
| 000010 | Pendaftaran SPMB          | cycles, periods, paths, programs, applicants, applications, committee                             |
| 000011 | Keuangan SPMB             | fee summaries, payments, payment items                                                            |
| 000012 | Absensi Kesiswaan         | attendance records, leave requests                                                                |
| 000013 | Pembinaan Kesiswaan       | violations, counseling                                                                            |
| 000014 | Ekstrakurikuler Kesiswaan | activities, memberships, achievements                                                             |
| 000015 | Operasional Kesiswaan     | duty reports, assignments, submissions, announcements                                             |
| 000016 | PKL                       | periods, places, holidays, mentors, placements                                                    |
| 000017 | Transaksi PKL             | attendance, journals, reviews, grades                                                             |
| 000018 | Jadwal Akademik           | academic schedules                                                                                |
| 000019 | Operasional Akademik      | attendance, teaching journals, duty                                                               |

## Pengelompokan yang Diterapkan

- Guardian dijadikan bagian dari migration profil individu.
- Penugasan guru dan wali dijadikan bagian dari migration master akademik.
- Ruang fisik, file, notification, dan activity log dijadikan layanan bersama.
- Pendaftaran dan keuangan SPMB dipisahkan berdasarkan tanggung jawab.
- Jurnal mengajar hanya berada pada domain Akademik.
- Absensi Kesiswaan, Akademik, dan PKL dipisahkan karena konteksnya berbeda.
- PKL dan Akademik disederhanakan menjadi satu migration setup dan satu migration transaksi.

## Pengujian

Seluruh 20 migration berhasil diterapkan, di-rollback seluruhnya, dan diterapkan ulang
pada SQLite serta MySQL testing terisolasi.

## Koreksi dan Penyatuan yang Sudah Dibakukan

- Guardian dipindahkan ke migration profil individu.
- Homeroom, teaching, dan staff assignments dipindahkan ke migration master akademik.
- Ruang fisik dipusatkan pada `rooms`.
- Log Ujian memakai `activity_logs` lintas modul.
- Pengaturan absensi memakai `school_settings`.
- Jurnal mengajar hanya memakai `academic_teaching_journals`.
- Nama index dan foreign key panjang disingkat untuk MySQL.
- Composite FK siswa/enrollment pada tabel Kesiswaan memakai `restrictOnDelete`.
- Unique attempt Ujian memakai pasangan jadwal dan enrollment.

## Hasil Pengujian

- SQLite: seluruh migration diterapkan, di-rollback penuh, dan diterapkan ulang.
- MySQL: seluruh migration diterapkan, di-rollback penuh, dan diterapkan ulang
  pada database testing.
- Constraint ruang, attempt Ujian, dan enrollment/siswa diverifikasi.
- Database testing dan skrip helper testing telah dihapus.
