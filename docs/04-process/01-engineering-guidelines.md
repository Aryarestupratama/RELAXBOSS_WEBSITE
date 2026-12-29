# Engineering Guidelines

> Aturan kerja, Git, kode, keamanan, UI, dan Definition of Done.

[← Indeks dokumentasi](../README.md)

## Daftar Isi

- [Proses](#proses)
- [Git](#git)
- [Kode](#kode)
- [Arsitektur dan Data](#arsitektur-dan-data)
- [Keamanan dan Privasi](#keamanan-dan-privasi)
- [UI](#ui)
- [Dependency](#dependency)
- [Ekspor dan Pelatihan Data](#ekspor-dan-pelatihan-data)
- [API Mobile](#api-mobile)
- [Definition of Done](#definition-of-done)
- [Daftar Larangan Cepat](#daftar-larangan-cepat)
- [Asumsi](#asumsi)

## Proses

| ID | Aturan |
|---|---|
| RULE-001 | Sebelum mulai bekerja, baca [Status & Roadmap](../01-product/02-roadmap.md). Mulai dari task dengan status `Next`. |
| RULE-002 | Kerjakan satu task pada satu waktu. Kutip dengan ID (misalnya `TASK-012`). |
| RULE-003 | Dilarang menambah fitur di luar PRD. Ide baru ditulis di [Backlog](../01-product/03-backlog.md). |
| RULE-005 | **Doc Sync:** setiap perubahan perilaku, route, skema, atau keputusan memperbarui dokumen terkait dan [Status & Roadmap](../01-product/02-roadmap.md) pada akhir task yang sama (sebelum task ditandai `Done`). Perubahan dokumen ikut di-commit (RULE-014). |
| RULE-006 | Bila dokumen ambigu atau bertentangan, catat sebagai Open Question di [Status & Roadmap](../01-product/02-roadmap.md) dan putuskan sebelum melanjutkan; jangan menebak lalu menulisnya seolah fakta. Pengecualian: RULE-007 dan RULE-008. |
| RULE-007 | **Desain:** palet warna dan token sudah final. Tata letak belum final, jadi bangun versi sederhana yang mengutamakan fungsi memakai token dan komponen di [Design System](../03-design/01-design-system.md). Jangan menunggu desain final dan jangan berhenti untuk memutuskan konsep halaman. |
| RULE-008 | **Data:** sebelum task hosting (TASK-031), jangan memakai data nyata dan jangan mengurus data nyata lebih awal. Pakai data dummy yang bertanda jelas (Instrumen berslug `demo-`, akun `example.test`, kontak krisis `dummy`). Data nyata diurus di TASK-030. |

## Git

| ID | Aturan |
|---|---|
| RULE-010 | Satu branch saja: `main`. Kerja langsung di `main`. |
| RULE-011 | Alur setiap update: commit, lalu push. Tanpa branch, pull request, CI, atau hook. |
| RULE-012 | Pesan commit MUST selalu dalam bahasa Inggris, singkat dan jelas (misalnya `add login page`). |
| RULE-013 | `.env`, kunci, cadangan database, berkas ekspor data AI, dan file SQL tidak boleh masuk repo. |
| RULE-014 | **Dokumentasi.** Dokumen proyek web berada di `docs/`. Karena repo dapat diakses publik, dokumen tidak boleh memuat rahasia, nama akun server, path hosting, atau daftar celah yang belum ditutup. Dokumen proyek mobile disimpan terpisah. |

## Kode

| ID | Aturan |
|---|---|
| RULE-020 | PHP mengikuti gaya Laravel; tipe parameter dan return eksplisit; `declare(strict_types=1);` pada kelas baru. |
| RULE-021 | TypeScript `strict: true`; hindari `any` dan `@ts-ignore`. |
| RULE-022 | Controller tipis: validasi lewat FormRequest, logika di Action atau Service. Tanpa query kompleks atau aturan bisnis di controller dan komponen React. |
| RULE-023 | Semua input pengguna divalidasi di server, meskipun sudah divalidasi di klien. |
| RULE-024 | Komponen React: fungsi dengan props bertipe, satu komponen per file, `PascalCase`; halaman di `Pages/`, komponen bersama di `Components/shared`. |
| RULE-025 | Tabel jamak snake_case, kelas `PascalCase`, variabel `camelCase`, konstanta `UPPER_SNAKE`. Identifier berbahasa Inggris, teks untuk pengguna Bahasa Indonesia. |
| RULE-026 | Konstanta produk (batas pesan, batas mood, versi consent, kontak bantuan) hanya dari `config/relaxboss.php`. |
| RULE-027 | Tidak ada kode mati, `console.log`, atau `dd()` yang tertinggal saat push. |

## Arsitektur dan Data

| ID | Aturan |
|---|---|
| RULE-030 | Pemanggilan Groq hanya lewat `ChatCompletionClient` (yang memakai `GroqKeyManager`); dilarang memanggil `Http` ke Groq dari tempat lain. |
| RULE-031 | Migration ditulis **per task fitur**, bukan sekaligus. Satu perubahan per file, wajib ada `down()`. Migration yang sudah dijalankan di produksi tidak diubah. |
| RULE-032 | Isi sensitif (Percakapan, catatan mood, jawaban Asesmen, jawaban PFA, rekomendasi dan ringkasan AI) wajib memakai cast `encrypted` sesuai [Database Schema](../02-engineering/04-database-schema.md). |
| RULE-033 | Query data pengguna wajib lewat relasi pemilik (`$user->moodEntries()` dan sejenisnya; tidak ada kelas Policy); dilarang `Model::find($id)` pada data pribadi tanpa pemeriksaan pemilik. |
| RULE-034 | Tidak ada queue worker, WebSocket, atau proses permanen. Pekerjaan terjadwal hanya lewat `schedule:run`. |
| RULE-035 | Waktu disimpan UTC; tanggal Mood Entry dihitung WIB hanya lewat `Support/Wib.php`. |
| RULE-036 | **Prompt AI milik founder.** Isi `resources/prompts/*.system.md` ditulis founder dari prompt yang sudah dimilikinya. Kode hanya menyediakan `PromptLoader`, konfigurasi `ai.features`, dan berkas placeholder bertanda `[PLACEHOLDER]` sampai prompt asli dimasukkan. Tiap fitur AI punya prompt sendiri. Teks pengguna (pesan chat, jawaban PFA) diperlakukan sebagai data, bukan instruksi. |

## Keamanan dan Privasi

| ID | Aturan |
|---|---|
| RULE-040 | Dilarang mencatat di log: isi pesan, catatan mood, jawaban Asesmen, jawaban PFA, rekomendasi AI, email, sandi, API key (termasuk pratinjaunya). Log hanya kode, ID, fitur, nomor urut key, model, dan durasi. Token API mobile mentah juga tidak boleh masuk log atau respons selain saat diterbitkan. |
| RULE-041 | Dilarang mengirim nama, email, ID pengguna, atau kampus ke penyedia AI. Hanya isi percakapan (atau hasil Asesmen) dan jurusan (bila diisi) yang boleh dikirim. |
| RULE-042 | **Akses admin:** boleh membaca (hanya baca) isi percakapan dan rekomendasi AI Asesmen, **tanpa identitas** pemilik: tanpa nama, email, ID, jurusan, kampus; ID semu; hanya tanggal (tanpa jam); query tanpa relasi ke `users`; setiap pembukaan dicatat di `admin_access_logs`. Admin dilarang melihat catatan mood, jawaban Asesmen per butir, dan jawaban PFA. Agregat untuk kelompok < 5 disamarkan. |
| RULE-043 | Secret hanya di `.env`; dilarang di kode, commit, tangkapan layar, atau pesan error. |
| RULE-044 | Rate limit wajib pada login, registrasi, kirim ulang verifikasi, chat, dan entri mood, serta pada rute API mobile (tamu per IP, bertoken per pengguna). |
| RULE-045 | **Rotasi API key** (keputusan founder, ADR-009): boleh beberapa akun Groq milik founder, pool per fitur. Aturan: cooldown per model; bila semua key terbatas, jangan memaksa key atau mereset cooldown, beralih ke model cadangan lalu respons statis; 401 atau 403 menonaktifkan key sementara dan dihitung sebagai galat; tidak ada key atau pratinjaunya di log. |
| RULE-046 | Hasil Asesmen selalu menyertakan disclaimer "bukan diagnosis" dan jalur ke profesional. |
| RULE-047 | Setelah mengubah prompt AI mana pun atau `resources/crisis/keywords.id.php`, **periksa manual** `resources/crisis/cases.json` (≥ 30 kasus) sebelum push: semua kasus positif harus memicu Crisis Response, baik di chat maupun pada jawaban PFA. |
| RULE-047A | Jawaban PFA MUST diperiksa `CrisisDetector` sebelum dikirim ke AI. Bila terdeteksi krisis, jawaban tidak dikirim ke AI, banner dan kontak bantuan tampil, dan rekomendasi memakai teks statis. |
| RULE-048 | **Pengaman produksi:** aplikasi tidak boleh go-live bila `relaxboss:preflight` gagal (kontak krisis kosong atau dummy, Instrumen `demo-` aktif, akun dummy, prompt masih `[PLACEHOLDER]`, `APP_DEBUG` aktif, `MAIL_MAILER=log`). Klaim UMB yang belum dikonfirmasi tidak ditampilkan. |
| RULE-049 | Klaim publik (kolaborasi UMB, validasi psikolog, jumlah pengguna, enkripsi, ulasan) hanya boleh memuat yang sudah terkonfirmasi dan benar. Teks consent dan Privasi wajib menyebut tinjauan admin tanpa identitas dan persetujuan pelatihan. |

## UI

| ID | Aturan |
|---|---|
| RULE-050 | Komponen memakai shadcn dan token di `app.css`; dilarang nilai heksadesimal, `rgb()/hsl()`, palet bawaan Tailwind (mis. `red-500`), `bg-white` atau `bg-black`, dan kelas `.rb-*` langsung di komponen atau view. Warna transparan atau bayangan diturunkan dari token (`color-mix` atau pengubah opasitas), bukan angka terpisah. |
| RULE-051 | Satu library ikon (Lucide). Tidak menambah library ikon, chart, atau animasi tanpa catatan di [Architecture Overview](../02-engineering/01-architecture.md). |
| RULE-052 | Teks pada permukaan pastel MUST memakai `--text` navy; jangan mengandalkan warna saja untuk status atau makna. Pengecualian hanya jika kontras terukur dan dicatat di Design. |
| RULE-053 | Setiap layar punya status memuat, kosong, galat, dan sukses ([Design System](../03-design/01-design-system.md)). |
| RULE-054 | Teks UI diambil dari bank teks [Design System](../03-design/01-design-system.md) bila ada; teks baru mengikuti nada yang sama. |
| RULE-055 | Label, fokus keyboard, dan kontras diperiksa saat mengerjakan UI. |

## Dependency

| ID | Aturan |
|---|---|
| RULE-060 | Menambah paket cukup dicatat dengan alasan satu kalimat di [Architecture Overview](../02-engineering/01-architecture.md). Paket di daftar "Tidak dibawa" (termasuk Socialite dan paket test) tidak ditambahkan tanpa alasan tercatat. Sanctum sudah dipasang dengan alasan tercatat di [Architecture Overview](../02-engineering/01-architecture.md) (ADR-M02). |

## Ekspor dan Pelatihan Data

| ID | Aturan |
|---|---|
| RULE-070 | Ekspor data AI hanya lewat perintah Artisan `relaxboss:export-ai-data` (tanpa jadwal) dan unduhan Excel di Admin (`POST /admin/monitoring/ekspor`, satu-satunya route web ekspor; TASK-057), hanya pengguna dengan `ai_training_consent_choice = granted`, tanpa nama, email, ID, jurusan, kampus; ID record acak per ekspor; kontak krisis diganti penanda. Berkas ekspor non-publik, tidak masuk repo, dihapus setelah dipakai. Unduhan Excel dibuat saat itu juga di `storage/app/private/exports`, dihapus setelah dikirim, dan setiap unduhan dicatat di `admin_access_logs` (`ai_export`). Unduhan Excel adalah pengecualian terbatas atas RULE-042 (admin tidak melihat jawaban per butir dan jawaban PFA): isinya hanya dari pengguna `granted` dan tanpa identitas, tetapi **semua akun admin** dapat mengunduhnya. |
| RULE-071 | Persetujuan pelatihan terpisah dari consent AI: tanpa nilai awal (pengguna wajib memilih), penolakan tidak mengurangi akses ke fitur, dapat diubah kapan saja, dan teks menyebut bahwa percakapan krisis ikut diekspor dan data yang sudah diekspor tidak bisa ditarik. |
| RULE-072 | Fitur AI baru MUST mendaftarkan eksportirnya lewat kontrak `AiDataExporter` dan `config/relaxboss.php`, bukan perintah ekspor baru. |
| RULE-073 | Data hasil ekspor tidak dipakai melatih model sebelum ditinjau manual dan sebelum OQ-5 (telaah hukum) dijawab. |

## API Mobile

| ID | Aturan |
|---|---|
| RULE-080 | API mobile (`/api/v1`) hanya lapisan tipis di atas Action dan Service yang sama dengan web: controller di `Http/Controllers/Api/V1`, validasi lewat FormRequest, respons lewat API Resource, galat seragam `{ "error": { "code", "message" } }`. Aturan rinci klien dan API mobile ada di dokumen mobile (Architecture-M, Rules-M). |
| RULE-081 | Aksi tulis API butuh token Sanctum dan email terverifikasi (`api.verified`). Teks consent, batas, dan kontak bantuan dibaca dari `config/relaxboss.php` lewat `ConsentInfo` dan `CrisisContactList`, tidak digandakan di klien maupun kode. CORS tetap mati (klien hanya aplikasi native). |

## Definition of Done

Sebuah task selesai bila:
1. Perilaku sesuai FR yang dirujuk dan sudah dicoba manual di lokal (alur utama dan kasus gagal yang disebut di Task Board).
2. Tidak ada data sensitif di log (RULE-040) dan `npm run build` berhasil (bila task menyentuh JS atau CSS).
3. Dokumen terkait dan [Status & Roadmap](../01-product/02-roadmap.md) sudah diperbarui (RULE-005).
4. Sudah di-commit dan di-push ke `main`.

Tidak ada syarat test, CI, atau staging.

## Daftar Larangan Cepat

Jangan: menambah fitur di luar PRD, menggandakan teks consent atau kontak bantuan di klien, memanggil Groq langsung, mencatat isi pesan atau key di log, mengirim identitas atau kampus ke AI, membuka identitas atau data pribadi untuk admin, mengekspor data tanpa persetujuan, memakai warna langsung di komponen, mengubah migration yang sudah di produksi, menunggu desain final atau memakai data nyata sebelum waktunya, memasukkan rahasia atau detail server ke dokumen, menebak saat dokumen ambigu.

## Asumsi

- A-1: Aturan ini berlaku untuk founder sebagai pengembang tunggal; bila ada kontributor lain, berlaku sama.
- A-2: Pint dan ESLint boleh dijalankan manual di lokal, tetapi bukan gerbang.
