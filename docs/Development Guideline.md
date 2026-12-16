# DEVELOPMENT GUIDELINES

**Project:** Sintesa Digital
**Version:** 1.0.0  
**Status:** Active

Dokumen ini menetapkan standar penamaan, pencatatan perubahan, dan penulisan commit yang wajib diikuti oleh seluruh anggota tim selama proses pengembangan proyek.

Tujuannya adalah menjaga konsistensi kode, mempermudah pelacakan perubahan, serta mengurangi miskomunikasi antaranggota tim.

---

# 1. NAMING CONVENTIONS

Seluruh anggota tim wajib menggunakan pola penamaan yang konsisten. Gunakan bahasa Inggris untuk identifier dalam kode, kecuali teks yang memang ditampilkan kepada pengguna.

## 1.1. General Rules

1. Gunakan nama yang jelas dan menggambarkan fungsi atau tujuan.
2. Hindari singkatan yang tidak umum atau sulit dipahami.
3. Jangan menggunakan nama yang terlalu umum seperti `data`, `item`, atau `process` jika ada istilah yang lebih spesifik.
4. Gunakan satu istilah yang sama untuk satu konsep di seluruh aplikasi.
5. Hindari mencampur bahasa Indonesia dan Inggris dalam identifier.

## 1.2. Database

| Komponen       | Format                                | Contoh              |
| -------------- | ------------------------------------- | ------------------- |
| Table          | `snake_case`, plural                  | `student_profiles`  |
| Column         | `snake_case`                          | `created_at`        |
| Foreign Key    | `{singular}_id`                       | `student_id`        |
| Pivot Table    | Nama entitas terkait secara konsisten | `role_permissions`  |
| Index          | Nama deskriptif                       | `users_email_index` |
| Boolean Column | Awalan `is_`, `has_`, atau `can_`     | `is_active`         |

Ketentuan:

- Nama tabel menggunakan bentuk jamak.
- Nama kolom menggunakan bentuk tunggal sesuai maknanya.
- Foreign key harus mengikuti nama tabel atau entitas yang dirujuk.
- Gunakan `created_at` dan `updated_at` untuk timestamp standar Laravel.
- Jangan membuat kolom dengan makna sama tetapi nama berbeda tanpa alasan yang jelas.

## 1.3. PHP dan Laravel

| Komponen          | Format                                  | Contoh              |
| ----------------- | --------------------------------------- | ------------------- |
| Class / Model     | `PascalCase`                            | `StudentProfile`    |
| Controller        | `PascalCase`                            | `StudentController` |
| Method / Function | `camelCase`                             | `getStudentData()`  |
| Variable          | `camelCase`                             | `$studentData`      |
| Constant          | `UPPER_SNAKE_CASE`                      | `MAX_ATTEMPTS`      |
| Interface         | `PascalCase` dengan akhiran `Interface` | `PaymentInterface`  |
| Trait             | `PascalCase`                            | `HasActivityLog`    |
| Enum              | `PascalCase`                            | `ExamStatus`        |

Ketentuan:

- Nama model menggunakan bentuk singular dari nama tabel.
- Nama controller menggunakan nama entitas dan akhiran `Controller`.
- Method harus menggambarkan tindakan yang dilakukan.
- Hindari membuat method dengan nama sama tetapi perilaku berbeda.

## 1.4. Views dan Frontend

| Komponen            | Format       | Contoh                   |
| ------------------- | ------------ | ------------------------ |
| Blade View          | `snake_case` | `student_list.blade.php` |
| Blade Component     | `kebab-case` | `student-card.blade.php` |
| JavaScript Variable | `camelCase`  | `studentList`            |
| JavaScript Function | `camelCase`  | `loadStudentData()`      |
| CSS Class           | `kebab-case` | `.student-card`          |
| CSS Variable        | `kebab-case` | `--primary-color`        |
| Image / Asset       | `kebab-case` | `school-logo.png`        |

