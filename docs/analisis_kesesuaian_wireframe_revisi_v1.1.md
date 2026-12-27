# Analisis Kesesuaian Wireframe Revisi v1.1 dengan Source Code Modul

## Ringkasan

Wireframe secara umum sudah menyediakan kerangka navigasi dan layar inti untuk
Core, SPMB, Akademik, Kesiswaan, Ujian, dan PKL. Namun, file SVG adalah
representasi visual statis; keberadaan layar tidak membuktikan bahwa proses,
otorisasi, validasi, histori, dan operasi backend lama sudah terwakili.

**Kesimpulan:** wireframe dapat menjadi dasar desain baru, tetapi belum cukup
untuk menjamin kesetaraan fitur. Sebelum implementasi, lengkapi alur yang belum
tergambar, tetapkan kepemilikan data/fitur lintas modul, dan pastikan semua aksi
lama tetap tersedia pada layar baru.

Paket yang diperiksa:
`C:\Users\Pongo\Downloads\SintesaDigital_Wireframe_Revisi_v1.1_SVG.zip`.
Paket berisi 125 layar fungsional lintas modul, 8 layar error, serta aset
layout, partial, komponen, dan UI state. Nama arsip mencantumkan v1.1, sementara
halaman panduan di dalam paket masih menyebut versi 1.0; samakan label versi
sebelum paket dijadikan spesifikasi final.

## Kondisi Source Code Gabungan

Repository SintesaDigital saat ini masih berupa fondasi, bukan implementasi
semua modul:

- [routes/web.php](../routes/web.php) hanya mengarahkan `/` ke halaman `welcome`.
- Migration sudah menyediakan dasar identitas/RBAC, layanan bersama, dan domain
  transaksi untuk kelima modul. Lihat
  [audit database lintas modul](./audit_kesesuaian_database_lintas_modul.md)
  serta [migration](../database/migrations).
- Belum ada route/controller/view terpadu yang menjalankan alur pada wireframe.
  Karena itu, penilaian di bawah membandingkan wireframe dengan source aplikasi
  lama dan struktur target, bukan menyatakan fitur sudah berfungsi di aplikasi
  gabungan.

## Temuan dari Tampilan Awal Source Lama

Perbandingan berikut membaca isi halaman awal dan dashboard Blade yang
ditampilkan ke pengguna, bukan hanya definisi route. Contoh yang diperiksa:

| Modul | Tampilan source yang diperiksa | Fitur tampilan awal yang perlu tetap terlihat pada wireframe |
|---|---|---|
| Core | Tidak ada aplikasi Core lama yang berdiri sendiri; Core pada repository gabungan menjadi tempat konsolidasi identitas, akses, dan konfigurasi lintas aplikasi. | Jangan jadikan satu dashboard generik sebagai pengganti dashboard tugas per modul; pertahankan pintasan dan konteks kerja sesuai peran/penugasan pengguna. |
| Ujian | [Dashboard admin Ujian](../../Ujian-Online-OB/resources/views/administrator/dashboard.blade.php), [dashboard guru Ujian](../../Ujian-Online-OB/resources/views/guru/dashboard.blade.php), [dashboard siswa Ujian](../../Ujian-Online-OB/resources/views/siswa/dashboard.blade.php) | Tahun ajaran aktif, akses cepat, antrean permintaan akses, jadwal terdekat, aktivitas; pada sisi siswa: status tiap ujian, durasi/jumlah soal/waktu, lanjutkan ujian atau minta izin. |
| SPMB | [Landing SPMB](../../SPMB/resources/views/landing/index.blade.php), [beranda panitia](../../SPMB/resources/views/admin/beranda.blade.php) | Pendaftaran online **dan offline**, lokasi berkas/pendaftaran, jalur beserta subkategori, jadwal, rincian biaya daftar ulang, simulasi biaya (jalur/jurusan/gelombang/voucher), FAQ dan CTA; pada admin: distribusi peminat per jurusan, kuota/terisi/diterima/menunggu/sisa, insight jurusan paling diminati, identitas/status sekolah dan gelombang aktif. |
| Akademik | [Landing sekolah](../../akademik/resources/views/welcome.blade.php), [dashboard status guru](../../akademik/resources/views/admin/admin-status.blade.php), [jadwal guru](../../akademik/resources/views/guru/guru-jadwal.blade.php), [jadwal siswa](../../akademik/resources/views/siswa/siswa-jadwal.blade.php) | Profil/keunggulan dan fasilitas sekolah dengan galeri, program studi dan kontak; kartu jadwal hari ini, tampilan mingguan per hari, foto/nama/status guru, sesi dan kelas, status guru piket/pengganti, pencarian guru, serta unduhan jadwal PDF untuk siswa. |
| Kesiswaan | [Gateway awal](<../../Kesiswaan/resources/views/dashboard%20siswa/auth/landing.blade.php>), [dashboard admin](../../Kesiswaan/resources/views/dashboard/admin.blade.php), [dashboard siswa](<../../Kesiswaan/resources/views/dashboard%20siswa/dashboard.blade.php>), [scan kartu](../../Kesiswaan/resources/views/auth/scan.blade.php), [dashboard guru](<../../Kesiswaan/resources/views/dashboard%20guru/dashboardguru.blade.php>), [dashboard BK](<../../Kesiswaan/resources/views/dashboard%20guru%20bk/dashboardbk.blade.php>) | Gateway awal memberi dua jalur yang mudah dikenali: scan kartu pelajar atau login akun. Presensi siswa memakai kamera/foto dan GPS/geofence dengan jam masuk/pulang, status terlambat/libur, akses kamera/GPS dan kegagalan yang bisa ditangani; scan kartu memiliki kamera **dan unggah foto cadangan**, pembacaan barcode/QR atau nama/NIS, pengecekan kualitas gambar dan hasil verifikasi; guru mengirim laporan pelanggaran yang membuat tugas pembinaan BK bagi siswa; dashboard BK menampilkan status presensi live dan pintasan izin, pelanggaran, konseling. Admin melihat ringkasan harian dan status parameter geofence/presensi. |
| PKL | [Form login awal](../../SiPKL/resources/views/preview/login.blade.php), [dashboard admin](../../SiPKL/resources/views/admin/dashboard.blade.php), [dashboard koordinator](../../SiPKL/resources/views/coordinator/dashboard.blade.php), [dashboard pembimbing](../../SiPKL/resources/views/mentor/dashboard.blade.php), [dashboard siswa](../../SiPKL/resources/views/students/dashboard.blade.php) | Login memakai akun email sekolah dan memberi arahan menghubungi admin bila perlu bantuan. Admin perlu menindaklanjuti akun nonaktif/profil siswa atau pembimbing yang belum terhubung, distribusi akun per peran dan ringkasan operasional. Koordinator melihat siswa belum ditempatkan, periode aktif, penempatan baru dan aksi cepat. Pembimbing melihat absensi/jurnal terbaru dan jumlah review tertunda. Siswa melihat status absensi hari ini, detail tempat/periode/pembimbing, jurnal terbaru, dan apakah nilai sudah dipublikasikan. |

