# Arsip: Riwayat Perubahan Dokumen

> Change log lama dari setiap dokumen.

[← Indeks dokumentasi](../README.md)

## Daftar Isi

- [Product Requirements](#product-requirements)
- [Architecture](#architecture)
- [Database Schema](#database-schema)
- [Design](#design)
- [Engineering Guidelines](#engineering-guidelines)

## Product Requirements

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.14 | 2026-11-27 | FR-030: ekspor Excel dari Admin (TASK-057) dengan pilihan semua data atau rentang tanggal; "ekspor Excel" dikeluarkan dari daftar tidak dikerjakan (ekspor PDF tetap tidak). |
| 1.13 | 2026-11-24 | FR-010: kotak Rekomendasi AI tetap dengan animasi menunggu dan efek mengetik; kartu rekomendasi statis tidak lagi diganti kartu AI di tengah jalan (TASK-056, keputusan founder 2026-11-24). |
| 1.12 | 2026-11-23 | FR-041 (Buku harian, TASK-053): membaca, mengubah, dan menghapus catatan di web; FR-040: kertas dapat digeser kembali dengan roda mouse dan jari. Keputusan founder 2026-11-23 (bentuk: kertas per halaman, satu keluarga dengan Ruang tulis). |
| 1.11 | 2026-11-23 | FR-040 (Ruang tulis, TASK-052): kertas bergaris dengan kotak bercahaya yang mengikuti huruf, lampu pada baris aktif, kertas naik seperti mesin tik, dan mode Ruang sunyi; FR-011 menunjuk ke FR-040. Keputusan founder 2026-11-23. |
| 1.10 | 2026-11-21 | FR-011: batas catatan Mood Entry naik dari 500 ke 1.500 karakter (`mood_note_max_chars`), mengikuti buku harian di aplikasi mobile (TASK-M078). Tampilan baca catatan di web belum ada. |
| 1.9 | 2026-11-06 | Doc Sync dengan kode (HEAD `9afd27c`): FR-012 disesuaikan (tanpa rincian harian), FR-033 s.d. FR-035 (profil dan foto, ganti sandi, tambah admin), FR-036/037 (nudge), FR-038 (pengumuman), FR-039 (API mobile); admin tidak lagi "tunggal"; status hosting dan OQ-2/OQ-3. |
| 1.8 | 2026-10-28 | FR-036–037: notifikasi dalam aplikasi, opt-in, jam mood 06–23 WIB, dan jumlah lonceng. |
| 1.7 | 2026-10-28 | FR-021: pencarian judul/kategori `?q=`, paginasi bernomor, `noindex` hasil pencarian; FR-022: tim/pembimbing dan jejak acara Tentang dari konfigurasi dengan izin. |
| 1.6 | 2026-10-27 | FR-021: tautan Artikel dari Dashboard; profil dan foto profil. |
| 1.5 | 2026-10-20 | FR-032: Admin Artikel. |
| 1.4 | 2026-10-20 | FR-021 dan US-013: artikel edukasi publik. |
| 1.3 | 2026-10-10 | FR-001: persetujuan membaca Ketentuan dan Privasi saat daftar. |
| 1.0–1.2 | 2026-10-04 | Reset PRD; fokus mahasiswa, alur inti, privasi, consent, AI, dan Doc Sync. |

## Architecture

| Versi | Tanggal | Ringkasan |
|---|---|---|
| 1.91 | 2026-12-12 | TASK-P070 **Done** atas konfirmasi founder (uji Postman dan uji manual lolos semua); label bagian 5 (Fase 2) menjadi. Hanya dokumen. |
| 1.92 | 2026-12-14 | TASK-P090: entitas sinkron `note`. Belum dijalankan. |
| 1.90 | 2026-12-12 | TASK-P070 (Relaxplan, Fase 2): kontrak sinkron memuat entitas `focus_session`, `start_time` dan `end_time` pada tugas, dan kolom Pomodoro pada pengaturan (bagian 5); `PruneSyncData` membersihkan sesi fokus. Belum diuji founder. |
| 1.84 | 2026-12-10 | TASK-P013 (Relaxplan): `POST /api/v1/relaxplan/split` (API-P003), limiter `relaxplan-split`, `SplitTask`, `TaskSplitPlanner`, `TaskSplitTextWriter`, `SplitQuota`; TASK-P014 terverifikasi founder. |
| 1.85 | 2026-12-11 | TASK-P022 (Relaxplan): consent AI Relaxplan terpisah (API-P010, middleware `relaxplan.consent`) menggantikan penahan `ai.consent` di `POST /relaxplan/split`; TASK-P013 Done. Belum diuji founder. |
| 1.86 | 2026-12-11 | TASK-P022 Done (dikonfirmasi founder). TASK-P018 (Relaxplan): berkas prompt `todo-split.system.md` terisi (versi `2026-12-11.1`, ditulis asisten) menggantikan placeholder; `docs/postman/p018-check.php`. Tanpa perubahan kode, migration, atau rute. Menunggu uji founder. |
| 1.87 | 2026-12-11 | TASK-P018 Done (dikonfirmasi founder); paragraf prompt ditandai terverifikasi. Hanya docs. |
| 1.88 | 2026-12-12 | TASK-P015 (Doc Sync Relaxplan): bagian 5 memuat kontrak API-P001, P002, P003, P010 (dicocokkan dengan kode, termasuk kode galat kursor 410 dan 422, aturan `minutes_per_day` rencana 15..720 vs `/split` 1..1440, batas waktu AI); bagian 4 memuat berkas Relaxplan; 6.5 memuat fitur `todo`; bagian 10 tidak lagi menyebut prompt placeholder; Sanctum tercatat terpasang (13, ADR-013; OQ-19 ditutup). Hanya docs. |
| 1.83 | 2026-12-10 | TASK-P014 (Relaxplan): `AiFeature::Todo`, pool `GROQ_KEYS_TODO`, `ai.features.todo`, berkas prompt placeholder, `limits.relaxplan` di `GET /config`, label statistik admin. |
| 1.82 | 2026-12-09 | TASK-P017 (Relaxplan): `min_app_version` di `GET /api/v1/config` dipilih per aplikasi lewat `X-App-Id` (bagian 10). |
| 1.81 | 2026-12-08 | TASK-P016 (Relaxplan): perintah `relaxplan:prune-tombstones` (`App\Console\Commands\PruneRelaxplanTombstones`, logika di `App\Actions\Relaxplan\PruneSyncData`) dijadwalkan harian 03:30 WIB di `routes/console.php`; `config/relaxboss.php` blok `relaxplan.sync` mendapat `mutation_days` (30). `DeleteUserAccount` tidak berubah perilaku (cascade FK sudah mencakup `relaxplan_*`); hanya docblock. |
| 1.80 | 2026-11-27 | TASK-057: ekspor Excel dari Admin (bagian 9). Revisi TASK-056: efek mengetik tidak lagi reset di tiap render (`useTypewriter` memakai kunci isi, `Result` memoize `texts`). |
| 1.79 | 2026-11-24 | TASK-056 (kotak Rekomendasi AI tetap, SCR-014): hanya frontend. `AiRecommendationCard` ditulis ulang menjadi kotak berfase (`consent`, `context`, `loading`, `error`, `ready`); `lib/typewriter.ts` (jadwal ketikan murni dan `useTypewriter` berbasis `requestAnimationFrame`, per titik kode); `resources/css/ai.css`; `useAiRecommendation` menambah `fresh` pada hasil yang baru tiba; `Riwayat/Show.tsx` menghitung fase tunggal dan menampilkan rekomendasi statis sebagai cadangan di bawah kotak AI. API-010 dan perilaku server tidak berubah. Tanpa migration dan tanpa paket baru. (belum diverifikasi: kode 2026-11-24 (TASK-056), menunggu uji manual di browser dengan AI sungguhan) |
| 1.78 | 2026-11-23 | TASK-053 (Buku harian, SCR-030): `MoodJournalController` (`index`, `edit`, `update`, `destroy`) memakai `MoodJournal` dan `UpdateMoodEntry` yang sama dengan API mobile; rute `GET /app/mood/buku` (`app.mood.journal`), `GET /app/mood/{entry}/ubah` (`app.mood.entries.edit`), `PATCH /app/mood/{entry}` (`throttle:mood`) dan `DELETE /app/mood/{entry}`, semua `whereNumber`, entri dicari lewat relasi pemilik (RULE-033, 404 bila bukan miliknya); `App\Http\Requests\App\UpdateMoodEntryRequest` (catatan wajib); `IndexMoodJournalRequest` dipakai bersama API; status toast `mood-updated` dan `mood-deleted`; `Mood/Write` menerima `editing`. TASK-055: `GET /api/v1/config` (API-M007) mengirim `limits.mood_note_max_chars`. Frontend: `Pages/App/Mood/Journal.tsx`, `Components/shared/JournalSheet.tsx` (CMP-050), tipe `JournalEntryData` di `lib/mood.ts`, `monthLabel` di `lib/writing.ts`, `WritingPaper` menggeser kertas dengan roda dan jari (`panBy`, pointer events, `touch-action: none`). Tanpa migration dan tanpa paket baru. (belum diverifikasi: kode 2026-11-23 (TASK-053, TASK-055 dan geser kertas), menunggu `npm install` dan uji manual di browser) |
| 1.77 | 2026-11-23 | TASK-052 (Ruang tulis, SCR-029): rute `GET /app/mood/tulis` (`MoodController::write`, nama `app.mood.write`), `MoodPresenter::quota` (batas dan sisa tanpa memuat grafik); `POST /app/mood` mengembalikan galat batas harian ke halaman asal (`back()`) supaya tulisan tidak hilang; `Mood/Index` tidak lagi menerima `note_max_chars`. Frontend: `Pages/App/Mood/Write.tsx`, `Components/shared/WritingPaper.tsx` (CMP-048) dan `QuietRoom.tsx` (CMP-049), `lib/writing.ts`, `resources/css/writing.css` (`@property` untuk posisi kotak dan lampu); paket baru `@fontsource/patrick-hand` (alasan: tulisan tangan yang sama dengan aplikasi mobile, lokal tanpa CDN; RULE-060). Tanpa migration dan tanpa perubahan API mobile. (belum diverifikasi: kode 2026-11-23 (TASK-052), menunggu `npm install`, uji manual di browser) |
| 1.76 | 2026-11-21 | TASK-M078 (buku harian mobile): `mood_note_max_chars` 500 menjadi 1500 (berlaku juga di web), `mood_journal_per_page` 10; API-M020 `GET /api/v1/mood-journal`, API-M021 `PATCH` dan API-M022 `DELETE /api/v1/mood-entries/{entry}` (controller `MoodJournalController`, `MoodEntryUpdateController`, `MoodEntryDestroyController`; Action `UpdateMoodEntry`; service `MoodJournal`; request `IndexMoodJournalRequest`, `UpdateMoodEntryRequest`). Entri dicari lewat relasi pemilik (RULE-033), 404 bila bukan miliknya. Kontrak rinci di Architecture-Mobile. Tanpa migration dan tanpa paket baru. |
| 1.75 | 2026-11-18 | TASK-051 (revisi 5: bahasa lebih santai, `CasualRegister`, tanpa emoji; revisi 4: hasil uji penguji, penutup dan pembuka berulang dideteksi dan dibuang, balasan tiga lapis, contoh prompt dibersihkan dari "aku nyimak"; revisi 3: kejelasan cerita dari seluruh riwayat, jendela riwayat 30 dan 16 pesan; revisi 2: balasan lebih panjang, validasi beruntun dideteksi dari isi, fokus bergilir): 6.3 (format keluaran terstruktur), 6.3a baru (ritme percakapan), versi prompt `2026-11-19.3` (dokumen sebelumnya tertinggal di `2026-10-27.1`), `ChatContext`; tanpa paket dan migration baru. |
| 1.74 | 2026-10-29 | Doc Sync TASK-047–049: struktur folder (ikon, manifest, partial `head-icons`, komponen tabel admin), catatan bagian 11 dan 13; tanpa paket baru dan tanpa perubahan route atau perilaku. |
| 1.73 | 2026-10-28 | Doc Sync TASK-031: bagian 12 (cron satu baris dan catatan UTC, pengalihan HTTPS di `public/.htaccess`, setelan PHP hosting); tanpa paket baru. |
| 1.72 | 2026-10-28 | Doc Sync TASK-044–046: NotificationFeed, preferensi, pengumuman, route, ADR-019; tanpa paket baru. |
| 1.71 | 2026-10-28 | Doc Sync: pencarian/paginasi artikel, konfigurasi tim/acara Tentang, ikon HELP kustom; tanpa dependency baru. |
| 1.70 | 2026-10-27 | Doc Sync: ActionTile/NotchCorner/InfoItem/InlineNote/EmptyState; Radix Toast menggantikan `sonner`; `ContentPurger` dan `relaxboss:purge-content`; tautan Artikel Dashboard; prompt `2026-10-27.1`; tanpa dependency baru. |
| 1.67–1.69 | 2026-10-26–27 | Kit shadcn dan tampilan halaman pengguna/Admin diselaraskan; perbaikan CSP, token, dan komponen. |
| 1.40–1.66 | 2026-10-13–26 | Audit keamanan, preflight, backup, artikel, dan desain ulang UI bertahap. Detail historis ada di [Status & Roadmap](../01-product/02-roadmap.md). |
| 1.0–1.39 | 2026-10-04–13 | Fondasi aplikasi, auth, Asesmen, Mood, RelaxMate, Admin, consent, ekspor, dan desain awal. |

## Database Schema

| Versi | Tanggal | Ringkasan |
|---|---|---|
| 1.24 | 2026-12-12 | TASK-P070 **Done** atas konfirmasi founder (uji Postman dan uji manual lolos semua); label implementasi Fase 2 menjadi. Hanya dokumen. |
| 1.25 | 2026-12-14 | TASK-P090: tabel `relaxplan_notes` (ENT-P08). Belum dijalankan founder. |
| 1.29 | 2026-12-19 | TASK-P130: `relaxplan_tasks.is_important` dan `is_urgent` (boolean nullable; migration `2026_12_19_000034`). Belum dijalankan founder. |
| 1.28 | 2026-12-18 | TASK-P121: tabel `relaxplan_sleep_logs` (ENT-P12), migration `2026_12_18_000033`. Belum dijalankan founder. |
| 1.27 | 2026-12-17 | TASK-P099: tabel `relaxplan_attachments` (ENT-P09, daftar putih diperluas ke xlsx dan docx) dan `relaxplan_links` (ENT-P11), migration `2026_12_17_000032`. Belum dijalankan founder. |
| 1.23 | 2026-12-12 | TASK-P070 (Relaxplan, Fase 2): tiga migration `2026_12_12_000026` sampai `000028` (`start_time`, `end_time` pada tugas; tabel `relaxplan_focus_sessions`, ENT-P07; kolom Pomodoro pada pengaturan). Belum dijalankan founder. |
| 1.20 | 2026-12-10 | TASK-P013: arti kolom `relaxplan_split_requests` dan cara kuota dihitung. Tanpa migration. |
| 1.22 | 2026-12-12 | TASK-P015 (Doc Sync): catatan validasi `relaxplan_plans.minutes_per_day` (15..720) dan bahwa data pull tidak memuat `created_at` (OQ-P20). Tanpa migration. |
| 1.21 | 2026-12-11 | TASK-P022: migration `2026_12_11_000025` menambah `relaxplan_ai_consent_at` dan `relaxplan_ai_consent_version` (nullable) di `users`; `down()` menghapusnya. |
| 1.19 | 2026-12-08 | TASK-P016 (Relaxplan): retensi `relaxplan_*` dan hapus akun ditulis di bagian 4 dan 5 (`relaxplan:prune-tombstones`, cascade `DELETE users`). Tanpa migration. |
| 1.18 | 2026-12-06 | TASK-P010 Done: migration `relaxplan_*` terverifikasi (`migrate` dan `migrate:rollback` lulus di lokal). Tidak ada perubahan skema. |
| 1.17 | 2026-12-06 | TASK-P010: tujuh tabel `relaxplan_*` (bagian 3, Tabel Relaxplan); tanpa cast `encrypted` untuk tabel ini (OQ-S1). |
| 1.16 | 2026-11-27 | ENT-011: `resource_type` bertambah `ai_export` (unduhan ekspor Excel, TASK-057). Tanpa migration (kolom string). |
| 1.15 | 2026-11-21 | ENT-006: batas `note` 500 menjadi 1.500 karakter (config saja, tanpa migration; kolom `text` cukup untuk nilai terenkripsi). Entri boleh diubah dan dihapus pemiliknya lewat API mobile (TASK-M078); `updated_at` dipakai sebagai penanda "diedit". |
| 1.14 | 2026-10-28 | ENT-013 preferensi notifikasi dan ENT-014 pengumuman; migration dan model dicatat. |
| 1.13 | 2026-10-28 | ENT-014 `announcements` tanpa slug, status draf/terbit, indeks status dan waktu terbit. |
| 1.12 | 2026-10-27 | ENT-001 `avatar_updated_at`; seed artikel asli dicatat pada bagian 6. |
| 1.11 | 2026-10-20 | ENT-012 dan implementasi tabel artikel. |
| 1.3–1.10 | 2026-10-05–20 | Implementasi tabel inti, consent, monitoring, dan ekspor; tidak ada perubahan skema pada beberapa revisi. |
| 1.0–1.2 | 2026-10-04 | Skema dirancang ulang untuk mahasiswa, Asesmen, Mood, RelaxMate, dan privasi. |
| 1.26 | 2026-12-14 | TASK-P091: `relaxplan_notes.is_pinned` (migration `2026_12_14_000030`). Belum dijalankan. |
| 1.30 | 2026-12-19 | TASK-P136: `relaxplan_settings.theme` (migration `2026_12_19_000036`). Belum dijalankan. |
| 1.31 | 2026-12-21 | TASK-P158: tabel `relaxplan_event_reminders` (ENT-P13), migration `2026_12_21_000037`; `relaxplan_tasks.repeat_rule`, migration `2026_12_21_000038`. Belum dijalankan founder. |

## Design

| Versi | Tanggal | Ringkasan |
|---|---|---|
| 1.80 | 2026-11-24 | SCR-014: kotak Rekomendasi AI tetap dengan animasi menunggu dan efek mengetik, rekomendasi statis menjadi cadangan di bawahnya (TASK-056). (belum diverifikasi: kode 2026-11-24 (TASK-056), menunggu uji manual di browser dengan AI sungguhan) |
| 1.79 | 2026-11-23 | SCR-030 Buku harian dan `CMP-050` JournalSheet (TASK-053); SCR-029: kertas dapat digeser kembali (roda, jari) dan mode ubah; SCR-016: tautan "Buku harian" di kepala halaman. (belum diverifikasi: kode 2026-11-23 (TASK-053, TASK-055 dan geser kertas), menunggu `npm install` dan uji manual di browser) |
| 1.77 | 2026-11-23 | SCR-029 Ruang tulis (TASK-052), `CMP-048` WritingPaper dan `CMP-049` QuietRoom; SCR-016: kolom catatan dipindah ke Ruang tulis, kartu Catat mood mendapat tombol "Tulis di Ruang tulis". Kontras diukur dan dicatat (RULE-052). (belum diverifikasi: kode 2026-11-23 (TASK-052), menunggu `npm install`, uji manual di browser) |
| 1.78 | 2026-11-23 | Revisi Ruang tulis dan Ruang sunyi (TASK-054): ruang sunyi gelap dengan lampu baca di pojok, kertas tanpa batang gulir yang naik sendiri, pencetak huruf di bawah baris aktif dengan sorotan segitiga terbalik (`CMP-048`, `CMP-049`, SCR-029). (belum diverifikasi: diperiksa di Chromium lewat harness (komponen asli), belum di perangkat nyata dan alur penuh Inertia) |
| 1.76 | 2026-11-21 | SCR-016: penghitung catatan mengikuti `note_max_chars` (kini 1.500, TASK-M078); tanpa perubahan tampilan. |
| 1.75 | 2026-10-29 | Doc Sync TASK-049: ikon tab dan web app (bagian 2 catatan `theme-color`, bagian 10); OQ-18 selisih tabel token dan `app.css`. |
| 1.74 | 2026-10-29 | Doc Sync TASK-048: CMP-047 (komponen tabel admin bersama), CMP-012 dan CMP-040 diperbarui, `MonitoringFilter` dan `MonitoringPager` dihapus. |
| 1.73 | 2026-10-28 | Doc Sync TASK-047: `Logo` prop `compact` (CMP-011), `LogoutButton` `className` (CMP-018), jarak label `MoodRangeChart` (CMP-006), pola tata letak responsif (bagian 5 dan 9). |
| 1.72 | 2026-10-28 | Doc Sync TASK-044–046: NotificationBell, feed notifikasi, pengaturan Akun, Admin Pengumuman. |
| 1.71 | 2026-10-28 | Doc Sync: CMP-044 pagination, pencarian artikel, Mood Tracker 7/30 hari bersamaan, Tentang (tim/Circumplex/acara), ikon HELP, dan redesain Privasi/Ketentuan. |
| 1.70 | 2026-10-27 | Doc Sync: token navy dan `--surface-alt: #EEF2F8`; badge mist; CMP-009 InlineNote, CMP-010 EmptyState, CMP-013 Radix Toast, CMP-041 NotchCorner, CMP-042 ActionTile, CMP-043 InfoItem; pembaruan Beranda, Dashboard, Asesmen, Mood Tracker, Akun, halaman Publik, dan teks auth. |
| 1.67–1.69 | 2026-10-26–27 | Kit shadcn diselaraskan ke halaman Publik, Area Aplikasi, dan Admin; CMP-022–040; latar putih; perbaikan komponen dan aksesibilitas. |
| 1.20–1.66 | 2026-10-09–26 | Desain final Beranda, token warna, animasi, dan desain ulang bertahap halaman pengguna serta Admin. Rincian lama dipertahankan di riwayat Task Board [Status & Roadmap](../01-product/02-roadmap.md). |
| 1.0–1.19 | 2026-10-04–08 | Fondasi token, halaman, dan komponen awal. |

## Engineering Guidelines

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.7 | 2026-11-27 | RULE-070: ekspor Excel dari Admin (TASK-057) menjadi route web ekspor satu-satunya; pengecualian terbatas atas RULE-042 dicatat. |
| 1.6 | 2026-11-06 | Doc Sync: RULE-014 (contoh `.env`), RULE-033 (tanpa Policy), RULE-040/044 (token dan rute API), RULE-060 (Sanctum dipasang), bagian 9 API Mobile (RULE-080, RULE-081). |
| 1.5 | 2026-10-27 | RULE-052 diringkas: teks navy `--text` di atas pastel; pembaruan status dokumen dan alur Doc Sync. |
| 1.4 | 2026-10-26 | Audit kontras dan larangan warna langsung diperluas. |
| 1.0–1.3 | 2026-10-04–10 | Aturan dasar workflow, keamanan, data dummy, consent, dan Doc Sync. |