Ketentuan:

- Nama file harus menggambarkan halaman atau komponen.
- Hindari nama seperti `new.blade.php`, `test2.js`, atau `final-style.css`.
- Gunakan nama komponen yang konsisten jika komponen dipakai ulang.

## 1.5. Struktur dan Organisasi File

Ikuti struktur standar Laravel dan pisahkan kode berdasarkan tanggung jawab serta
modul. Jangan menaruh seluruh fitur di satu controller, satu file route, atau satu
folder umum.

### Batas Modul

1. Gunakan nama modul yang konsisten: `Core`, `Exam`, `Admission`, `Internship`,
   `StudentAffairs`, dan `Academic`.
2. Kode yang khusus untuk satu modul harus berada di kelompok modul tersebut.
   Contoh: controller Ujian pada `app/Http/Controllers/Exam/`, view pada
   `resources/views/exam/`, dan feature test pada `tests/Feature/Exam/`.
3. Kode Core hanya untuk identitas, autentikasi, master, atau layanan yang benar-benar
   dipakai bersama dengan makna bisnis yang sama. Jangan memindahkan kode ke Core
   hanya karena bentuk implementasinya mirip.
4. Jangan membuat tabel atau aturan bisnis duplikat di modul lain jika sudah ada
   pemilik kanonis di Core atau modul terkait.
5. Pertahankan konvensi dan nama legacy yang sudah ada saat mengubah bagian lain.
   Refactor lintas modul harus dilakukan sebagai perubahan terencana dan terpisah.

### Tanggung Jawab dan Lokasi

| Jenis File       | Lokasi yang Dianjurkan                                                                           | Tanggung Jawab                                |
| ---------------- | ------------------------------------------------------------------------------------------------ | --------------------------------------------- |
| Controller       | `app/Http/Controllers/<Module>/`                                                                 | Mengatur alur HTTP; delegasikan proses bisnis |
| Form Request     | `app/Http/Requests/<Module>/`                                                                    | Validasi dan otorisasi input                  |
| Model            | `app/Models/` atau subfolder domain bila diperlukan                                              | Relasi dan akses data sesuai domain           |
| Service / Action | `app/Services/<Module>/` atau `app/Actions/<Module>/`                                            | Satu proses bisnis yang dapat digunakan ulang |
| Blade View       | `resources/views/<module>/`                                                                      | Tampilan yang dimiliki modul                  |
| Route            | `routes/web.php` dikelompokkan per modul; pecah ke `routes/modules/` bila mulai sulit dipelihara | Registrasi endpoint dan middleware            |
| Feature Test     | `tests/Feature/<Module>/`                                                                        | Perilaku dari sudut pandang aplikasi          |
| Unit Test        | `tests/Unit/<Module>/`                                                                           | Logika terisolasi                             |

Ketentuan:

1. Satu class atau file harus memiliki tanggung jawab yang jelas. Controller tidak
   boleh menjadi tempat penampungan query, validasi, workflow, dan format tampilan
   sekaligus.
2. Letakkan proses bisnis pada service/action ketika proses itu dapat digunakan ulang
   atau memiliki beberapa langkah; hindari membuat lapisan tambahan untuk fungsi
   sederhana yang hanya dipakai sekali.
3. Kelompokkan route dengan prefix, middleware, dan name yang konsisten. Jika route
   utama mulai terlalu panjang, pecah per modul dan daftarkan dari `routes/web.php`.
4. Model dan layanan bersama harus memiliki pemilik yang jelas; jangan membuat salinan
   dengan nama berbeda untuk menghindari penggunaan kode bersama.
5. Buat subfolder ketika sudah ada file nyata yang perlu dikelompokkan. Pertahankan
   folder kosong hanya jika memang menjadi bagian struktur proyek yang disepakati.

### Database dan Migration