**Implikasi desain:** dashboard wireframe baru sudah memiliki pola “tugas yang
perlu ditindaklanjuti”, tetapi sebagian besar contoh isinya masih generik.
Pertahankan pola visual bersama, lalu isi dengan data dan aksi operasional
spesifik pada tampilan awal tiap modul di atas. Jangan mengganti grafik/aksi
yang dipakai pengguna dengan kartu statistik generik tanpa keputusan produk.
Nilai seperti identitas sekolah, jam presensi, radius GPS, jalur, dan kuota
harus berasal dari konfigurasi/data aktif, bukan angka atau contoh wireframe
yang ditanam permanen. Elemen dekoratif seperti animasi pembuka atau efek
transisi tidak harus disalin; yang dipertahankan adalah konten, jalur masuk,
aksi, dan konteks kerja yang membantu pengguna menyelesaikan tugasnya.

## Pemetaan per Modul

### 1. Core dan navigasi bersama

**Wireframe:** 12 layar Core Admin, 6 layar bersama (login, pemulihan kata
sandi, profil, notifikasi, dashboard staff, modul yang ditugaskan), ditambah
layout, partial, komponen, dan UI state.

**Kesesuaian:** layar mencakup kebutuhan dasar untuk dashboard admin, data siswa,
guru/staf dan wali, akun, penetapan peran, konfigurasi sekolah/modul, izin, log
aktivitas, profil, notifikasi, serta akun staff. Fondasi tabel `people`, `users`,
`roles`, `permissions`, profil individu, `student_enrollments`, `file_assets`,
`notifications`, dan `activity_logs` tersedia pada migration Core.

**Penyesuaian yang diperlukan**

- Perlakukan **orang, akun login, profil domain, peran, dan penugasan** sebagai
  entitas berbeda. Satu orang dapat memiliki beberapa peran; seorang wali tidak
  harus memiliki akun; pembimbing industri PKL juga dapat tidak memiliki akun.
- Layar Data Warga Sekolah harus mempertahankan relasi wali-siswa dan histori
  enrollment. Jangan mengubah daftar siswa/guru menjadi daftar akun, atau
  sebaliknya.
- Penetapan hak akses harus mendukung izin per aksi dan cakupan penugasan
  (misalnya kelas, siswa bimbingan, periode PKL, atau tugas panitia), bukan hanya
  menampilkan/menyembunyikan menu. Penonaktifan modul sekolah juga bukan
  pengganti pemeriksaan izin di backend.
- Lengkapi operasi akun yang benar-benar ada di source lama: status aktif,
  pemulihan/reset kata sandi, pemulihan/restore bila didukung, serta audit aksi.
  Tetapkan kebijakan hapus akun dan data historis secara eksplisit.
- Wireframe pemulihan kata sandi menampilkan kode verifikasi. Source lama tidak
  seragam: Ujian memakai tautan/token email, Kesiswaan memakai OTP, sementara
  portal SPMB punya perubahan kata sandi akun calon. Pilih satu kebijakan
  gabungan atau sediakan alur yang tetap kompatibel; jangan mengasumsikan
  formulir visual tersebut sudah cocok dengan mekanisme backend.
- Pastikan profil bersama hanya mengubah kolom yang boleh diedit per jenis
  profil. PIN scan siswa tetap menjadi pengaturan khusus Kesiswaan.
- Dashboard admin global dan dashboard khusus modul boleh tetap terpisah, tetapi
  setiap kartu/tautan harus menuju pekerjaan yang sesuai izin, bukan menggandakan
  atau menggantikan fungsi dashboard lama.
