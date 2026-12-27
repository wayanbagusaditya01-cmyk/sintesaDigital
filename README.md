# SintesaDigital

Repository ini digunakan untuk memantau, menggabungkan, dan menyimpan project TeFa
SintesaDigital. Aplikasi ini membantu sekolah mengelola berbagai aktivitas
administrasi secara terintegrasi.

## Teknologi yang digunakan

### Platform

| Kategori | Teknologi |
|---|---|
| Backend | PHP `^8.3`, Laravel `^13.17` |
| Database | SQLite sebagai koneksi default; konfigurasi juga tersedia untuk MySQL/MariaDB, PostgreSQL, dan SQL Server |
| Frontend | Blade, HTML, CSS, JavaScript |
| Asset bundler dan CSS | Vite `^8.0`, Tailwind CSS `^4.0` |
| Runtime JavaScript | Node.js dan npm |
| Package manager PHP | Composer |
| Testing | PHPUnit `^12.5` melalui Laravel test runner |

### Ekstensi PHP

Kebutuhan ekstensi dari dependency yang terkunci di `composer.lock`:

`dom`, `fileinfo`, `filter`, `gd`, `hash`, `iconv`, `json`, `libxml`, `openssl`,
`pcre`, `phar`, `session`, `simplexml`, `tokenizer`, `xml`, `xmlreader`,
`xmlwriter`, `zip`, dan `zlib`.

Dependency juga menerima `ctype` dan `mbstring` melalui polyfill. Aktifkan PDO
beserta driver yang sesuai dengan database yang digunakan, misalnya `pdo_sqlite`
atau `pdo_mysql`.

### Package Composer

**Dependency aplikasi:**

- `laravel/framework` — framework aplikasi.
- `laravel/tinker` — REPL untuk interaksi dengan aplikasi.
- `intervention/image-laravel` — integrasi pemrosesan gambar.
- `phpoffice/phpspreadsheet` — membaca dan menulis spreadsheet.

**Dependency pengembangan dan pengujian:**

- `phpunit/phpunit`, `mockery/mockery`, `fakerphp/faker`, dan `nunomaduro/collision` — pengujian.
- `laravel/pint` — formatter kode PHP.
- `laravel/boost`, `laravel/pail`, dan `laravel/pao` — tooling pengembangan Laravel.
- `fruitcake/laravel-debugbar` — debug bar.

### Package npm

**Dependency aplikasi:** `lucide` untuk ikon.

**Dependency pengembangan/build:** `vite`, `laravel-vite-plugin`,
`@tailwindcss/vite`, `tailwindcss`, dan `concurrently`.

`@laravel/multiplex` tercatat sebagai optional dependency.

Versi dan daftar package mengikuti `composer.json` dan `package.json`; versi
transitif yang terpasang dikunci di `composer.lock` dan `package-lock.json`.

## Dokumentasi Proyek

- [Inventaris fitur dan halaman](docs/inventaris-fitur-dan-halaman.md) — ringkasan
  fitur aplikasi lama dan usulan kelompok halaman untuk perancangan antarmuka.
- [Audit kebutuhan lintas modul](docs/audit_kesesuaian_database_lintas_modul.md)
- [Audit kebutuhan Ujian Online](docs/audit_kesesuaian_database_ujian_online.md)