1. Letakkan semua migration pada `database/migrations/` dan gunakan nama deskriptif
   berdasarkan perubahan atau kelompok tabel yang menjadi tanggung jawabnya.
2. Jaga urutan migration berdasarkan dependency tabel, bukan urutan modul atau waktu
   pengerjaan semata.
3. Satu migration harus memiliki lingkup yang jelas. Jangan mencampur perubahan schema
   yang tidak berkaitan dalam satu file.
4. Jangan mengubah migration yang sudah diterapkan pada lingkungan bersama; buat
   migration baru untuk koreksi schema.
5. Tabel identitas dan master lintas modul harus memiliki definisi kanonis. Modul lain
   merujuk relasi tersebut, bukan membuat tabel paralel.

### File Lokal dan Hasil Generate

1. Jangan commit `.env`, kredensial, upload lokal, log, cache, compiled view, hasil
   build, `vendor/`, atau `node_modules/`.
2. Pastikan pola ignore sesuai isi lokal sebelum menggunakan `git add -A`.
3. Jangan menyimpan salinan sementara seperti `final`, `backup`, `copy`, atau
   `test2` di source tree. Gunakan Git untuk riwayat perubahan.
4. Sebelum menambah file baru, cari apakah fungsi atau komponen sejenis sudah tersedia.
   Hapus file lama hanya setelah pemakaian dan referensinya diperiksa.

---

# 2. CHANGELOG SYSTEM

Changelog merupakan catatan resmi mengenai perubahan yang terjadi pada proyek. Setiap perubahan penting harus dicatat agar anggota tim dapat mengetahui perkembangan aplikasi tanpa harus memeriksa seluruh kode.

## 2.1. File dan Format

Gunakan satu file utama:

`CHANGELOG.md`

Format penulisan mengikuti pendekatan Keep a Changelog dengan kategori berikut:

| Kategori   | Penggunaan                                                   |
| ---------- | ------------------------------------------------------------ |
| Added      | Fitur atau kemampuan baru.                                   |
| Changed    | Perubahan pada fitur yang sudah ada.                         |
| Fixed      | Perbaikan bug.                                               |
| Removed    | Penghapusan fitur atau kode.                                 |
| Deprecated | Fitur yang masih tersedia tetapi direncanakan untuk dihapus. |
| Security   | Perubahan terkait keamanan.                                  |

## 2.2. Versioning

Gunakan format Semantic Versioning:

`MAJOR.MINOR.PATCH`

Contoh:

- `1.0.0`: Rilis awal.
- `1.1.0`: Penambahan fitur baru yang kompatibel.
- `1.1.1`: Perbaikan bug tanpa perubahan fitur besar.
- `2.0.0`: Perubahan besar yang tidak kompatibel dengan versi sebelumnya.

Ketentuan:

- MAJOR naik ketika terdapat perubahan besar yang menyebabkan ketidakcocokan.
- MINOR naik ketika terdapat penambahan fitur yang tetap kompatibel.
- PATCH naik ketika terdapat perbaikan bug atau perubahan kecil yang kompatibel.

## 2.3. Template Changelog

Setiap versi menggunakan format berikut:

```markdown
# Changelog

## [1.1.0] - YYYY-MM-DD

### Added

- Menambahkan fitur pengelolaan paket soal.

### Changed

- Mengubah tampilan filter jadwal ujian.

### Fixed

- Memperbaiki kesalahan penyimpanan jawaban essay.

### Removed

- Menghapus komponen yang sudah tidak digunakan.
```

## 2.4. Changelog Rules

1. Setiap perubahan yang berdampak pada fitur, perilaku, database, keamanan, atau penggunaan aplikasi wajib dicatat.
2. Perubahan kecil internal yang tidak memengaruhi perilaku aplikasi tidak harus dicatat.
3. Catatan harus menjelaskan hasil perubahan, bukan sekadar menyebut file yang diedit.
4. Gunakan kalimat singkat, jelas, dan mudah dipahami.
5. Jangan menghapus riwayat versi sebelumnya.
6. Jangan mencatat fitur sebagai selesai jika belum benar-benar diimplementasikan.
7. Perubahan yang belum dirilis boleh dicatat dalam bagian `Unreleased`.
8. Changelog harus diperbarui sebelum perubahan versi dinyatakan selesai.