- Dashboard admin global sebaiknya menjadi ringkasan/pintu masuk; jangan
  menghilangkan beranda khusus SPMB, Kesiswaan, Akademik, Ujian, dan PKL.
  Dashboard khusus harus mempertahankan metrik, antrean, aksi cepat, serta
  aktivitas yang relevan untuk tugas modulnya.

**Catatan source:** Core terpadu belum mempunyai aplikasi lama tunggal. Peran,
akun, dan halaman berasal dari seluruh source; source SPMB, Ujian, PKL,
Kesiswaan, dan Akademik harus diadaptasi ke identitas serta autentikasi Core.

### 2. SPMB dan Portal Publik

**Wireframe:** 7 layar admin/panitia dan 13 layar portal publik/calon siswa.
Terdapat layar dashboard, pendaftar, detail/verifikasi, pengaturan penerimaan,
daftar ulang, keuangan, halaman informasi, gelombang/kuota, panduan, ketentuan,
registrasi/login, empat langkah formulir, revisi berkas, status/kartu, dan
pemulihan kata sandi.

**Sesuai dengan source:** route lama SPMB mencakup portal, status gelombang dan
kuota, panduan, registrasi/login, empat langkah pendaftaran, pengiriman,
kartu pendaftaran, revisi berkas, verifikasi, pengaturan gelombang/jurusan dan
kuota, daftar ulang, pembayaran, kuitansi, refund, diskon, serta log aktivitas.
Lihat [route SPMB](../../SPMB/routes/web.php).

**Penyesuaian yang diperlukan**

- Pastikan wizard menyimpan progres/draft, memvalidasi tiap langkah, mencegah
  pengiriman ganda, menampilkan langkah yang belum lengkap, dan membedakan
  status draft, terkirim, diverifikasi, perlu revisi, diterima/ditolak, serta
  daftar ulang. Perubahan data setelah pengiriman harus mengikuti status dan
  izin, bukan sekadar membuka ulang formulir.
- Pada daftar/detail pendaftar, pertahankan pemeriksaan data dan dokumen per
  jenis berkas, alasan/catatan revisi, riwayat verifikasi, kartu yang dapat
  dibuka/diunduh, serta pencarian/filter/status yang digunakan panitia.
- Layar keuangan harus menyediakan rincian komponen tagihan, pencatatan
  pembayaran, nomor dan detail kuitansi, pembatalan/void, refund, diskon,
  status daftar ulang, dan aksi massal yang memang tersedia. Jika detail ini
  belum tampak pada layar keuangan, tambahkan panel/detail/konfirmasi; jangan
  menghilangkan aksi di balik ringkasan tabel.
- Pengaturan harus dapat mengelola siklus/periode, gelombang, jalur, program,
  kuota, serta identitas/logo sekolah sesuai kewenangan. Kuota harus konsisten
  dengan program dan periode pendaftaran, bukan hanya angka ringkasan.
- Source lama memiliki polling untuk pendaftar dan log aktivitas serta
  penghapusan massal dan fungsi undo. Pertahankan bila masih menjadi kebutuhan
  operasional; aksi destruktif memerlukan konfirmasi dan jejak audit.
- Beranda lama bukan hanya kumpulan tugas: tampilkan distribusi pendaftar,
  peminat per program/jurusan, kapasitas/kuota, jumlah diterima, menunggu
  verifikasi, sisa kuota, status sekolah dan gelombang aktif, serta insight
  program paling diminati. Ringkasan panitia perlu mengarah langsung ke
  pendaftar atau program yang membentuk angka tersebut.
- Calon pendaftar bukan siswa aktif sebelum diterima. Setelah penerimaan,
  sediakan transisi terkontrol untuk mengaitkan identitas calon dengan akun,
  profil siswa, enrollment, wali, dan kelas tanpa membuat orang/akun duplikat.
- Portal publik SPMB harus tetap membedakan halaman yang dapat dibaca tanpa
  login dari formulir dan dokumen privat. Pemulihan akun calon harus memakai
  mekanisme autentikasi yang disepakati dengan Core.
- **Tambahkan kembali isi penting landing lama** yang belum terwakili jelas
  oleh halaman portal generik: petunjuk pendaftaran online vs offline, lokasi
  layanan/penyerahan berkas, subkategori jalur, jadwal yang dapat dipahami,
  rincian biaya daftar ulang, simulasi biaya berdasarkan jalur/jurusan/
  gelombang/voucher, FAQ, dan CTA pendaftaran. Informasi legal yang kini
  ditampilkan dalam modal harus tetap mudah ditemukan dan dapat dibaca.
- Identitas publik seperti NPSN, akreditasi, jenjang, logo, dan kontak tidak
  boleh di-hardcode dari halaman lama; tampilkan dari konfigurasi sekolah Core.

**Perlu dipastikan:** wireframe portal menggabungkan informasi sekolah dan
SPMB. Source Akademik lama juga memiliki halaman program dan profil guru.
Pindahkan konten publik tersebut ke halaman portal yang jelas atau tetapkan
secara eksplisit bahwa halaman publik itu dihentikan.

