# Postman dan skrip uji (Relaxplan dan RelaxMate mobile)

Indeks berkas di folder ini. Semua uji manual (tanpa CI), memakai akun `@example.test` (RULE-008) dan basis data lokal; jangan dijalankan ke produksi. Skrip `.php` dijalankan DI DALAM `php artisan tinker` dengan `include 'docs/postman/<berkas>.php';`. Setiap koleksi dijalankan berurutan lewat Collection Runner; deskripsi di dalam koleksi memuat langkah persiapan dan variabel.

## Koleksi Relaxplan (API mobile, `X-App-Id: relaxplan`)

| Koleksi | Task | Yang diuji | Persiapan |
|---|---|---|---|
| `Relaxplan-P011` | TASK-P011 | `X-App-Id`, nama dan kemampuan token per aplikasi, 403 lintas aplikasi | Variabel `baseUrl`, `password` |
| `Relaxplan-P012` | TASK-P012 | `GET /relaxplan/sync/pull` (API-P001) dan `POST /relaxplan/sync/push` (API-P002); folder 12 (limiter) dijalankan terpisah dengan 31 iterasi | `p012-seed.php`, salin token ke Variables |
| `Relaxplan-P013` | TASK-P013 | `POST /relaxplan/split` (API-P003): porsi, hari dilewati, kuota, 422, 429 | `p013-seed.php`; tunggu 1 menit sebelum mengulang |
| `Relaxplan-P096` | TASK-P096 | `POST /relaxplan/split` dengan `preferred_period`: jam blok per periode, digeser, null, 422 | akun a1 dari `p013-seed.php`; batas 3 per menit |
| `Relaxplan-P014` | TASK-P014 | Blok `limits.relaxplan` di `GET /config` | Hanya `baseUrl`; `config:clear` bila angka config diubah |
| `Relaxplan-P017` | TASK-P017 | `min_app_version` per aplikasi (`X-App-Id`) | `.env` lokal: `MOBILE_MIN_APP_VERSION`, `RELAXPLAN_MIN_APP_VERSION`; kembalikan ke `0.0.0` setelah uji |
| `Relaxplan-P022` | TASK-P022 | Consent AI Relaxplan (API-P010) dan gerbang consent di `/relaxplan/split` | `p022-seed.php` |
| `Relaxplan-P070` | TASK-P070 | Sinkron Fase 2 (API-P001, API-P002): `start_time` dan `end_time` pada tugas, entitas `focus_session`, kolom Pomodoro pada `settings`, isolasi antar pengguna | `php artisan migrate`, lalu `p070-seed.php`; salin `tokenA` dan `tokenB` |
| `Relaxplan-P099` | TASK-P099 | Lampiran: kuota (API-P011), unggah, unggah ulang, unduh, hapus (API-P004 sampai P006), tautan dan lampiran lewat sinkron (`link`, `attachment`), isolasi A dan B, `GET /config` | `p099-seed.php`; langkah 4, 5, 6, 7, 8 meminta memilih berkas sendiri di kolom `file` (png, tanpa berkas, `.txt`, dan berkas > 5 MB); `php.ini` hosting dan lokal: `upload_max_filesize` >= 6M, `post_max_size` >= 8M |
| `Relaxplan-P130` | TASK-P130 | Penilaian Eisenhower pada tugas (`is_important`, `is_urgent`: boolean, null = belum dinilai, validasi tolak nilai non-boolean), `settings.priority_method` (`level`, `matrix`), isolasi A dan B; memakai token dari `p070-seed.php` |

## Koleksi RelaxMate mobile (regresi)

`RelaxMate-M017`, `RelaxMate-M077`, `RelaxMate-M078`. Dijalankan ulang sebagai regresi setiap task backend Relaxplan menyentuh middleware bersama, `GET /config`, atau token (RelaxMate tidak boleh berubah perilaku). `m077-seed.php` dan `m078-seed.php` menyiapkan datanya.

## Skrip tinker

| Berkas | Fungsi |
|---|---|
| `p012-seed.php`, `p013-seed.php`, `p022-seed.php`, `p070-seed.php`, `p099-seed.php` | Membuat akun dan token uji untuk koleksi yang sama nomornya; aman diulang (akun `p0xx-*` lama dihapus lebih dulu) |
| `p013-check.php` | Memeriksa Action `SplitTask` dengan klien AI palsu (tanpa Groq) |
| `p096-check.php` | Memeriksa `TaskSplitPlanner::block` (jam per periode, murni) |
| `p126-check.php` | Memeriksa estimasi pada `/split`: `estimateShortfall`, validasi `estimate_minutes`, payload AI (tanpa database dan AI) |
| `p130-check.php` | Memeriksa penilaian Eisenhower: kolom dan tipe entitas `task`, validasi boolean nullable, simpan (push), keluaran pull, `priority_method` (butuh `migrate`; tanpa token) |
| `p136-check.php` | Memeriksa `settings.theme`: kolom entitas dan tabel, validasi enam tema, penolakan nilai lain, simpan dan pull (butuh `migrate`; jalankan di tinker) |
| `p014-check.php` | Memeriksa fitur AI `todo`: enum, pool key, prompt, preflight, label admin |
| `p016-check.php` | Memeriksa `relaxplan:prune-tombstones` dan hapus akun |
| `p018-check.php` | Memeriksa prompt `todo-split.system.md`; bagian 5 (model sungguhan) hanya bila `$p018live = true` sebelum `include` |
| `p022-check.php` | Memeriksa consent AI Relaxplan (versi, gerbang, idempotensi) |
| `p099-check.php` | Memeriksa `ManageAttachments` tanpa Postman: tipe (png, pdf, xlsx; tolak txt dan zip palsu), batas 5 MB, 3 per pemilik, kuota, hapus, tautan sinkron (batas 10, hanya http(s)), hapus tugas ikut tombstone, prune, hapus akun |
| `p070-check.php` | Memeriksa skema Fase 2, bawaan Pomodoro, pembersihan tombstone sesi fokus (termasuk penjaga `task_id`), dan hapus akun |

## Catatan

- Koleksi dan skrip tidak memuat rahasia; token hanya di Variables (Current value) milik penguji.
- Kontrak yang diuji ada di [Routes & API Reference](../02-engineering/02-api-reference.md) dan [Operations](../02-engineering/06-operations.md); skema di [Database Schema](../02-engineering/04-database-schema.md).
- Menambah task backend baru berarti menambah baris di tabel ini pada task yang sama (RULE-P005 mobile).