---

# 3. COMMIT CONVENTIONS

Commit merupakan catatan perubahan kode dalam Git. Setiap commit harus memiliki pesan yang jelas agar anggota tim dapat memahami tujuan perubahan tanpa harus membuka seluruh file.

## 3.1. Commit Message Format

Gunakan format:

`type(scope): description`

Contoh:

```text
feat(exam): add question package management
fix(auth): resolve login validation error
refactor(student): simplify student enrollment logic
docs(readme): update installation instructions
style(dashboard): adjust statistic card spacing
test(exam): add exam submission validation tests
chore(dependencies): update Laravel packages
```

## 3.2. Commit Types

| Type       | Penggunaan                                                 |
| ---------- | ---------------------------------------------------------- |
| `feat`     | Menambahkan fitur baru.                                    |
| `fix`      | Memperbaiki bug.                                           |
| `refactor` | Mengubah struktur kode tanpa mengubah perilaku utama.      |
| `style`    | Perubahan format atau tampilan yang tidak mengubah logika. |
| `docs`     | Mengubah dokumentasi.                                      |
| `test`     | Menambahkan atau memperbaiki pengujian.                    |
| `chore`    | Pemeliharaan proyek dan konfigurasi.                       |
| `perf`     | Meningkatkan performa aplikasi.                            |
| `build`    | Mengubah sistem build atau dependensi.                     |
| `ci`       | Mengubah konfigurasi CI/CD.                                |
| `revert`   | Membatalkan commit sebelumnya.                             |

## 3.3. Scope

Scope menunjukkan bagian proyek yang mengalami perubahan.

Contoh:

- `auth`
- `student`
- `teacher`
- `admin`
- `exam`
- `database`
- `core`
- `ui`
- `api`

Gunakan scope yang spesifik. Jika perubahan mencakup beberapa modul, gunakan scope yang mewakili bagian utama atau gunakan scope umum seperti `core` jika memang menyangkut sistem inti.

## 3.4. Commit Description

Ketentuan:

1. Gunakan bahasa Inggris.
2. Gunakan huruf kecil pada deskripsi.
3. Awali deskripsi dengan kata kerja yang menggambarkan perubahan.
4. Gunakan kalimat singkat dan spesifik.
5. Hindari deskripsi yang tidak informatif.

Contoh yang benar:

```text
feat(student): add student import from excel
fix(exam): prevent duplicate exam submission
refactor(core): centralize user role validation
```

Contoh yang tidak diperbolehkan:

```text
update
fix bug
perbaikan
update fitur baru
final
fix terakhir
coba lagi
```

## 3.5. Commit Rules

1. Satu commit sebaiknya mewakili satu tujuan perubahan yang jelas.
2. Hindari menggabungkan perubahan yang tidak berkaitan dalam satu commit.
3. Jangan melakukan commit terhadap kode yang belum diperiksa.
4. Jangan memasukkan file rahasia seperti `.env`, credential, atau API key.
5. Jangan menggunakan commit message yang menyesatkan.
6. Sebelum commit, periksa perubahan menggunakan `git diff` dan `git status`.
7. Jangan mengubah atau menghapus commit anggota tim tanpa koordinasi.
8. Jangan melakukan force push ke branch bersama tanpa persetujuan tim.

## 3.6. Contoh Alur Commit

```bash
git status
git diff

git add resources/views/admin/exams
git commit -m "feat(exam): add exam management interface"

git push origin nama-branch
```

Sesuaikan branch dan file yang ditambahkan dengan perubahan sebenarnya.

---