**Struktur target:** migration SPMB sudah menyediakan siklus/periode, jalur,
program, pendaftar, aplikasi, dokumen/verifikasi, ringkasan biaya, pembayaran,
dan item pembayaran pada
[migration pendaftaran](../database/migrations/0001_01_01_000010_create_admission_tables.php)
dan [migration keuangan](../database/migrations/0001_01_01_000011_create_admission_finance_tables.php).

### 3. Akademik

**Wireframe:** 23 layar, mencakup dashboard admin/guru/siswa, data tahun ajaran
dan semester, tingkat, jurusan, kelas, mata pelajaran, ruang, jadwal/penugasan,
jadwal guru/siswa, presensi pembelajaran, jurnal, status guru, rekap, piket,
kenaikan/perpindahan kelas, dan tugas siswa.

**Sesuai dengan source:** source Akademik/Jaliwir memuat halaman publik, jadwal
guru/siswa, status guru, absensi siswa, jurnal mengajar, piket dan guru
pengganti, serta rekap/preview/ekspor siswa, guru, dan jurnal. Lihat
[route Akademik](../../akademik/routes/web.php). Struktur target menyiapkan
master akademik, enrollment, jadwal, presensi, jurnal, piket, dan penggantinya.

**Penyesuaian yang diperlukan**

- Jadikan tahun ajaran, semester, tingkat, jurusan/program, kelas, mata
  pelajaran, ruang, dan enrollment sebagai **master kanonis bersama**. Jika
  layar master tetap berada di submodul Akademik, tampilkan sebagai pengelolaan
  data bersama; hindari CRUD kedua di Core atau Ujian yang membuat data berbeda.
- Pastikan jadwal mengaitkan guru, kelas, mata pelajaran, ruang, semester, dan
  periode yang sama dengan data master. Sediakan validasi bentrok jadwal dan
  pembatasan perubahan pada periode yang sudah berjalan sesuai kebijakan.
- Presensi pembelajaran harus terpisah dari presensi harian Kesiswaan dan
  absensi PKL. Jurnal mengajar hanya punya satu sumber data kanonis meskipun
  tautannya dapat muncul dari menu Akademik maupun Guru.
- Layar rekap perlu mempertahankan jenis laporan, filter periode/kelas/guru,
  preview, ekspor/cetak, serta koreksi/hapus yang terdapat di source lama.
- Layar kenaikan/perpindahan kelas harus mempratinjau perubahan, mempertahankan
  enrollment lama sebagai histori, dan memperbarui kelas aktif secara
  transaksional.
- Source Akademik lama juga punya halaman publik `/program` dan profil guru.
  Petakan keduanya ke portal sekolah atau putuskan secara eksplisit untuk tidak
  mempertahankannya.
- Landing sekolah lama berisi profil/keunggulan, fasilitas dengan galeri foto
  yang dapat diperbesar, program studi, tenaga pendidik, kontak, dan tautan
  kanal sosial. Halaman publik wireframe saat ini masih berorientasi informasi
  SPMB; jika situs sekolah tetap termasuk cakupan, tambahkan bagian/halaman
  profil, fasilitas/galeri, program dan kontak tersebut.
- Halaman jadwal guru dan siswa lama memberi **kartu sesi hari ini** sebelum
  daftar jadwal mingguan: mata pelajaran, jam/urutan sesi, kelas, guru/foto
  serta statusnya. Tambahkan tab hari dan keadaan tanpa jadwal pada kalender;
  untuk siswa pertahankan tautan unduh jadwal lengkap bila masih digunakan.
- Pada dashboard/jadwal guru, tampilkan pemberitahuan tugas piket/piket
  pengganti dan tautan langsung ke halaman piket. Pada status guru admin,
  pertahankan pencarian nama/mapel, legenda status dan kartu kondisi mengajar
  hari ini, bukan hanya rekap tabel generik.
- Sinkronkan halaman status guru dengan data jadwal dan kehadiran terkini.
  Status guru (mengajar, kosong, piket/pengganti, tidak aktif) tidak boleh
  disimpulkan hanya dari badge statis.
- `student-tasks.svg` berada di folder Akademik, tetapi source tugas dan
  pengumpulan ada pada alur Kesiswaan. Tentukan satu pemilik menu dan data
  tugas; bila tautannya muncul di Akademik, arahkan ke tugas yang sama, jangan
  membuat sistem tugas kedua.
- Audit source tidak menemukan bukti nilai akademik/rapor yang lengkap. Jangan
  menambahkan nilai/rapor sebagai fitur parity tanpa bukti atau keputusan
  ruang lingkup.

### 4. Kesiswaan

**Wireframe:** 23 layar, mencakup dashboard admin/BK, presensi harian dan
pengaturan, izin serta riwayat, tindak lanjut pelanggaran, jenis pelanggaran,
konseling dan detail, pengumuman, tugas/pengumpulan/tinjauan, data siswa BK,
serta ringkasan guru.

**Sesuai dengan source:** source Kesiswaan memuat scan kartu/kios, presensi,
izin, riwayat, PIN scan siswa, konseling, tindak lanjut BK, pelanggaran,
pengumuman, tugas, pengumpulan dan review guru, jurnal mengajar, pengelolaan
akun/master, pengaturan presensi, dan audit. Lihat
[route Kesiswaan](../../Kesiswaan/routes/web.php).

**Penyesuaian yang diperlukan**

