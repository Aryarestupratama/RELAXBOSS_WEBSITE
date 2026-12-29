# Security & Privacy

> Autentikasi, otorisasi, perlindungan data, dan ekspor data AI.

[← Indeks dokumentasi](../README.md)

## Daftar Isi

- [Autentikasi dan Otorisasi](#autentikasi-dan-otorisasi)
- [Keamanan dan Privasi](#keamanan-dan-privasi)
- [Ekspor Data AI (FR-030)](#ekspor-data-ai-fr-030)

## Autentikasi dan Otorisasi

| Hal | Keputusan |
|---|---|
| Autentikasi | Session cookie Laravel (driver `database`), `httpOnly`, `secure`, `SameSite=Lax`; CSRF oleh Inertia |
| Verifikasi email | `MustVerifyEmail`, tautan bertanda tangan 60 menit (`relaxboss.auth.verification_expire_minutes`, disetel ke `auth.verification.expire`). Email berbahasa Indonesia lewat `VerifyEmail::toMailUsing`, dikirim sinkron; kegagalan kirim dicatat tanpa email dan tidak membatalkan pendaftaran |
| Sandi | Hash bawaan Laravel, min. 8 karakter |
| Login dan reset | Login dibatasi 5 gagal per menit per akun+IP. Tautan reset berlaku 60 menit; email reset berbahasa Indonesia |
| Peran | `users.role` (`user` / `admin`), tanpa paket peran (ADR-007); admin tunggal |
| Middleware | `auth` + `verified` + `active` untuk `/dashboard` dan `/app`; ditambah `admin` untuk `/admin`; `EnsureAiConsent` untuk fitur AI |
| Isolasi data | Query data pengguna lewat relasi pemilik + Policy. Admin tidak punya route yang menampilkan catatan mood, jawaban Asesmen, atau jawaban PFA; tinjauan isi percakapan dan rekomendasi AI tanpa identitas (bagian 8) |
| Statistik admin | Hanya hitungan agregat; kelompok < 5 orang ditampilkan "<5" |
| Admin pertama | Dibuat lewat seeder dari variabel `.env`, tanpa kredensial di repo |

## Keamanan dan Privasi

| Ancaman | Mitigasi |
|---|---|
| Brute force login | Rate limit 5/menit per akun+IP |
| Akses data pengguna lain (IDOR) | Query lewat relasi pemilik + Policy; diperiksa manual dengan dua akun uji (TASK-029) |
| Eskalasi ke admin | Middleware server-side, bukan hanya menyembunyikan menu |
| XSS | React meng-escape output; Blade `{{ }}`; balasan AI teks biasa |
| CSRF | Token bawaan Inertia/Laravel |
| Kebocoran database | Isi sensitif terenkripsi (ADR-005); sandi di-hash |
| Kebocoran lewat log | Tidak ada isi pesan, catatan, jawaban, email, atau key di log; hanya kode, ID, durasi |
| Penyalahgunaan AI/biaya | Batas per pengguna, batas panjang, kunci per pengguna, kuota dipantau |
| Header keamanan | Middleware global `SecurityHeaders`: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, CSP dengan nonce (bagian 11); HSTS diatur di hosting |
| Secret | Hanya di `.env`, di luar document root, tidak masuk repo |
| Akun admin dibobol | Sandi kuat dan unik, rate limit login; autentikasi dua langkah di [Backlog](../01-product/03-backlog.md) |
| Penyalahgunaan akses admin | Tinjauan hanya baca, tanpa identitas, hanya tanggal (tanpa jam), ID semu `HMAC(id, APP_KEY)` dipotong 8 karakter, query tanpa relasi ke `users`, setiap pembukaan dicatat di `admin_access_logs` |
| Ekspor data bocor | Perintah Artisan manual, hanya pengguna `granted`, tanpa identitas, berkas di `storage/app/private/exports` (non-publik, di luar repo; `*.jsonl` di `.gitignore`), dihapus setelah dipakai |

**Risiko yang diterima:** registrasi menampilkan "email sudah terdaftar" (dibatasi rate limit); respons lupa sandi untuk email terdaftar sedikit lebih lambat (email sinkron); skor, kategori, dan skala mood tanpa enkripsi demi agregasi, jadi kebocoran database mengungkap angka ini per `user_id`; isi percakapan yang ditinjau admin dapat dikenali pemiliknya dari isinya (curhat sering menyebut nama atau tempat).

Isu UU PDP dan transfer lintas negara adalah  yang perlu ditelaah ahli hukum (OQ-5); bukan nasihat hukum.

## Ekspor Data AI (FR-030)

Satu mekanisme umum untuk semua fitur AI.

| Bagian | Keputusan |
|---|---|
| Perintah | `php artisan relaxboss:export-ai-data {feature} --since= --limit= --exclude-crisis --output=`; lewat SSH oleh founder dan tanpa jadwal. Jalur Excel dari Admin ada di paragraf TASK-057 di bawah |
| Kontrak | Interface `AiDataExporter`: `feature(): string`, `query(ExportOptions $options): iterable` (hanya pengguna `ai_training_consent_choice = granted`; `ExportOptions` memuat `since` dan `excludeCrisis`), `toRecord(object $row): array` |
| Registrasi | Daftar eksportir di `config/relaxboss.php` (`exporters`). Fitur AI baru = satu kelas + satu baris config |
| Fitur awal | `chat` (per percakapan: pesan terurut, `detected_intent`, `detection_confidence`, `suggestion_type`, `is_crisis`) dan `assessment` (slug Instrumen, jawaban per butir, hasil per subskala, jawaban PFA, rekomendasi AI) |
| Format | JSONL (satu record per baris), ditulis bertahap per potongan |
| Dekripsi | Otomatis lewat Eloquent |
| Identitas | Tanpa nama, email, `user_id`, jurusan, kampus; ID record acak per ekspor; kontak krisis diganti `[KONTAK_BANTUAN]` |
| Krisis | Percakapan krisis **ikut diekspor** secara default (persetujuan menyebutnya eksplisit); `--exclude-crisis` untuk mengecualikan; `is_crisis` selalu ada di record |
| Log | Hanya jumlah record dan durasi |
| Setelah ekspor | Berkas diperlakukan seperti cadangan; ditinjau manual sebelum dipakai melatih; dihapus setelah dipakai |

**Implementasi (TASK-027).** `Console/Commands/ExportAiData` (`relaxboss:export-ai-data {feature} --since= --limit= --exclude-crisis --output=`); `Services/Export/AiDataExporterRegistry` membaca daftar kelas dari `config('relaxboss.exporters')` dan memetakan lewat `feature()`; `ChatExporter`, `AssessmentExporter`, dan `ContactScrubber`; `Contracts/AiDataExporter`; `DTOs/ExportOptions`. `query()` memakai subquery `whereIn('user_id', users granted)` (bukan join), kolom dipilih eksplisit sehingga `user_id` tidak pernah dimuat, dan dibaca bertahap (`lazyById`, 100 per potongan). Perintah memberi `id` acak (`bin2hex(random_bytes(8))`, unik per ekspor, tidak diturunkan dari ID mana pun) dan `feature` pada tiap record; eksportir tidak boleh mengisi keduanya. Record `chat`: `initial_intent`, `is_crisis`, `messages[]` (`role`, `content`, `detected_intent`, `detection_confidence`, `suggestion_type`, `is_crisis`). Record `assessment`: `assessment` (slug), `is_crisis` (dihitung dari jawaban PFA lewat `CrisisDetector`, Schema v1.1), `answers` (`{id butir: nilai}` mentah), `results`, `pfa_answers` (`null`/`[]`/objek), `ai_recommendation`. `ai_summary` tidak diekspor (tidak ada di daftar fitur awal; meringkas konteks pengguna). Tanpa tanggal dan jam di kedua record. `--since` dibaca sebagai awal hari WIB lalu dikonversi ke UTC (RULE-035); memfilter `conversations.created_at` atau `assessment_attempts.completed_at`. `--exclude-crisis`: `chat` disaring di query (`has_crisis = false`), `assessment` disaring perintah dari `is_crisis` pada record. `ContactScrubber` mengganti nama, telepon, dan URL dari `relaxboss.crisis_contacts` dengan `[KONTAK_BANTUAN]` (telepon dikenali juga dengan spasi, tanda hubung, atau kurung; tidak di dalam angka lebih panjang); teks bebas tidak dipindai untuk email atau telepon lain (OQ-11). Berkas: bawaan `storage/app/private/exports/{feature}-{Ymd-His}.jsonl` (WIB), dibuat dengan mode `x` (tidak menimpa berkas yang ada), izin 0600 bila didukung, ditolak bila berada di dalam `public/`; `--output` relatif dibaca dari folder kerja dan folder tujuan harus sudah ada. Record yang isinya tidak bisa didekripsi dilewati dan dihitung; galat lain menghapus berkas sebagian dan keluar dengan kode gagal; tanpa record = tidak ada berkas dibuat. Log hanya `ai_export` (`feature`, `records`, `duration_ms`) atau `ai_export_failed` (`feature`, nama kelas galat). Tanpa migration dan tanpa paket baru. Konstanta: tidak ada yang baru; `exporters` di `config/relaxboss.php` kini berisi dua kelas.

**Ekspor Excel (TASK-057).** Jalur kedua selain Artisan, dari Admin: `GET /admin/monitoring/ekspor` (halaman `Admin/Monitoring/Ekspor`, tab ketiga Monitoring) dan `POST /admin/monitoring/ekspor` (`Admin/ExportController@download`, `throttle:6,1`, grup route `admin`). Form (`ExportDataRequest`): `dataset` (`chat`, `assessment`, atau `all`) dan `range` (`all` atau `custom` dengan `from` dan `to` berformat `Y-m-d`, WIB, tanggal akhir termasuk; dikonversi ke `since` dan `until` UTC pada `ExportOptions`, batas atas tidak termasuk). Hanya dua pilihan waktu; tidak ada "7 hari" atau "30 hari". Data memakai `query()` dan `toRecord()` eksportir yang sama dengan Artisan, jadi filter `granted`, tanpa `user_id`, ID acak, dan `ContactScrubber` tidak diduplikasi (RULE-070, RULE-072). Eksportir yang mendukung Excel mengimplementasikan `Contracts/SpreadsheetAiDataExporter` (`sheets()` dan `rows()`); `AiDataExporterRegistry::spreadsheetFeatures()` dan `findSpreadsheet()` menyaringnya. `Services/Export/AiDataSpreadsheetExport` merakit satu berkas dan `Services/Export/XlsxWriter` menulis .xlsx tanpa paket Composer baru (butuh ekstensi PHP `zip` dan `mbstring`; tiap lembar ditulis bertahap ke berkas sementara, teks sebagai inline string sehingga tidak pernah menjadi rumus, sel dipotong di 32.767 karakter, karakter XML ilegal dibuang, baris judul dibekukan dan diberi filter). Lembar: `Chatbot` (satu baris per pesan: `conversation_id`, `turn`, `role`, `content`, `detected_intent`, `detection_confidence`, `suggestion_type`, `message_is_crisis`, `initial_intent`, `conversation_is_crisis`); `Asesmen` (`attempt_id`, `assessment`, `is_crisis`, `subscale_summary`, `pfa_status` = `undecided`/`skipped`/`answered`, `pfa_answers`, `ai_recommendation`); `Hasil_Subskala`; `Jawaban_Butir` (`question_id`, `item_no` dari `assessment_questions.position`, kosong bila butirnya sudah diganti admin); `Info` (waktu, dataset, rentang, jumlah, catatan perlakuan). Tanpa kolom tanggal atau jam. `ai_summary` tetap tidak diekspor. Krisis ikut diekspor dan ditandai; tidak ada opsi `--exclude-crisis` di jalur ini. Berkas dibuat di `storage/app/private/exports/xlsx-*.xlsx` dan dihapus setelah dikirim (`deleteFileAfterSend`); tanpa penyimpanan permanen. Setiap unduhan menulis `admin_access_logs` (`resource_type` `ai_export`, `resource_id` nama fitur) **sebelum** berkas dibuat. Tanpa data: 422 `no_data`, tanpa berkas. Melebihi batas baris Excel: 422 `too_many_rows`. Ekstensi zip tidak aktif: 500 `zip_missing`. Respons sukses memuat header `X-Export-Counts` (`chat=12,assessment=5`). Klien memakai `postForFile` (fetch + Blob) agar form dan galat tetap di halaman. Log hanya `ai_export_xlsx` (`features`, `records`, `duration_ms`) atau `ai_export_xlsx_failed` (nama kelas galat) (RULE-040). `set_time_limit(180)` dipanggil di controller karena dekripsi banyak pesan bisa melewati batas hosting. Semua akun admin dapat mengunduh (lihat pengecualian RULE-070 atas RULE-042). Tanpa migration dan tanpa paket baru.