- Tambahkan atau pertegas **mode kios scan terpisah** dari halaman siswa yang
  sudah login. Source memiliki endpoint scan publik/kios dan verifikasi scan
  siswa; wireframe siswa saja belum menjelaskan lokasi kios, hasil scan,
  pembatasan percobaan, dan status berhasil/gagal.
- Alur scan lama lebih dari kotak input PIN: kamera memindai kartu, sistem
  membaca barcode/QR atau nama/NIS, menilai ketajaman/pencahayaan, lalu
  menampilkan proses dan hasil verifikasi. Tambahkan unggah foto kartu sebagai
  jalur cadangan ketika browser/perangkat tidak mendukung kamera, serta
  keadaan kartu tidak dikenal, gambar buram, akses ditolak, kamera tidak
  diizinkan, dan koneksi gagal.
- Pertahankan pengaturan PIN scan, aturan/radius presensi bila diberlakukan,
  lampiran bukti izin, verifikasi izin, serta riwayat status dan petugas yang
  mengambil tindakan.
- Presensi mandiri lama memakai kamera untuk foto bukti dan lokasi GPS, serta
  membedakan absen datang/pulang, tepat waktu/terlambat, jadwal libur, batas
  jam, geofence, dan hasil gagal. Jadikan validasi izin perangkat, akurasi/
  radius yang diatur, jam yang berlaku, hasil tersimpan, serta tombol ulang
  sebagai bagian alur. Jangan menyalin literal radius dari tampilan lama;
  pastikan satu nilai konfigurasi dipakai konsisten oleh UI dan backend.
- Dashboard siswa lama memberi akses cepat ke izin, konseling, tugas BK, profil,
  dan jadwal, disertai notifikasi poin/sanksi. Wireframe perlu menautkan
  tugas pembinaan BK yang wajib dikerjakan dan status poin/tindak lanjut, bukan
  hanya menampilkan data presensi.
- Tambahkan layar/menu untuk **ekstrakurikuler, keanggotaan, dan prestasi**
  bila fitur source tetap dipertahankan. Fitur ini ada pada source/audit dan
  migration target, tetapi belum tampak pada set layar Kesiswaan.
- Tugas perlu memuat tenggat, lampiran, cara pengumpulan, file jawaban, status,
  nilai/umpan balik, unduh file, serta peninjauan guru. Satukan layar tugas
  siswa yang saat ini ditempatkan di bawah Akademik dengan pemilik proses
  Kesiswaan.
- Detail pelanggaran harus mempertahankan snapshot poin sebelum/sesudah,
  bukti, tanggapan siswa, status penanganan, dan histori tindak lanjut.
- Pisahkan hak akses konseling dari akses data pelanggaran/presensi. Catatan
  konseling harus privat, dengan akses dan detail tampilan dibatasi pada
  petugas yang berwenang.
- Guru mapel, wali kelas, admin, dan Guru BK tidak boleh mendapat aksi yang
  sama hanya karena berbagi tampilan. Pertahankan perbedaan: misalnya guru
  melihat pengajuan/rekap sesuai cakupan, sementara verifikasi dan catatan
  konseling hanya untuk peran tertentu.
- Dashboard guru Kesiswaan lama menggabungkan mata pelajaran/kelas yang
  diampu, beban jam, jadwal, daftar siswa, tugas, ruang wali kelas, dan aksi
  **lapor pelanggaran**. Aksi itu mengirim kronologi/poin/tugas pembinaan
  kepada siswa dan Guru BK. Pertahankan sebagai alur lintas peran yang tercatat;
  jangan hanya menampilkan daftar izin dan rekap presensi.
- Dashboard BK lama memperbarui rekap presensi secara live dan menyediakan
  pintasan untuk tinjau izin, pelanggaran, konseling, serta ringkasan
  tindak-lanjut. Tampilkan indikator data terakhir diperbarui, status gagal/
  coba lagi, dan ringkasan tanpa membuka detail konseling sensitif.
- Dashboard admin lama juga memperlihatkan menu operasional, presensi hari
  ini, monitoring staf, status parameter presensi/geofence, dan pekerjaan yang
  perlu perhatian. Tambahkan panel parameter aktif dan tindak lanjut itu atau
  tautkan ke halaman pengaturan yang jelas.
- Jangan menggabungkan presensi harian, presensi pembelajaran, dan PKL menjadi
  satu transaksi generik; ketiganya memiliki aturan dan histori berbeda.

**Struktur target:** migration Kesiswaan sudah mempunyai presensi/izin,
pelanggaran/konseling, ekstrakurikuler/prestasi, tugas/pengumpulan, pengumuman,
dan laporan piket. Lihat migration 000012–000015 di
[database/migrations](../database/migrations).

### 5. Ujian Online

**Wireframe:** 21 layar, meliputi dashboard, bank/editor soal, paket, jadwal dan
peserta, ruang/penempatan, kartu ujian, pengawasan, pemantauan/permintaan akses,
penilaian esai, rekap guru/admin, daftar/ruang/hasil siswa, serta permintaan
pemulihan akses.

**Sesuai dengan source:** route lama mencakup soal dan impor/template, paket,
jadwal, kelas peserta, ruang dan penempatan, kartu ujian, pengawas, pemantauan,
permintaan akses, pengerjaan, penanda ragu, pelanggaran fokus, penilaian esai,
kenaikan kelas, rekap, ekspor, dan cetak. Lihat
[route Ujian](../../Ujian-Online-OB/routes/web.php) dan
[audit Ujian](./audit_kesesuaian_database_ujian_online.md).

**Penyesuaian yang diperlukan**

- Jadikan ruang ujian sebagai **mode fokus**, terpisah dari navigasi aplikasi
  biasa. Wireframe harus memperlihatkan timer, progres, navigasi soal, penanda
  ragu, status simpan/sinkronisasi, konfirmasi submit, dan keadaan koneksi
  terputus. Jangan mengandalkan SVG sebagai bukti autosave atau timer berjalan.
- Source mensyaratkan JavaScript aktif dan mencatat pelanggaran fokus. Tambahkan
  keadaan pemeriksaan browser/JavaScript, peringatan, perubahan status akses,
  pemblokiran, dan pemulihan yang sesuai kebijakan. Jangan menghilangkan
  endpoint/aksi pencatatan pelanggaran saat mengganti desain.
- Pertahankan impor soal, unduh template, aksi massal, tipe soal dan opsi
  jawaban, pengaturan bobot, serta pengelolaan anggota paket. Jika tidak
  menjadi kontrol utama di layar, letakkan sebagai aksi yang jelas pada tabel
  atau editor.
- Jadwal harus mendukung peserta per kelas/enrollment, ruang, penempatan,
  pengawas, status ujian, tampilan nilai, dan ujian susulan beserta relasi ke
  jadwal induk. Tambahkan subalur susulan jika tidak tercakup di form jadwal.
- Alur pemantauan dan permintaan akses harus memperlihatkan attempt, alasan/
  kejadian pemblokiran, keputusan setuju/tolak, petugas, waktu, dan status
  terbaru. Tampilkan aksi hanya untuk pengawas/guru/admin yang berwenang.
- Penilaian esai harus menyimpan nilai dan koreksi pada jawaban terkait,
  sedangkan hasil akhir dihitung dari jawaban/bobot dan dapat diekspor/dicetak.
  Siswa hanya melihat hasil saat jadwal/kebijakan mengizinkannya.
- Pastikan histori attempt, snapshot soal/pilihan, jawaban, penanda ragu,
  pelanggaran, perubahan nilai, dan keputusan akses tidak berubah ketika bank
  soal diedit.
- Gunakan dashboard Ujian lama sebagai baseline isi: tampilkan konteks tahun
  ajaran aktif (termasuk belum ada/konfigurasi ganda), jadwal terdekat beserta
  mata pelajaran/kelas/status/waktu tersisa, permintaan akses tertunda,
  aktivitas terbaru dan akses cepat. Dashboard guru lama juga merangkum soal,
  jadwal, ujian berlangsung dan siswa; dashboard siswa membedakan ujian
  tersedia, berlangsung, selesai, nilai tersedia, terjadwal, diblokir,
  menunggu izin, serta tombol mulai/lanjutkan. Pastikan semua status ini
  tercermin pada dashboard/daftar siswa wireframe.

**Struktur target:** migration 000006–000009 sudah memodelkan paket/soal,
jadwal/peserta/ruang/kartu, attempt/snapshot/jawaban, pengawas/pelanggaran/
permintaan akses. Source lama perlu disesuaikan ke `student_enrollments`,
`teacher_profiles`, dan tabel bersama; lihat audit Ujian untuk constraint dan
histori.

### 6. PKL

**Wireframe:** 20 layar, mencakup dashboard siswa/koordinator/pembimbing,
periode, tempat dan formulir tempat, pembimbing, penempatan, laporan,
informasi penempatan, absensi GPS, jurnal/form jurnal, review, pemantauan
absensi, jadwal kerja/libur, penilaian, dan nilai siswa.

**Sesuai dengan source:** source SiPKL memuat CRUD koordinator untuk siswa,
periode, tempat, pembimbing dan penempatan; portal siswa untuk penempatan,
tempat/pembimbing, absensi masuk/pulang/izin, jurnal, nilai, profil dan
notifikasi; serta dashboard pembimbing, pemantauan, persetujuan/revisi jurnal,
penilaian, jadwal kerja, dan hari libur. Lihat
[route SiPKL](../../SiPKL/routes/web.php) dan
[audit database lintas modul](./audit_kesesuaian_database_lintas_modul.md).

**Penyesuaian yang diperlukan**

- Bedakan pembimbing sekolah dan industri pada daftar, penempatan, review, dan
  penilaian. Pembimbing industri dapat tidak memiliki akun; pembimbing sekolah
  dapat dipetakan ke profil guru Core.
- Penempatan harus menjadi konteks bagi absensi, jurnal, review, dan nilai.
  Dukung lebih dari satu periode/penempatan historis bila aturan mengizinkan;
  jangan menerapkan batas unik lama secara membabi buta.
- Form absensi perlu membedakan masuk/pulang/izin, waktu, lokasi GPS, akurasi,
  jarak/radius yang diizinkan, foto bila diperlukan, gagal memperoleh lokasi,
  dan konfirmasi hasil. Jangan menampilkan lokasi sebagai dekorasi tanpa
  validasi backend.
- Jurnal perlu mempertahankan draft/kirim, lampiran, status review, komentar,
  persetujuan/revisi, serta histori review per pembimbing.
- **Rubrik penilaian merupakan gap penting:** audit source menyebut detail nilai
  berbasis rubrik dan tipe pembimbing, sementara migration target `pkl_grades`
  saat ini menyimpan skor/umpan balik per penempatan dan pembimbing tanpa tabel
  detail kriteria. Pertahankan input nilai per kriteria dan tambahkan/pastikan
  struktur penyimpanannya sebelum menyatakan parity.
- Laporan koordinator harus menyediakan filter periode, siswa, tempat, status,
  presensi, jurnal, review, nilai, dan ekspor bila ada pada source.
- Jadwal kerja dan hari libur pembimbing harus memengaruhi validasi absensi;
  pastikan layar siswa dan pembimbing menampilkan aturan yang sama.
- Dashboard koordinator lama secara khusus menonjolkan siswa yang belum
  ditempatkan, periode aktif beserta rentang tanggal/status, penempatan terbaru
  dan tombol langsung untuk membuat penempatan. Wireframe punya ringkasan
  koordinator, tetapi pastikan **jumlah dan daftar siswa belum ditempatkan**
  serta periode aktif tetap tampil, bukan tertutup metrik tempat/pembimbing.
- Dashboard pembimbing perlu menonjolkan jumlah jurnal yang menunggu,
  absensi terbaru dan siswa yang belum dinilai; aksi utamanya berubah menurut
  tipe pembimbing. Dashboard siswa perlu menampilkan status absensi hari ini,
  ringkasan tempat/periode/pembimbing sekolah dan industri, jurnal terbaru,
  serta status nilai (belum diterbitkan atau sudah terbit) beserta tautan ke
  catatan nilai.
- Dashboard admin PKL lama juga berfungsi sebagai panel kesehatan akun:
  profil siswa/pembimbing belum terhubung, akun nonaktif, distribusi akun per
  peran, ringkasan jumlah siswa/pembimbing/tempat/penempatan, serta aktivitas
  audit. Pastikan fungsi itu ditampung oleh dashboard Core admin jika tidak
  dibuat layar Admin PKL tersendiri.

### 7. Aset bersama, navigasi, dan keadaan antarmuka

Wireframe menyediakan dua layout, sembilan partial, sebelas komponen, dan enam
contoh UI state. Pertahankan satu pola konsisten untuk tabel, pencarian/filter,
formulir, unggah berkas, badge status, konfirmasi aksi, notifikasi dan breadcrumb.
Namun, komponen generik tidak boleh menghapus detail domain seperti alasan
revisi, nilai rubrik, histori status, atau bukti transaksi.

Penyesuaian lintas layar:

- Sidebar harus benar-benar dibentuk dari peran **dan** permission/penugasan.
  Gunakan label yang familier dari source lama atau tampilkan padanan/alias
  selama masa transisi; hindari memindahkan menu sehingga pengguna harus
  menebak alur yang sama.
- Terapkan keadaan memuat, kosong, validasi, gagal, berhasil, koneksi terputus,
  dan tanpa akses pada aksi yang sesuai. Pertahankan input saat gagal dan jangan
  menampilkan notifikasi berhasil bila penyimpanan gagal.
- Sediakan aksesibilitas keyboard/fokus, label field, pesan validasi, kontras
  status, dan layout layar kecil. Aksi penting tidak boleh hanya berupa ikon.
- Untuk tiap tabel/formulir, pastikan pencarian, filter, pagination, urut,
  detail, tambah/ubah, hapus/arsip, ekspor, unggah/unduh, dan aksi massal
  tersedia sesuai kemampuan source—bukan harus semuanya pada setiap layar.
- UI notifikasi harus membedakan notifikasi tersimpan dari pesan sukses
  sementara (toast), serta mempertahankan status baca dan tautan ke objek tujuan.

## Daftar Penyesuaian Prioritas

| Prioritas | Penyesuaian | Modul | Kriteria selesai |
|---|---|---|---|
| P0 | Sepakati satu identitas/akun, multi-peran, permission, scope penugasan, dan transisi calon siswa menjadi siswa | Core, semua modul | Pengguna hanya melihat dan menjalankan aksi sesuai kebijakan; identitas tidak terduplikasi |
| P0 | Pertahankan cara daftar online/offline, jalur/subkategori, jadwal, simulasi biaya dan FAQ pada portal publik | SPMB | Calon siswa dapat memilih jalur yang sama dan memahami proses/biaya sebelum mendaftar |
| P0 | Tambahkan mode kiosk scan dan lengkapkan presensi foto/GPS/geofence, jam datang-pulang, PIN dan fallback unggah kartu | Kesiswaan | Scan publik dan siswa terautentikasi punya hasil/kegagalan yang jelas; presensi memvalidasi konfigurasi aktual |
| P0 | Putuskan fitur ekstrakurikuler, keanggotaan, dan prestasi; tambahkan layar bila dipertahankan | Kesiswaan | Fitur source tersedia atau keputusan penghentian terdokumentasi |
| P0 | Pertahankan alur guru melapor pelanggaran menjadi tugas pembinaan siswa dan tindak lanjut BK | Kesiswaan | Poin, kronologi, bukti tugas siswa, status dan audit terhubung di seluruh peran |
| P0 | Lengkapi alur fokus ujian, JavaScript, autosave/status koneksi, pelanggaran, blokir dan pemulihan | Ujian | Skenario ujian terganggu/terputus/pelanggaran dapat ditangani tanpa kehilangan jawaban |
| P0 | Pertahankan rubrik penilaian PKL per pembimbing dan persistensi item nilainya | PKL | Detail rubrik, total, status publikasi, dan histori tersimpan |
| P0 | Tetapkan pemilik kanonis master akademik, tugas, jurnal, presensi, dan pengumuman lintas menu | Core, Akademik, Kesiswaan | Tidak ada data ganda; tautan dari beberapa menu menuju transaksi yang sama |
| P1 | Pastikan keuangan SPMB mencakup transaksi, kuitansi, void, refund, diskon, daftar ulang dan detail komponen | SPMB | Setiap operasi yang masih digunakan di source punya kontrol, otorisasi, konfirmasi, dan audit |
| P1 | Isi dashboard per modul dengan metrik, antrean, quick actions dan keadaan aktual dari tampilan awal lama | Core, SPMB, Akademik, Kesiswaan, Ujian, PKL | Dashboard tidak sekadar menampilkan angka generik; setiap angka dan aksi dapat ditelusuri ke pekerjaan |
| P1 | Lengkapi jadwal Akademik dengan kartu sesi hari ini, status guru/piket pengganti, navigasi mingguan dan unduhan jadwal siswa | Akademik | Guru/siswa/admin dapat mengenali sesi berikutnya dan perubahan status tanpa membuka beberapa halaman |
| P1 | Lengkapi detail status, histori, bukti, ekspor/cetak, impor/template dan aksi massal | SPMB, Akademik, Ujian, Kesiswaan | Tiap alur lama dapat diselesaikan dari layar baru |
| P1 | Satukan login/pemulihan dan profil tanpa mengubah mekanisme sampai kebijakan reset disepakati | Core, SPMB | Akun seluruh modul memakai alur konsisten dan tidak kehilangan alur OTP/token yang dibutuhkan |
| P1 | Petakan halaman publik Akademik, Kesiswaan, dan SPMB ke portal baru | Portal | Program/profil guru/konten publik yang masih dibutuhkan tetap ditemukan |
| P2 | Uji navigasi, istilah, hierarki menu, layout responsif, aksesibilitas dan setiap UI state | Semua | Pengguna lama dapat menyelesaikan tugas penting tanpa menebak perubahan menu |

## Rekomendasi Uji Penerimaan Paritas

Sebelum wireframe disetujui sebagai desain final, lakukan walkthrough tugas
berikut dengan representasi peran lama dan catat layar/aksi/hasilnya:

1. Calon siswa mendaftar, mengunggah berkas, menerima revisi, mengirim ulang,
   melihat status, dan membuka/mengunduh kartu; calon siswa publik juga
   mencoba alur offline, memilih jalur/subkategori, memakai simulasi biaya,
   membuka FAQ dan menemukan lokasi/berkas yang diperlukan.
2. Panitia memverifikasi berkas, mengubah status penerimaan/daftar ulang,
   mencatat pembayaran, melihat kuitansi, melakukan refund/diskon bila
   diizinkan, dan menelusuri aktivitas.
3. Admin membuat jadwal akademik, menugaskan guru/kelas/ruang, mencatat atau
   mengoreksi presensi/jurnal, melihat preview, mengekspor rekap, dan memproses
   kenaikan/perpindahan kelas tanpa kehilangan histori.
4. Siswa melakukan scan kartu dengan kamera maupun unggah foto cadangan;
   melakukan presensi foto/GPS datang dan pulang dengan izin/penolakan
   perangkat, status geofence dan keadaan libur; mengajukan izin, melihat
   status, dan mengubah PIN scan.
5. Guru memberi tugas, meninjau file pengumpulan, memberi nilai/umpan balik;
   guru melaporkan pelanggaran untuk membuat tindak lanjut/tugas pembinaan BK;
   Guru BK memperbarui rekap presensi dan menangani pelanggaran/konseling tanpa
   membuka catatan privat ke peran lain.
6. Siswa memulai, menjawab, menandai soal ragu, mengalami gangguan koneksi atau
   blokir akses, meminta pemulihan, mengirim ujian, dan melihat hasil sesuai
   jadwal publikasi.
7. Koordinator menempatkan siswa PKL; siswa check-in/out, mengirim jurnal;
   pembimbing menyetujui/meminta revisi, memberi nilai rubrik, dan siswa
   melihat nilai yang sudah dipublikasikan.
8. Guru/siswa Akademik melihat sesi hari ini dan mingguan, status guru dan
   piket pengganti; siswa membuka jadwal lengkap, guru membuka rekap yang
   relevan.
9. Pengguna dengan beberapa peran berpindah ke menu/ruang kerja yang benar,
   sedangkan pengguna tanpa izin tidak dapat membuka data lewat URL langsung.

**Status akhir:** wireframe **sesuai sebagai kerangka visual, belum lengkap
sebagai spesifikasi parity**. Persetujuan desain sebaiknya dilakukan setelah
daftar P0 diputuskan dan task walkthrough di atas lulus pada desain interaktif;
setelah itu source gabungan masih memerlukan implementasi route, controller,
view, validasi, otorisasi, dan pengujian backend.
