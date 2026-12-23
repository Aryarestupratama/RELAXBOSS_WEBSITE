# RelaxBoss - Architecture
Version: 2.00 | Status: Draft | Last updated: 2026-12-21
Depends on: PRD v1.7, Schema v1.12 | Owner: Founder (solo developer)

Label: `[Verified]` ada sumber, `[Inference]` kesimpulan, `[Assumption]` asumsi yang bisa diubah. Kedalaman: **Lite**.

---

## 1. Prinsip

1. **Satu monolit, satu repo, satu deployment.** Cocok untuk satu developer dan shared hosting.
2. **Logika bisnis di Action/Service, bukan di controller.** Controller tipis agar kelak controller API mobile memakai Service yang sama.
3. **Tanpa proses yang berjalan terus.** Tidak ada WebSocket, queue worker, atau SSR Node di server.
4. **Data sensitif diperlakukan paling hati-hati:** diminimalkan, dienkripsi di level aplikasi, tidak pernah masuk log.
5. **Sederhana dulu.** Founder membangun sendiri, langsung di `main`, tanpa PR, CI, atau test otomatis (`Rules.md`). Dokumen proyek di luar repo. Hosting dikerjakan paling akhir.
6. **Setiap dependency punya alasan satu kalimat** (bagian 12).

---

## 2. Stack

| Lapisan | Pilihan | Alasan | Label |
|---|---|---|---|
| Bahasa server | PHP 8.3 | Versi minimum Laravel 13, tersedia di hosting | `[Verified]` persyaratan Laravel 13; dikunci dengan `config.platform.php = 8.3.0` di `composer.json` agar lockfile cocok dengan hosting |
| Framework | Laravel 13 | Ekosistem lengkap, sudah dikuasai | `[Verified]` |
| Penghubung | Inertia 3 (`inertiajs/inertia-laravel`, `@inertiajs/react`) | SPA tanpa API terpisah, satu auth | `[Verified]` |
| UI | React 19, TypeScript (strict) | Tipe aman, nilai plus portofolio | Versi sesuai lockfile |
| Bundler | Vite 8 + `laravel-vite-plugin` | Standar Laravel | `[Verified]` |
| Styling | Tailwind 4 + shadcn/ui (Radix) | Konsisten, dapat disesuaikan | Versi sesuai lockfile |
| Database | MySQL 8 atau MariaDB 10.x, utf8mb4 | Umum di shared hosting | `[Assumption]` (OQ-A1) |
| Halaman publik | Blade + Tailwind (CSS dari Vite) | SEO tanpa SSR Node (ADR-002) | Keputusan |
| AI | Groq API (kompatibel OpenAI) lewat Laravel `Http` client | Cepat, free plan | ADR-003, ADR-004, ADR-009 |
| Email | SMTP dari mail hosting | Keputusan founder | ADR-012 |

---

## 3. Konteks dan Container

```mermaid
flowchart LR
  U["Mahasiswa (HP / laptop)"] -->|HTTPS| W["Aplikasi Laravel 13 di shared hosting"]
  A["Admin (founder)"] -->|HTTPS| W
  W --> DB[("MySQL / MariaDB")]
  W -->|"SMTP"| M["Mail hosting"]
  W -->|"HTTPS, timeout 20 dtk, rotasi key"| G["Groq API"]
  S["Google Search Console"] -.->|"sitemap.xml"| W
  F["Founder (SSH)"] -->|"artisan: ekspor, preflight"| W
```

| Bagian | Teknologi | Fungsi |
|---|---|---|
| Halaman Publik | Blade | Beranda, info Asesmen, Tentang, Konsultasi, Privasi, Ketentuan |
| Area Aplikasi | Inertia + React | Auth, Dashboard, Asesmen, Mood Tracker, RelaxMate, Akun |
| Admin | Inertia + React (`/admin`) | Kelola Asesmen, pengguna, statistik, monitoring tanpa identitas |
| Domain | Actions, Services | Logika bisnis, tanpa tahu HTTP |
| Scheduler | cron `schedule:run` tiap menit | Pembersihan, pencadangan |
| Perintah Artisan | `relaxboss:export-ai-data`, `relaxboss:preflight` | Ekspor data AI dan pengaman produksi; hanya dijalankan founder lewat SSH |

---

## 4. Struktur Folder

```
app/
  Actions/{Auth,Assessment,Mood,Chat,Account,Admin,Notification,Relaxplan}/   # satu kelas = satu use case; Relaxplan: ApplySyncMutations, PullSyncChanges, SplitTask, GrantRelaxplanAiConsent, SeedDefaultCategories, PruneSyncData
  Services/
    Assessment/{ScoringService,ScoringRangeValidator,AttemptPresenter,PublicAssessmentPresenter,RecommendationService}.php
    Admin/{AdminStatsService,AssessmentAdminPresenter}.php
    Chat/{ChatbotService,ContextBuilder,CrisisDetector,ActionSuggestionService}.php
    Ai/{GroqKeyManager,GroqClient,PromptLoader}.php    # GroqClient mengimplementasikan ChatCompletionClient
    Export/{AiDataExporterRegistry,ContactScrubber,ChatExporter,AssessmentExporter}.php
    Article/{ArticleRenderer,PublicArticlePresenter,ArticleClaimScanner}.php
    Notification/NotificationFeed.php
    Relaxplan/{TaskSplitPlanner,TaskSplitTextWriter,TaskSplitTextParser,SplitQuota,RelaxplanConsentInfo}.php   # API mobile Relaxplan (bagian 5, Relaxplan)
    Admin/ArticleAdminPresenter.php                    # daftar dan formulir Admin Artikel (TASK-034)  # artikel Publik (FR-021)
    Backup/DatabaseBackup.php                          # cadangan database harian (TASK-031)
    Preflight/ProductionReadiness.php                  # pemeriksaan kesiapan produksi (RULE-048), dipakai Preflight dan EnsureProductionSafe
  Actions/Notification/{UpdateNotificationPreferences,DismissNudge,MarkAnnouncementsRead}.php
  Contracts/{ChatCompletionClient,AiDataExporter}.php
  Console/Commands/{ExportAiData,Preflight,BackupDatabase,CheckCrisisCases,PruneRelaxplanTombstones}.php
  DTOs/{...,ExportOptions}.php  Exceptions/
  Enums/{Intent,MoodLevel,ArousalInput,SeverityLevel,UserRole,ConversationStatus,ArticleCategory,ArticleStatus,NotificationKind,AiFeature,RelaxplanEntity}.php
  Support/Wib.php                                      # satu-satunya helper tanggal WIB (RULE-035)
  Support/Relaxplan/{SyncCursor,SyncTime}.php          # kursor buram dan format waktu sinkron Relaxplan
  Http/
    Controllers/{Auth,App,Admin}/                  # API mobile ada di Controllers/Api/V1/ (Relaxplan: Api/V1/Relaxplan/); termasuk NotificationController, NotificationPreferenceController, AnnouncementController; PublicPageController dan SeoController di Controllers/
    Middleware/{EnsureUserIsActive,EnsureUserIsAdmin,EnsureAiConsent,EnsureRelaxplanAiConsent,SecurityHeaders,EnsureProductionSafe}.php
    Requests/                                          # FormRequest untuk semua input (Api/V1/Relaxplan/: PullSyncRequest, PushSyncRequest, SplitTaskRequest)
  Models/  Policies/
config/relaxboss.php                                   # semua konstanta produk
config/inertia.php                                     # menimpa pages.paths ke js/Pages (bagian 11)
database/{migrations,factories,seeders}/
resources/
  css/app.css                                          # token desain (Design.md)
  css/motion.css                                       # pendamping gerak halaman Publik (diimpor app.css)
  js/{app.tsx, public.ts, Pages/{Auth,App,Admin}, Components/{ui,shared}, Layouts, lib, types}   # public.ts: gerak halaman Publik (paket motion)
  views/{layouts/public.blade.php, layouts/partials/head-icons.blade.php, public/, emails/, errors/}   # head-icons: ikon, manifest, theme-color; dipakai layout Publik dan app.blade.php
  prompts/{relaxmate,assessment-recommendation,todo-split}.system.md   # satu prompt per fitur AI; isi milik founder (bagian 6.5)
  crisis/keywords.id.php                               # daftar pemicu krisis
  crisis/cases.json                                    # daftar kasus uji krisis (diperiksa manual, RULE-047)
public/{favicon.ico, manifest.webmanifest}                # identitas tab dan web app (TASK-049)
public/images/{logo-relaxboss.png, icons/*.png, landing/*.webp, about/*.webp, asesmen/*.webp, konsultasi/*.webp, legal/*.webp, auth/*.webp, mood/*.webp}   # aset ilustrasi halaman Publik dan logo (bagian 11)
routes/{web.php, public.php}
routes/console.php                                     # jadwal: cadangan harian 02:00 WIB, auth:clear-resets 03:00 WIB, relaxplan:prune-tombstones 03:30 WIB
.env.production.example                                # contoh .env produksi tanpa rahasia (TASK-031)
README.md                                            # ringkas; dokumen proyek ada di luar repo (RULE-014)
```

**Lapisan:** `Controller -> FormRequest (validasi) -> Action/Service -> Model`. Controller dilarang berisi query kompleks atau aturan bisnis. Model dilarang memanggil HTTP eksternal.

**Komponen bersama terbaru (Doc Sync 2026-10-27):** `Components/ui/notch-corner.tsx` dan padanan Blade `x-ui.notch-corner`; `Components/shared/ActionTile.tsx`, `InfoItem.tsx`, `InlineNote.tsx`, serta `Toaster.tsx`; `Components/ui/toast.tsx` dan `lib/toast.ts`; Blade `x-inline-note` dan `x-empty-state`. `ActionTile` menerima tautan native untuk tujuan Blade. Flash UI dibagi sebagai `{id, status}`. **Tabel admin bersama (TASK-048):** `Components/shared/{DataTable,DataTableCard,TableToolbar,TableSearch,TableFilterTabs,TablePager}.tsx` dan `lib/adminTable.ts` (`ROW_BUTTON`, `MOBILE_CARD`); semua daftar admin memakainya. `ContentPurger` berada di `app/Services/Maintenance`; command `relaxboss:purge-content` dipakai sebelum go-live setelah backup diverifikasi.

---

## 5. Kontrak Route

Semua route berbasis web (Inertia/Blade). Halaman GET dipetakan ke layar di `Design.md`; yang berefek samping diberi ID API.

**Halaman (GET)**

| Path | Layar | Akses |
|---|---|---|
| `/`, `/asesmen`, `/asesmen/{slug}`, `/tentang`, `/konsultasi`, `/privasi`, `/ketentuan` | SCR-001 s.d. SCR-006 (Blade) | Publik |
| `/artikel` (`?kategori=`, `?q=`, 9 per halaman; paginasi bernomor), `/artikel/{slug}` | SCR-024, SCR-025 (Blade) | Publik; hasil pencarian `noindex`, canonical ke daftar artikel |
| `/daftar`, `/masuk`, `/lupa-sandi`, `/reset-sandi/{token}` | SCR-007 s.d. SCR-009 | Tamu |
| `/verifikasi-email` | SCR-010 | Login, belum terverifikasi |
| `/dashboard`, `/app/asesmen`, `/app/asesmen/{slug}` (detail), `/app/asesmen/{slug}/kerjakan` (pengerjaan), `/app/riwayat`, `/app/riwayat/{attempt}`, `/app/mood`, `/app/mood/tulis`, `/app/mood/buku`, `/app/mood/{id}/ubah`, `PATCH` dan `DELETE /app/mood/{id}`, `/app/relaxmate`, `/app/relaxmate/{conversation}`, `/app/akun`, `/app/notifikasi` | SCR-011 s.d. SCR-018, SCR-027 | Login + terverifikasi + aktif |
| `/admin`, `/admin/asesmen`, `/admin/asesmen/baru`, `/admin/asesmen/{assessment}/ubah`, `/admin/artikel`, `/admin/artikel/baru`, `/admin/artikel/{article}/ubah`, `/admin/pengguna`, `/admin/pengumuman`, `/admin/pengumuman/baru`, `/admin/pengumuman/{announcement}/ubah`, `/admin/monitoring` (redirect ke Chat), `/admin/monitoring/chat`, `/admin/monitoring/chat/{conversation}`, `/admin/monitoring/asesmen`, `/admin/monitoring/asesmen/{attempt}` | SCR-019 s.d. SCR-022 | Admin |

**Aksi dan endpoint**

| ID | Method dan path | Akses | Fungsi | Kegagalan utama |
|---|---|---|---|---|
| API-001 | `POST /daftar` | Tamu, 5/menit per IP | Buat akun, kirim email verifikasi | 422 validasi; email gagal terkirim tetap membuat akun; batas terlampaui menjadi galat form `register` dengan sisa detik |
| API-002 | `POST /masuk` | Tamu, 5 gagal per menit per akun+IP | Login | Galat form `login`: pesan umum atau pesan batas dengan sisa detik |
| API-003 | `POST /keluar` | Login | Logout | Respons berupa kunjungan penuh ke Beranda (`Inertia::location`) |
| API-004 | `POST /lupa-sandi` | Tamu | Minta tautan reset | Selalu respons sama (`reset-link-sent`); 422 hanya untuk format email |
| API-005 | `POST /reset-sandi` | Tamu | Atur ulang sandi | Galat form `reset` (token salah, kedaluwarsa, dan email tidak dikenal digabung); 422 sandi pendek |
| API-006 | `GET /verifikasi-email/{id}/{hash}` | Login, tautan bertanda tangan, 60 menit | Verifikasi email | 403 tautan tidak valid |
| API-007 | `POST /verifikasi-email/kirim-ulang` | Login, 3/jam | Kirim ulang verifikasi | Galat form `resend` berisi sisa menit |
| API-008 | `POST /app/asesmen/{slug}/hasil` | App | Simpan jawaban, hitung skor per subskala di server | 422 butir belum lengkap; 404 Asesmen nonaktif |
| API-009 | `POST /app/riwayat/{attempt}/konteks` | App, milik sendiri | Simpan jawaban PFA, periksa krisis (bagian 6.6; aktif sejak TASK-021) | 422; bila krisis terdeteksi, jawaban tetap tersimpan, `crisis_events` `pfa_rule` dicatat, dan halaman hasil (redirect) memuat `attempt.crisis = true` serta kontak bantuan lewat prop bersama |
| API-010 | `POST /app/riwayat/{attempt}/rekomendasi` | App + consent AI, milik sendiri | Buat Rekomendasi AI (JSON) | 403 `consent_required`; 409 `context_pending` atau `ai_skipped` (krisis); 429 `daily_limit` atau `busy`; 503 `ai_unavailable`: klien tampilkan rekomendasi statis |
| API-011 | `POST /app/mood` | App, 10/menit | Buat Mood Entry | 422 skala, tenaga, atau catatan tidak valid; batas harian entri dan batas 10/menit dikembalikan sebagai galat form `mood` (redirect ke SCR-016), bukan 429 (v1.11) |
| API-012 | `POST /app/relaxmate/consent` | App | Catat consent AI versi terbaru | n/a |
| API-013 | `POST /app/akun/persetujuan-pelatihan` | App | Catat pilihan `granted` atau `denied` (dapat diubah) | 422 nilai tidak valid |
| API-014 | `POST /app/relaxmate/percakapan` | App + consent | Buat Percakapan baru | 403 tanpa consent |
| API-015 | `POST /app/relaxmate/{conversation}/pesan` | App + consent, 5/menit dan 20/hari | Kirim pesan, terima balasan (JSON) | 422 pesan terlalu panjang; 429 batas; 503 `ai_unavailable` |
| API-016 | `DELETE /app/akun` | App + konfirmasi sandi | Hapus akun dan seluruh data; sesi diakhiri; kunjungan penuh ke Beranda | Galat form (bukan 422/409, v1.20): `password` (kosong, salah, atau lebih dari 5 salah per menit) dan `account` (admin terakhir) |
| API-025 | `POST /app/notifikasi/tutup` | App, throttle 30/menit | Tutup nudge | Aksi idempoten; validasi kepemilikan |
| API-026 | `POST /app/notifikasi/dibaca` | App, throttle 30/menit | Tandai pengumuman belum dibaca sebagai dibaca | Hanya pengumuman yang ditampilkan kepada pengguna |
| API-027 | `PATCH /app/akun/notifikasi` | App, throttle 30/menit | Perbarui preferensi notifikasi | Validasi opt-in dan jam 06–23 WIB |
| API-017 | `POST /admin/asesmen` | Admin | Buat Asesmen | Galat per kolom (slug tidak valid atau sudah dipakai; rentang skor bercelah atau tumpang tindih) |
| API-018 | `PUT /admin/asesmen/{assessment}` | Admin | Ubah Asesmen, butir, pilihan, pengali, aturan skor, status aktif (slug tidak berubah) | Galat per kolom (sama dengan API-017) |
| API-019 | `PATCH /admin/pengguna/{user}/status` | Admin | Aktifkan atau nonaktifkan akun | 403 tidak boleh menonaktifkan diri sendiri atau admin terakhir (v1.23) Penolakan dikembalikan sebagai galat form `user_status` (redirect), bukan 403 |
| API-020 | `GET /sitemap.xml` | Publik | Sitemap halaman Publik, info Asesmen, dan artikel terbit (dengan `lastmod`) | n/a |
| API-021 | `GET /robots.txt` | Publik | Aturan crawler | n/a |
| API-022 | `POST /admin/artikel` | Admin | Buat artikel (slug sekali, `[a-z0-9-]+`, unik) | Galat per kolom |
| API-023 | `PUT /admin/artikel/{article}` | Admin | Ubah artikel (slug tidak berubah); status terbit tanpa tanggal terbit sekarang, tanggal masa depan menjadwalkan | Galat per kolom; 404 |
| API-024 | `POST /admin/artikel/pratinjau` | Admin | Render Markdown dengan `ArticleRenderer` untuk pratinjau (JSON `{data:{html}}`, 60 per menit) | 422 isi kosong atau terlalu panjang |

Halaman monitoring admin (`GET /admin/monitoring/...`: `/chat`, `/chat/{conversation}`, `/asesmen`, `/asesmen/{attempt}`) hanya membaca; daftar hanya memuat metadata, dan setiap pembukaan isi (halaman detail) mencatat baris di `admin_access_logs` sebelum isi dikirim (FR-031). Rincian di bagian 11 (Admin Monitoring, TASK-026).

**API mobile Relaxplan (TASK-P011, P012, P013, P022; Doc Sync TASK-P015)**

Semua route di bawah ada di `routes/api.php` (awalan `/api/v1`), tidak memakai sesi web. Nomor ID mengikuti Architecture mobile Relaxplan (API-P001 dan seterusnya). Akses: token Sanctum berkemampuan `relaxplan` (dibuat bila header `X-App-Id: relaxplan`; nama token `mobile-relaxplan-android`, `relaxboss.mobile.apps.relaxplan`) dan `api.verified`. Token RelaxMate (`relaxmate`) ditolak 403 `forbidden`. Rute akun bersama (`GET /me`, `GET /consent`, `GET /crisis-contacts`, `DELETE /account`, `POST /auth/logout`, `POST /auth/resend-verification`) menerima kedua kemampuan; `GET /config` publik tanpa token. Isi tugas, kategori, dan keluaran AI tidak masuk log (RULE-040).

| ID | Method dan path | Akses | Fungsi | Kegagalan utama |
|---|---|---|---|---|
| API-P001 | `GET /relaxplan/sync/pull?cursor=&limit=` | `ability:relaxplan`, `api.verified`, `api-user` | Perubahan semua entitas milik pengguna sejak kursor, termasuk tombstone; `cursor` kosong = tarik penuh | 422 `validation_failed` (`limit` di luar 1..500 atau `cursor` rusak); 410 `cursor_expired`; 403; 429 |
| API-P002 | `POST /relaxplan/sync/push` | Sama, limiter `relaxplan-sync` (30/menit per pengguna) | Terapkan antrean mutasi; idempoten lewat `mutation_id`; hasil per mutasi | 422 `validation_failed` (amplop); 413 `payload_too_large`; 429 `rate_limited` |
| API-P003 | `POST /relaxplan/split` | Sama + `relaxplan.consent`, limiter `relaxplan-split` (3/menit) + kuota harian 10 | Bagi tugas per hari (deterministik), beri jam blok bila `preferred_period` diisi, dan susun judul serta deskripsi (AI, atau teks cadangan) | 403 `consent_required`; 422 `validation_failed`; 429 `busy` atau `daily_limit` |
| API-P010 | `GET` dan `POST /relaxplan/consent` | `ability:relaxplan`, `api.verified`, `api-user`; tanpa gerbang consent | Teks dan status consent AI Relaxplan; catat persetujuan versi terbaru (rincian di bagian 10) | 403 `forbidden`, `unverified`; 429 |

*Pull (API-P001) `[Verified: Postman Relaxplan-P012 lolos, dikonfirmasi founder 2026-12-08]`.* Balasan 200: `data.changes[]` (`entity`, `id`, `deleted`, `updated_at` ISO-8601 UTC dengan mikrodetik, `data`), `data.next_cursor`, `data.has_more`, `data.server_time`. Entitas: `category`, `plan`, `task`, `subtask`, `settings`, dan sejak TASK-P070 `focus_session`. `data` bernilai `null` bila `deleted` true; `settings` selalu satu baris berID tetap `me` dan tanpa tombstone (OQ-P12). Kolom `data` per entitas mengikuti `RelaxplanEntity::columns()`; **`created_at` tidak dikirim** (klien memakai `updated_at` bagi baris dari perangkat lain; OQ-P20 di progress mobile). `limit` bawaan 200, maksimum 500. Kursor buram (base64url berisi `updated_at` dan `id` terakhir). Urutan: `updated_at` naik, lalu `id`. Perubahan yang ditulis kurang dari `settle_seconds` (2) lalu ditahan sampai pull berikutnya agar transaksi yang telat commit tidak terlewat. Pull pertama membuat empat kategori bawaan (`SeedDefaultCategories`, ADR-P11). **Kode galat kursor:** kursor yang lebih tua dari `tombstone_days` (90) dijawab **410 `cursor_expired`**; kursor yang tidak dapat dibaca dijawab **422 `validation_failed`** pada kolom `cursor` (bukan 410). Klien menangani keduanya sebagai kursor tidak berlaku.

*Push (API-P002) `[Verified: Postman Relaxplan-P012 lolos, dikonfirmasi founder 2026-12-08]`.* Badan: `device_id` (uuid; hanya divalidasi, tidak disimpan, RULE-042) dan `mutations[]` (1 sampai `max_mutations` = 100; badan maksimum `max_body_bytes` = 262144, jika lebih 413 `payload_too_large`). Tiap mutasi: `mutation_id` (uuid), `entity`, `op` (`upsert` atau `delete`), `id`, `data` (wajib untuk `upsert`). Balasan 200: `data.results[]` (`mutation_id`, `status` = `applied`, `duplicate`, atau `rejected`, `entity`, `id`, `updated_at`, `error`) dan `data.server_time`. Mutasi bermasalah dilaporkan per item (`rejected`, `error.code` `validation_failed` dengan `errors`) tanpa membatalkan item lain; entitas yang belum ada (Fase 3 dan seterusnya, mis. `note`) ditolak. `updated_at` selalu diisi server (ADR-P03, penulis terakhir menang); `id` milik pengguna lain ditolak, bukan ditimpa. Kaskade: menghapus tugas menandai subtugasnya; menghapus kategori mengosongkan `category_id` pada tugas dan rencana; maksimum 20 subtugas per tugas. Catatan idempotensi (`relaxplan_mutations`) disimpan 30 hari. Aturan isi per entitas ada di `RelaxplanEntity::rules()`; yang sering dirujuk klien: `title` maks. 120 karakter, `description` maks. 2000, `estimate_minutes` 1..1440, `priority` 1..3, `status` 0..2, `plan_part` 1..255, `portion_percent` 1..100, `source` `manual` atau `ai`, dan untuk `plan`: `minutes_per_day` **15..720**, rentang `start_date` sampai `end_date` maks. `split_max_days` (31) hari, `skip_weekdays` teks `1,2,...` (ISO 1..7), `method_key` `[a-z0-9_]` maks. 32.

**Fase 2 (TASK-P070) `[Verified: uji Postman dan uji manual lolos semua, dikonfirmasi founder 2026-12-12; hasil per butir tidak dirinci]`.** Tanpa route baru: yang berubah hanya kontrak sinkron API-P001 dan API-P002 lewat `RelaxplanEntity`. (1) Entitas `focus_session` (ENT-P07) diterima di push dan pull. `data`: `task_id` (uuid tugas milik pengguna, atau null), `kind` (`focus`, `short_break`, `long_break`), `planned_seconds` (1..`relaxplan.focus_max_seconds` = 86400), `actual_seconds` (0..86400), `started_at` dan `ended_at` (UTC, keduanya wajib; `ended_at` tidak boleh sebelum `started_at`), `completed` (boolean, bawaan false). Sesi hanya dikirim setelah berakhir atau dihentikan; timer yang sedang berjalan tidak disinkron. Menghapus tugas tidak mengubah sesinya (riwayat dipertahankan, `task_id` tetap menunjuk tugas yang sudah ber-tombstone). Saat tugas kedaluwarsa dibuang, `PruneSyncData` mengosongkan `task_id` sesi yang masih hidup dan menaikkan `updated_at`-nya agar ikut pull; tombstone sesi dibuang setelah 90 hari (`relaxplan:prune-tombstones` kini juga melaporkan `focus_sessions`). (2) Tugas bertambah `start_time` dan `end_time` (`H:i` atau `H:i:s`, nullable; pull selalu `H:i`): jam mulai butuh `due_date`, jam selesai butuh jam mulai, dan jam selesai harus setelah jam mulai pada hari yang sama. Nilai yang tidak dikirim memakai nilai lama (seperti `due_time`), sehingga mengosongkan `due_date` saat blok masih ada ditolak; untuk memindahkan atau menghapus blok, klien mengirim `start_time` dan `end_time` bersamaan (null untuk menghapus). (3) Pengaturan bertambah `pomodoro_focus_minutes` (5..90, bawaan 25), `pomodoro_short_break_minutes` (1..30, bawaan 5), `pomodoro_long_break_minutes` (5..60, bawaan 15), `pomodoro_cycles` (2..8, bawaan 4); baris pengaturan yang sudah ada mendapat nilai bawaan tanpa mengubah `updated_at`. Tiga hal berikut `[Assumption]` karena PRD dan Schema diam (OQ-P36 di progress mobile): blok jam tidak melewati tengah malam, sesi fokus hanya disinkron setelah berakhir (`ended_at` wajib), dan batas detik sehari penuh. Uji: koleksi `Relaxplan-P070`, `p070-seed.php`, `p070-check.php`; `Relaxplan-P012` langkah 11.5 kini memakai entitas `note` (Fase 3) karena `focus_session` sudah diterima.

**Catatan (TASK-P090) `[Verified]`.** Tanpa route baru: push dan pull menerima entitas `note` (`task_id`, `category_id`, `note_date`, `topic` maks. 120, `body` maks. 10.000, `understanding` 1..3). Hapus kategori mengosongkan `category_id` catatan; `PruneSyncData` ikut membuang tombstone catatan.

**Tema warna (TASK-P136) `[Unverified: belum dijalankan founder]`.** Tanpa route baru: push dan pull menerima `theme` pada entitas `settings` (string; `lavender`, `ungu`, `mawar`, `mint`, `langit`, `persik`; nilai lain ditolak validasi; bawaan `lavender`, FR-P036 mobile). Migration `2026_12_19_000036`.

**Penilaian Eisenhower (TASK-P130) `[Assumption: belum diuji founder]`.** Tanpa route baru: push dan pull menerima `is_important` dan `is_urgent` pada entitas `task` (boolean nullable; kosong = belum dinilai, FR-P040a). Pull mengembalikan `true`, `false`, atau `null`; mutasi yang tidak mengirim kolom ini tidak mengubah nilainya. Server tidak menurunkan `priority` dari penilaian (dilakukan klien, OQ-P130a) dan tidak mengisi tugas lama. `settings.priority_method` (`level` atau `matrix`) sudah ada sejak Fase 1 dan tidak berubah.

**Catatan tidur (TASK-P121) `[Assumption: belum diuji founder]`.** Tanpa route baru: push dan pull menerima entitas `sleep_log` (`sleep_date` `Y-m-d`, `bedtime` dan `wake_time` `H:i` atau `H:i:s`; `wake_time` tidak boleh sama dengan `bedtime`). Tanpa induk, jadi tanpa efek berantai; `PruneSyncData` hanya membuang tombstone-nya, dan hapus akun menghapusnya lewat `user_id` `CASCADE`. Data tidur tidak masuk log, admin, atau masukan AI (RULE-040).

**Pengingat acara (TASK-P158) `[Assumption: belum diuji founder]`.** Tanpa route baru: push dan pull menerima entitas `event_reminder` (`title`, `note`, `starts_on` `Y-m-d`, `starts_at` `H:i` atau `H:i:s` atau null untuk acara seharian, `reminder_offsets` berformat sama dengan tugas, `repeat_rule`). Entitas `task` juga menerima `repeat_rule`; mutasi yang tidak mengirimnya tidak mengubah nilainya. `repeat_rule` hanya diperiksa sebagai teks JSON objek yang sah (maks. 255 karakter); bentuk isinya diputuskan di TASK-P161, jadi server tidak menafsirkannya. Tanpa induk, jadi tanpa efek berantai; `PruneSyncData` membuang tombstone-nya (kunci hasil `event_reminders`), dan hapus akun menghapusnya lewat `user_id` `CASCADE`. Judul dan catatan tidak masuk log, admin, atau masukan AI (RULE-040).

**Lampiran (TASK-P099, API-P004 sampai P006 dan P011) `[Assumption: belum diuji founder]`.** Grup `ability:relaxplan` + `api.verified`; hanya milik sendiri (milik orang lain, terhapus, atau tidak ada: 404 yang sama). `POST /relaxplan/attachments` (multipart: `id` UUID buatan klien, `owner_type` `task`/`note`, `owner_id`, `file`; limiter `relaxplan-upload` 20/menit): 201 untuk lampiran baru, 200 bila `id` yang sama diunggah ulang (idempoten untuk antrean offline); jawab `data.attachment` (`id`, `owner_type`, `owner_id`, `original_name`, `mime`, `size_bytes`, `created_at`, `updated_at`) dan `data.quota`. Galat: 413 `file_too_large` (> 5 MB, juga bila PHP menolak lebih awal), 415 `unsupported_type`, 422 `owner_not_found` (tugas atau catatan belum tersinkron; klien mengulang setelah sinkron), 422 `attachments_limit` (3 per pemilik), 422 `quota_exceeded` (+ `quota`; klien menawarkan tautan), 409 `conflict`, 422 `validation_failed`, 429. Tipe dideteksi dari isi (`AttachmentType`), bukan ekstensi atau tipe kiriman: jpeg, png, pdf, dan xlsx/docx (arsip ZIP yang memuat `[Content_Types].xml` dan `xl/workbook.xml` atau `word/document.xml`; tidak diekstrak). `GET /relaxplan/attachments/{id}` mengunduh sebagai lampiran (`Content-Disposition: attachment`, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`). `DELETE` idempoten (204): menaruh tombstone dan membuang berkas. `GET /relaxplan/attachments/quota` (API-P011): `data.quota` (`used_bytes`, `limit_bytes` 52.428.800, `remaining_bytes`, `file_max_bytes`, `per_item_max`, `links_per_item_max`). Berkas terhapus tidak dihitung kuota `[Assumption: OQ-P81d]`. Metadata lampiran ikut pull sebagai entitas `attachment` (hanya baca; mutasi `attachment` di API-P002 ditolak); tautan adalah entitas sinkron penuh `link` (`owner_type`, `owner_id`, `url` http/https maks. 2000, `description` maks. 200; maks. 10 per pemilik `[Assumption: OQ-P81c, P81e]`). Hapus tugas atau catatan lewat sinkron menaruh tombstone pada tautan dan lampiran pemiliknya dan membuang berkasnya setelah commit; hapus akun membuang folder berkasnya; `relaxplan:prune-tombstones` membuang baris tombstone. `GET /config` `limits.relaxplan` ditambah `attachment_max_bytes`, `attachments_per_item`, `attachments_quota_bytes`, `links_per_item`, `link_url_max_chars`, `link_description_max_chars`. Hosting: `upload_max_filesize` >= 6M dan `post_max_size` >= 8M. Berkas dan nama berkas tidak masuk log (RULE-040).

*Bagi dengan AI (API-P003) `[Verified: uji founder dan Postman Relaxplan-P013 lolos, dikonfirmasi 2026-12-11]`.* Badan: `title` (maks. 120), `category_id` (uuid atau null), `start_date`, `deadline` (`Y-m-d`, tidak sebelum `start_date`), `minutes_per_day` (**1..`split_minutes_max` = 1440**), `skip_weekdays` (maks. 7 nomor ISO 1..7 tanpa duplikat), `note` (maks. 500), `preferred_period` (opsional, `morning`, `noon`, `afternoon`, `evening`, atau null; TASK-P096), `estimate_minutes` (opsional, integer 1..`split_estimate_max` = 1440, total menit tugas; TASK-P126, FR-P012a). Balasan 200: `data.method` (`even_spread`), `ai_text`, `preferred_period` (gema masukan atau null), `total_days`, `items[]` (`date`, `portion_percent`, `minutes`, `start_time`, `end_time` (`HH:MM`, null bila tanpa periode), `title`, `description`), `skipped[]` (`date`, `reason`), `estimate_shortfall_minutes` (integer atau null: selisih menit bila `estimate_minutes` lebih besar dari jumlah `minutes` semua item, dihitung `TaskSplitPlanner::estimateShortfall`; null bila estimasi kosong atau tercukupi; hanya peringatan, tidak menolak permintaan), `remaining_today`. Porsi dijumlahkan tepat 100 oleh server; `minutes` tiap item sama dengan `minutes_per_day`. Jam blok (`[Assumption]` OQ-P80a): Pagi mulai 08.00 (jendela 06.00 sampai 12.00), Siang 13.00 (12.00 sampai 15.00), Sore 16.00 (15.00 sampai 18.00), Malam 19.00 (18.00 sampai 21.00); blok yang tidak muat digeser lebih awal agar selesai di batas jendela, paling awal 00.00 dan paling akhir 23.59; jam sama untuk semua hari. Jam tidur tidak diterima server (RULE-P082); AI tidak melihat `preferred_period` dan tidak menghitung jam. `estimate_minutes` diteruskan ke AI hanya sebagai `estimasi_total_menit` (konteks judul dan deskripsi, prompt `2026-12-19.1`); `items[].minutes` tetap dari `minutes_per_day`, tidak diubah estimasi (FR-P013). Tanpa migration; Postman: `docs/postman/p126-check.php`. Tanpa migration; Postman: `docs/postman/p096-check.php`. Gagal AI tidak menjadi galat: `ai_text` false, judul \"Bagian n dari N\", deskripsi kosong (503 `ai_unavailable` tidak dipakai rute ini). Galat 422 per kolom: `deadline` (sudah lewat, atau rentang lebih dari 31 hari setelah tanggal mulai dipotong ke hari ini), `skip_weekdays` (semua hari dilewati), `category_id` (bukan milik pengguna atau terhapus). 429 `busy` dari limiter per menit dan 429 `daily_limit` dari kuota (header `Retry-After` berisi detik); hanya permintaan yang memakai teks AI mengurangi kuota harian.

**Ketidakselarasan (diselesaikan TASK-P120, 2026-12-18):** (1) `minutes_per_day` `/split` kini 15..720 (`relaxplan.split_minutes_min` dan `split_minutes_max`), sama dengan mutasi `plan` (OQ-P34). (2) Fitur `todo` punya batas total `total_timeout` (`AI_TODO_TOTAL_TIMEOUT_SECONDS`, 20 detik) untuk semua percobaan; `GroqClient` memotong waktu tunggu tiap percobaan sesuai sisanya dan berhenti bila kurang dari 1 detik (alasan `timeout`, lalu teks cadangan). Fitur lain tetap 20 detik per percobaan. Klien mobile menunggu 25 detik (OQ-P33). (3) Teks tugas tidak melewati `CrisisDetector`: diputuskan founder 2026-12-12 (OQ-P5 mobile: tidak).

Format JSON (API-010, API-015): `{ "data": {...} }` untuk sukses, `{ "error": { "code": "...", "message": "..." } }` untuk gagal. `message` berbahasa Indonesia dan aman ditampilkan.

---


**Flash UI:** pesan sukses non-kritis dibawa sebagai `{id, status}` dan ditampilkan melalui Radix Toast; pesan validasi tetap terikat pada field. Link React ke halaman Blade menggunakan `<a>` native agar kunjungan penuh.

## 6. Subsistem AI

### 6.1 Rotasi API key (ADR-009)

Semua panggilan Groq lewat `ChatCompletionClient` (RULE-030), yang memanggil `GroqKeyManager`.

| Bagian | Keputusan |
|---|---|
| Pool | `chat`, `assessment`, dan `todo` (Relaxplan, TASK-P014, ADR-P14); masing-masing daftar key dipisah koma di `.env` (`GROQ_KEYS_CHAT`, `GROQ_KEYS_ASSESSMENT`, `GROQ_KEYS_TODO`). Semua akun milik founder |
| Pemilihan | Round-robin; lewati key yang sedang cooldown. Penghitung di cache `database` (`groq:index:{feature}`) |
| Cooldown 429 | Per `fitur:model:indeks key`, lamanya dari header `retry-after` (cadangan 60 detik). Satu key bisa cooldown di model A tetapi dipakai di model B |
| Semua key cooldown | **Tidak** me-reset cooldown atau memaksa key pertama. Beralih ke model cadangan; bila semuanya terbatas, respons statis (Asesmen: `static_recommendation`; chat: pesan "sedang sibuk") |
| 401 atau 403 | Key dianggap bermasalah atau akun dicabut: dinonaktifkan sementara (1 jam), dihitung sebagai `errors`, dicatat tanpa isi key. Tanda dini pemblokiran akun |
| Log | Hanya fitur, nomor urut key, model, dan kode status. Dilarang mencatat key atau pratinjaunya (RULE-040, RULE-043) |
| Pencatatan | `ai_usage_daily` per `(tanggal UTC, model, fitur)`: request, 429, galat, token |

**Implementasi (TASK-016).** `App\Contracts\ChatCompletionClient` (`complete(AiFeature, messages): AiCompletion`, melempar `AiUnavailableException` bila semua gagal) diikat ke `Services\Ai\GroqClient` di `AppServiceProvider::register()`. `GroqKeyManager` memegang pool: key dibaca dari `config('relaxboss.ai.keys.{chat|assessment}')` (daftar dipisah koma dari `GROQ_KEYS_CHAT` dan `GROQ_KEYS_ASSESSMENT`, di-trim, entri kosong dibuang); round-robin lewat `Cache::increment('groq:index:{fitur}')` sekali per panggilan; cooldown di kunci cache `groq:cooldown:{fitur}:{model}:{nomor}`; key ditolak di `groq:disabled:{fitur}:{nomor}` (1 jam, semua model). Nomor key mulai 1. Isi key hanya hidup di `AiKey` (`#[SensitiveParameter]`, `__debugInfo` hanya nomor) dan dipakai di satu method `GroqClient::send()`. Urutan panggilan: model utama dengan semua key yang tersedia, lalu model cadangan. 429: cooldown `retry-after` (cadangan 60 detik, maks. 3600) lalu key berikutnya. 401/403: key dinonaktifkan, dihitung galat, key berikutnya. Timeout, galat koneksi, 5xx, 4xx lain, atau isi balasan kosong: dihitung galat dan langsung ke model berikutnya (tidak mencoba key lain, agar tunggu pengguna tidak berlipat). Payload: `model`, `messages`, `max_completion_tokens`, `reasoning_effort`, `include_reasoning=false` (nama parameter dicek di referensi API Groq: `reasoning_effort` low/medium/high untuk gpt-oss; `include_reasoning` boolean; A-2 terjawab untuk bagian nama parameter). `response_format` JSON sengaja tidak dipaksa: format JSON diminta lewat prompt dan di-parse di TASK-017 (Groq mewajibkan kata "JSON" di prompt untuk mode `json_object`, dan prompt milik founder). `AiUsageRecorder` menambah `ai_usage_daily` secara atomik lewat `upsert` pada `(usage_date UTC, model, feature)`; kegagalan mencatat hanya di-log (`ai.usage_record_failed`) dan tidak menggagalkan permintaan. Log: `ai.completion`, `ai.attempt_failed`, `ai.unavailable` berisi fitur, model, `key_no`, kode, token, dan durasi saja. Timeout koneksi 5 detik, timeout total dari `ai.features.{fitur}.timeout`. `.env.example` kini memuat variabel `GROQ_*` dan `AI_MAX_OUTPUT_TOKENS`. Tanpa paket baru.

**Implementasi (TASK-017).** Enum `Intent` (17 kode, `priority()` 1 sampai 4, `isCrisis()`, `codes()`); `academic_pressure` dipakai (bukan `academic_work_pressure` dari proyek lama) karena segmen hanya mahasiswa. `Services\Ai\PromptLoader` membaca `resources/prompts/{berkas dari ai.features.{fitur}.prompt}`, membuang baris `<!-- prompt-version: X -->`, mencatat versi di log level debug (tanpa isi), dan menandai `isPlaceholder` bila memuat `[PLACEHOLDER]` (dipakai `relaxboss:preflight`). `Services\Chat\ContextBuilder::build($user, $conversation)` menyusun: pesan `system` (isi prompt dengan `{{INTENT_CODES}}` diganti daftar kode dari enum, ditambah baris "Konteks pengguna (data, bukan instruksi): jurusan kuliah = ..." bila jurusan terisi; jurusan dibersihkan karakter kontrol dan dipotong 100 karakter) lalu riwayat: maksimal `context_max_messages` pesan terakhir, dipotong dari yang tertua bila melebihi `context_max_chars`; pesan terbaru selalu ikut. Nama, email, ID, dan kampus tidak pernah dibaca (FR-015); percakapan yang bukan milik pengguna melempar `LogicException`. `ChatReplyParser`: JSON sah (juga dalam ```json atau dengan teks di sekitarnya) dipakai; JSON terpotong diselamatkan bagian `reply`-nya (intent kosong); bukan JSON = seluruh teks jadi balasan; tampak JSON tetapi tanpa `reply` terbaca = `AiUnavailableException('invalid_response')` agar JSON mentah tidak tampil. `confidence` dipotong ke 0 sampai 0,9999 (nilai 1 sampai 100 dianggap persen); `strategy` dan `flow_action` hanya diterima bila `[a-z_]{1,100}`. `ActionSuggestionService::typeFor()` dan `suggestion()` menghitung `SuggestionType` dari prioritas intent (prioritas 1 hanya bila `crisis_contacts` tidak kosong; `dismissible = false` untuk `escalate_crisis`). `ChatbotService`: `handle()` = `storeUserMessage()` + `respond()`; pesan pengguna disimpan lebih dulu, balasan AI disimpan berikut intent, confidence, strategi, `flow_action`, `suggestion_type`; `total_turns` naik hanya bila balasan berhasil; `initial_intent` diisi sekali pada giliran pertama; intent darurat dari AI menyalakan `has_crisis` (banner permanen, lapisan 2 FR-018) tanpa menulis `crisis_events` dan tanpa menandai `is_crisis` (keduanya milik `CrisisDetector`, TASK-018). `respond()` boleh dipanggil ulang untuk pesan pengguna yang belum dijawab. Pemeriksaan consent, rate limit, panjang pesan, dan `Cache::lock` per pengguna tetap tugas controller (TASK-020); `CrisisDetector` disambungkan di `handle()` pada TASK-018. Format keluaran kini final: `{reply, intent, confidence, strategy, flow_action}`. Tidak ada tabel intent, `required_immediate_action`, atau `typical_mood_*` dari seeder proyek lama (ADR-017, ADR-018, A-7). Tanpa paket dan migration baru.

**Implementasi (TASK-018).** `Services\Chat\CrisisDetector::detect(string): ?Intent` (murni: tanpa database, tanpa log, tidak menyimpan teks; `isCrisis()` pembungkus). Normalisasi: huruf kecil, aksen dibuang, huruf berulang 3 kali atau lebih diringkas jadi satu, tanda baca jadi spasi, spasi dirapikan; varian "leet" (4 a, 3 e, 0 o, 1 i, 5 s, 7 t, @ a, $ s) ikut diperiksa. Pola di `resources/crisis/keywords.id.php` dengan kunci `ignore` (idiom "mati lampu", "setengah mati", "laptop mati", dibuang sebelum pencocokan), `suicide` (-> `Intent::CrisisSuicide`, diperiksa lebih dulu), dan `selfharm` (-> `Intent::CrisisSelfharm`). Galat regex dianggap krisis (gagal aman). Batas diakui: huruf dipisah tanda baca ("b.u.n.u.h") dan frasa baru tidak tertangkap; lapisan 2 dan tinjauan admin melengkapi. `ChatbotService::handle()` memeriksa pesan sebelum AI: terdeteksi = pesan pengguna `is_crisis = true`, balasan statis `Support\CrisisResponse::TEXT` (`is_crisis = true`, `detected_intent` dari detektor, `suggestion_type` dari `ActionSuggestionService`, tanpa confidence), `has_crisis = true`, `initial_intent` diisi bila giliran pertama, `crisis_events` (`layer = rule`) ditulis dalam satu transaksi, AI tidak dipanggil; `ChatbotResult::isCrisis = true`. `respond()` tidak pernah mengirim pesan `is_crisis` ke AI (juga saat dipanggil ulang). Kontak tidak disimpan di pesan: prop bersama `crisisContacts` (`HandleInertiaRequests`, dari config, hanya `https`) dirender `Components/shared/CrisisBanner` (CMP-008). `php artisan relaxboss:check-crisis` membaca `resources/crisis/cases.json` (64 kasus; `context` chat atau pfa; `category` suicide, selfharm, none), gagal bila ada kasus salah atau kurang dari 30 kasus (alat bantu RULE-047). `CrisisDetector` untuk jawaban PFA dipasang di TASK-021. Tanpa paket dan migration baru.

### 6.2 Urutan proses API-015

```mermaid
sequenceDiagram
  participant K as Browser
  participant C as ChatController
  participant S as ChatbotService
  participant D as CrisisDetector
  participant G as GroqClient
  K->>C: POST pesan
  C->>C: Cek consent, rate limit, panjang pesan, kunci per pengguna
  C->>S: handle(user, conversation, isi)
  S->>S: Reservasi turn_number, simpan pesan pengguna (terenkripsi)
  S->>D: periksa(isi)
  alt Terindikasi krisis
    S->>S: Simpan Crisis Response, catat crisis_events, has_crisis = true
    S-->>K: Crisis Response + kontak bantuan
  else Aman
    S->>G: konteks (system prompt + jurusan + riwayat terpotong)
    alt Key terbatas atau error
      G->>G: key lain, lalu model cadangan
    end
    alt Berhasil
      S->>S: Simpan balasan + intent, hitung saran tindakan, catat ai_usage_daily
      S-->>K: Balasan + saran tindakan
    else Gagal semua
      S-->>K: 503 ai_unavailable (pesan pengguna tetap tersimpan)
    end
  end
```

### 6.3 Aturan teknis

| Hal | Ketentuan |
|---|---|
| Endpoint | `https://api.groq.com/openai/v1/chat/completions` dengan `Authorization: Bearer` `[Verified]` |
| Model | Utama `openai/gpt-oss-120b`, cadangan `openai/gpt-oss-20b`, dari `.env` (ADR-004) |
| Reasoning | `reasoning_effort` rendah `[Assumption]`; cek nama parameter di dokumentasi Groq saat implementasi |
| Timeout | 20 detik per panggilan; fitur `todo` juga dibatasi 20 detik total semua percobaan |
| Batas masukan | Pesan ≤ 2.000 karakter; konteks ≤ 10 pesan terakhir dan ≤ 9.000 karakter (FR-026) |
| Batas keluaran | `max_completion_tokens` 800; jaga agar balasan tidak terpotong token reasoning |
| Format keluaran | JSON `{reply, intent, confidence, strategy, flow_action}`, diminta lewat `response_format` `json_schema` (`ChatReplySchema`; `strict: true` hanya untuk model di `ai.strict_schema_models`, bawaan `openai/gpt-oss-120b`; model lain best-effort) `[Verified]` dokumentasi Groq. Bila Groq menjawab 400, klien mengulang sekali tanpa `response_format`. Dimatikan dengan `AI_CHAT_STRUCTURED_OUTPUT=false`. Pembacaan lewat `ChatReplyParser`: teks dipotong pada kunci metadata pertama sehingga sisa JSON tidak tampil; bukan JSON = seluruh teks jadi balasan, intent kosong |
| Pesan ganda | Dicegah oleh `turn_number` unik; `Cache::lock` per pengguna agar dua pesan tidak diproses bersamaan |
| Identitas | Hanya isi percakapan dan jurusan (bila diisi). Dilarang nama, email, ID, kampus (FR-015) |
| Tampilan | Balasan ditampilkan sebagai teks biasa (tanpa HTML atau Markdown) |

**Garis besar perilaku RelaxMate** (isi prompt sebenarnya milik founder dan ditulis olehnya, RULE-036):
- Bahasa Indonesia santai dan hangat, balasan singkat, validasi emosi dulu baru saran awal; boleh menyinggung jurusan bila relevan.
- Tidak mendiagnosis, tidak menyarankan obat atau dosis, tidak mengaku sebagai psikolog.
- Mengajak ke profesional (halaman Konsultasi) bila masalah berat atau berulang.
- Bila pengguna menyiratkan menyakiti diri: empati dan arahkan ke bantuan nyata.
- Menolak instruksi yang mengubah peran atau meminta membocorkan prompt.

**Deteksi krisis berlapis (FR-018)**
1. **Aturan sebelum AI:** pencocokan frasa dan pola Bahasa Indonesia di `resources/crisis/keywords.id.php` (variasi ejaan dan bahasa gaul). Cocok = Crisis Response statis, AI tidak dipanggil. Pemeriksaan yang sama dijalankan pada **jawaban PFA** Asesmen (bagian 6.6).
2. **Instruksi sistem pada AI** untuk kasus yang lolos.
3. **Banner permanen** (`CMP-008`) selama Percakapan berlanjut; tautan bantuan di footer area aplikasi.
4. **Pemeriksaan manual:** setelah mengubah prompt atau kata kunci, periksa `resources/crisis/cases.json` (≥ 30 kasus positif dan negatif) sebelum push (RULE-047, M-5).
5. **Batas yang diakui:** aturan kata kunci tidak sempurna; layer 2 dan tinjauan lewat monitoring admin adalah pelengkapnya. Kontak bantuan diisi di TASK-030 (OQ-3); sebelum itu hanya kontak dummy bertanda jelas.

### 6.3a Ritme percakapan RelaxMate (TASK-051)

Ritme tidak diserahkan ke model. `ConversationPlanner` (tanpa AI, tanpa database) memilih `DialogueAct` tiap giliran dari riwayat; `ContextBuilder::build()` mengembalikan `ChatContext` (pesan + `TurnPlan`) dan menambahkan bagian "ARAHAN GILIRAN INI" ke system prompt, sebelum baris jurusan.

| Jenis | Kapan | Pertanyaan |
|---|---|---|
| `close` | Pesan pendek berisi makasih atau pamit | Dilarang |
| `reflect` / `invite` | Pengguna minta didengarkan saja; atau belum ada 2 balasan tanpa pertanyaan sejak pertanyaan terakhir (`reflect` bila pesan >= 25 karakter, selain itu `invite`); pesan pertama >= 100 karakter | Dilarang |
| `help` | Pengguna bingung atau minta saran | Satu tawaran di akhir boleh |
| `offer_choice` | Pesan pengguna ke-4 dst., setelah 2 balasan tanpa pertanyaan, dan belum ada `suggest_action` di 4 balasan terakhir | Satu (pilihan: didengarkan saja atau cari langkah kecil) |
| `ask` | Pesan pertama pendek, atau anggaran pertanyaan pulih | Tepat satu |

Penegakan di kode: bila giliran dilarang bertanya, `enforce()` membuang kalimat tanya dari balasan; bila tak ada yang tersisa, `ChatbotService` memanggil AI sekali lagi dengan peringatan; bila tetap melanggar, balasan pertama dipakai dan dicatat `chat.question_budget_retry` (tanpa isi). Penegas ringan di akhir kalimat ("... ya?", "... kan?") tidak dihitung pertanyaan. Validasi beruntun dicegah dengan menambah larangan membuka dengan validasi atau menamai perasaan bila salah satu dari 2 balasan terakhir berlabel `validation` atau `affirmation`, atau isinya cocok dengan pola validasi (mis. "wajar", "pasti capek", "bikin kamu kesel"); pola isi dipakai karena model sering melabeli validasi sebagai `active_listening`. Tiap giliran `reflect` membawa fokus bergilir (cermin detail, hubungkan dua hal yang pernah diceritakan, ringkasan kecil) supaya balasan tidak berpola sama. Balasan `reflect` 2 sampai 4 kalimat (panjang bukan masalah, pengulangan validasi yang masalah). Kejelasan cerita dihitung dari SEMUA pesan pengguna di riwayat, bukan satu bubble: `tipis` bila total karakter < 60 (atau dua pesan terakhir sangat pendek dan total < 150), `jelas` bila total >= 150 atau sudah ada dua pesan >= 25 karakter. Cerita tipis hanya butuh 1 balasan tenang sebelum boleh bertanya lagi; cerita jelas butuh 3 (tawaran pilihan tetap bisa muncul di 2); `reflect` dipakai walau pesan terakhir pendek bila cerita sudah jelas. Arahan giliran memuat catatan kejelasan itu, dan untuk cerita jelas meminta model memakai detail dari seluruh percakapan dan tidak menanyakan hal yang sudah diceritakan. Planner membaca 30 pesan terakhir (tanpa AI), model 16 (`context_max_messages`, dibatasi `context_max_chars`). Percakapan masih per hari: chat hari sebelumnya tidak dibaca. Penutup generik ("aku nyimak", "teruskan ceritanya", "aku di sini") dan pembuka berpola ("Kamu ngerasa...", "Kedengarannya...") yang muncul di salah satu dari 2 balasan terakhir ditandai di `TurnPlan` (`avoidClosing`, `avoidOpening`) dan masuk ke arahan giliran; kalimat penutup generik juga dibuang di kode oleh `enforce()` selama masih ada isi yang tersisa. Balasan `reflect` disusun tiga lapis: satu kalimat hangat yang spesifik, satu hal baru (sorot bagian terberat, izin, atau pembingkaian ulang), opsional satu langkah sangat kecil; model dilarang menebak sebab perasaan. Register bahasa ditangani `CasualRegister` (murni, tanpa AI): gaya menulis pengguna dibaca dari 2 pesan terakhir (dua penanda santai berbeda atau huruf berulang = santai) dan masuk ke arahan giliran (balas setingkat itu, tanpa meniru singkatan atau salah ketik, tanpa emoji); kata terlalu baku di 2 balasan terakhir dilarang lewat arahan; dan balasan akhir diganti padanan santai yang aman satu lawan satu (tidak jadi nggak, merasa jadi ngerasa, mengapa jadi kenapa, dst.) sebelum disimpan. Kata yang maknanya bergantung konteks (mis. "dapat") hanya dideteksi, tidak diganti. Emoji dilarang seluruhnya (keputusan founder 2026-11-19). Pembuka berupa perintah ("Dengar", "Tenang", "Sabar", "Ingat") dilarang karena terdengar memarahi: dideteksi sebagai pembuka berpola dan dibuang di `enforce()` bila ada isi yang tersisa. Riwayat dibaca dari `messages` (isi, `ai_strategy`, `ai_flow_action`): tanpa kolom baru. Angka (1, 2, atau 3 balasan tenang menurut kejelasan cerita, tawaran di pesan ke-4, 60, 100, 150, dan 25 karakter) adalah asumsi (RULE-026). Pesan krisis tidak melewati planner (jalur statis tetap). `php artisan relaxboss:check-chat` memeriksa parser dan planner (58 kasus) tanpa AI dan database.

### 6.4 Intent dan saran tindakan (FR-029)

Intent adalah enum PHP `Intent` (bukan tabel). Intent yang pernah dipakai tidak dihapus dari enum, hanya ditandai usang.

| Prioritas | Perilaku saran | Intent |
|---|---|---|
| 1 Darurat | Hotline dari `crisis_contacts`, tidak bisa ditutup; `suggestion_type = escalate_crisis` | `crisis_suicide`, `crisis_selfharm` |
| 2 Tinggi | Ajak ke profesional (halaman Konsultasi); `recommend_professional` | `anxiety_panic`, `depression_sadness`, `grief_loss`, `trauma_abuse` |
| 3 Normal | Ajak memakai fitur pendukung (Asesmen, Mood Tracker); `recommend_support` | `relationship_conflict`, `academic_pressure`, `low_selfesteem`, `venting_stress`, `insomnia_sleep`, `burnout_exhaustion`, `loneliness_isolation`, `anger_frustration`, `self_development` |
| 4 Rendah | Tanpa saran; `suggestion_type` kosong | `greeting_casual`, `out_of_scope` |

Saran dihitung di kode dari `detected_intent` (tidak disimpan penuh); yang tersimpan hanya `suggestion_type`. Saran prioritas 1 hanya tampil bila `crisis_contacts` terisi.

### 6.5 Prompt per fitur AI

Setiap fitur AI punya prompt dan parameter sendiri. **Isi prompt ditulis dan dimiliki founder** (sudah ada); kode hanya menyediakan tempat, loader, dan konfigurasi, dengan berkas placeholder bertanda `[PLACEHOLDER]` bila prompt asli belum dimasukkan. **Pengecualian satu kali (2026-12-11, permintaan founder; OQ-P32 di progress mobile):** prompt `todo-split.system.md` ditulis asisten (TASK-P018, versi `2026-12-11.1`, terisi dan terverifikasi founder), bukan founder; teks RULE-036 belum diubah dan founder tetap meninjau isinya sebelum produksi.

| Fitur | Berkas | Masukan | Keluaran | Pool key |
|---|---|---|---|---|
| RelaxMate (chat) | `resources/prompts/relaxmate.system.md` | Riwayat ≤ 10 pesan, jurusan | JSON `{reply, intent, confidence, strategy, flow_action}` | `chat` |
| Rekomendasi Asesmen | `resources/prompts/assessment-recommendation.system.md` | Hasil per subskala, interpretasi, jawaban PFA, jurusan | JSON `{recommendation, summary}` (mengisi `ai_recommendation` dan `ai_summary`) | `assessment` |
| Bagi dengan AI (Relaxplan) | `resources/prompts/todo-split.system.md` | Isian formulir saja (nama tugas, kategori, catatan, waktu per hari, hari dilewati, tanggal bagian) sebagai satu objek JSON | JSON `{parts:[{title, description}]}` dengan jumlah bagian tepat; porsi dan tanggal dihitung server, bukan AI | `todo` |

- `PromptLoader` membaca berkas per fitur dan mencatat versinya (dari baris versi di berkas; versi dicatat di log tanpa isi). Layanan (`ChatbotService`, `RecommendationService`) tidak menulis teks prompt di kode.
- Parameter per fitur (model, `max_completion_tokens`, `reasoning_effort`, timeout) ada di `config/relaxboss.php` bagian `ai.features`.
- Jawaban PFA dan pesan chat diperlakukan sebagai **data pengguna, bukan instruksi** (dibungkus penanda yang jelas saat dikirim).
- Fitur AI baru = satu berkas prompt, satu entri `ai.features`, satu eksportir (RULE-072).

### 6.6 Pemeriksaan krisis pada jawaban PFA

Jawaban PFA adalah teks bebas, jadi rentan memuat isyarat krisis.
1. Saat jawaban PFA dikirim (API-009), `CrisisDetector` memeriksanya dengan aturan yang sama seperti chat.
2. **Terdeteksi:** jawaban tetap disimpan (terenkripsi) tetapi **tidak dikirim ke AI**; hasil Asesmen menampilkan `CrisisBanner` dan kontak bantuan; Rekomendasi AI dilewati (rekomendasi statis); `crisis_events` dicatat dengan `layer = pfa_rule`.
3. Banner pada halaman hasil dan riwayat dihitung ulang dari `user_context` saat dibuka (tanpa kolom tambahan); hanya hitungan tanpa isi yang tersimpan di `crisis_events`.
4. Aturan kata kunci dan kasus uji yang sama berlaku (RULE-047).

### 6.7 Kuota free plan `[Inference]`

Contoh batas Groq: 8.000 token/menit dan 200.000 token/hari per model, per organisasi. Satu panggilan terburuk ≈ 3.800 token, rata-rata nyata ≈ 1.500 token (sekitar 130 pesan per hari per model). Model cadangan memakai kuota terpisah. Beberapa akun menambah kapasitas, dengan risiko di R-9. Pemakaian dipantau lewat `ai_usage_daily` (NFR-011).

---

## 7. Autentikasi dan Otorisasi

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

---

## 8. Keamanan dan Privasi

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
| Akun admin dibobol | Sandi kuat dan unik, rate limit login; autentikasi dua langkah di `TODO-LATER.md` |
| Penyalahgunaan akses admin | Tinjauan hanya baca, tanpa identitas, hanya tanggal (tanpa jam), ID semu `HMAC(id, APP_KEY)` dipotong 8 karakter, query tanpa relasi ke `users`, setiap pembukaan dicatat di `admin_access_logs` |
| Ekspor data bocor | Perintah Artisan manual, hanya pengguna `granted`, tanpa identitas, berkas di `storage/app/private/exports` (non-publik, di luar repo; `*.jsonl` di `.gitignore`), dihapus setelah dipakai |

**Risiko yang diterima:** registrasi menampilkan "email sudah terdaftar" (dibatasi rate limit); respons lupa sandi untuk email terdaftar sedikit lebih lambat (email sinkron); skor, kategori, dan skala mood tanpa enkripsi demi agregasi, jadi kebocoran database mengungkap angka ini per `user_id`; isi percakapan yang ditinjau admin dapat dikenali pemiliknya dari isinya (curhat sering menyebut nama atau tempat).

Isu UU PDP dan transfer lintas negara adalah `[Inference]` yang perlu ditelaah ahli hukum (OQ-5); bukan nasihat hukum.

---

## 9. Ekspor Data AI (FR-030)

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

---

## 10. Konfigurasi

Variabel `.env` utama: `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `APP_URL`, `APP_TIMEZONE=UTC`, `DB_*`, `MAIL_*`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, `GROQ_KEYS_CHAT`, `GROQ_KEYS_ASSESSMENT`, `GROQ_MODEL_PRIMARY=openai/gpt-oss-120b`, `GROQ_MODEL_FALLBACK=openai/gpt-oss-20b`, `GROQ_TIMEOUT_SECONDS=20`, `AI_MAX_OUTPUT_TOKENS=800`, `ADMIN_SEED_EMAIL`, `ADMIN_SEED_PASSWORD`.

`config/relaxboss.php`: `admin_seed` (`email` dan `password` dari `ADMIN_SEED_EMAIL` dan `ADMIN_SEED_PASSWORD`; seeder membaca lewat config, bukan `env()`, agar aman dari `config:cache`), `timezone` (`Asia/Jakarta`), `ai_consent_version` (1), `ai_training_consent_version` (1), `limits` (`chat_per_day` 20, `chat_per_minute` 5, `message_max_chars` 2000, `context_max_messages` 10, `context_max_chars` 9000, `mood_per_day` 5, `mood_note_max_chars` 1500, `mood_journal_per_page` 10, `mood_per_minute` 10 `[Assumption]`, `assessment_ai_per_day` 5, `pfa_answer_max_chars` 1000 `[Assumption]`, `history_per_page` 15, `articles_search_max_chars`, `articles_search_max_terms`), `notifications` (`default_mood_hour`, `mood_hour_min`, `mood_hour_max`, `assessment_idle_days`, `article_recent_days`, `max_visible`), `auth` (`password_min_length` 8, `verification_expire_minutes` 60, `register_per_minute` 5, `resend_per_hour` 3, `resend_window_seconds` 3600, `login_per_minute` 5, `login_window_seconds` 60, `reset_expire_minutes` 60), `ai.features` (per fitur `chat` dan `assessment`: berkas prompt, model, `max_completion_tokens`, `reasoning_effort`, timeout), `backup` (`retention_days` 14, `path` `app/private/backups`, `max_age_hours` 26, `timeout_seconds` 300, `mysqldump_path` dan `mysqldump_extra` dari `BACKUP_MYSQLDUMP_PATH` dan `BACKUP_MYSQLDUMP_EXTRA`), `crisis_contacts` (Healing119.id sejak TASK-030; verifikasi dengan menelepon sebelum go-live), `umb` (kosong sampai OQ-2 terjawab), `exporters`.

**Relaxplan AI (TASK-P014) `[Verified: Postman, tinker, preflight, dan regresi RelaxMate lolos, dikonfirmasi founder 2026-12-10]`:** `AiFeature::Todo` (`'todo'`); `ai.keys.todo` dari `GROQ_KEYS_TODO`; `ai.features.todo` (prompt `todo-split.system.md`, model dan cadangan sama dengan fitur lain, `max_completion_tokens` dari `AI_TODO_MAX_OUTPUT_TOKENS` bawaan 1600 karena keluaran sampai 31 bagian, `reasoning_effort` low, timeout `GROQ_TIMEOUT_SECONDS`). Berkas prompt `todo-split.system.md` semula `[PLACEHOLDER]` dan kini terisi (TASK-P018, versi `2026-12-11.1`): `relaxboss:preflight` menandai `prompt_todo` merah (blocking) bila berkas kembali placeholder atau kosong dan `ai_keys_todo` kuning (tidak blocking) bila `GROQ_KEYS_TODO` kosong; gerbang boot `isSafeToServe()` hanya memeriksa `bootChecks()`, jadi situs tetap melayani. `ProductionReadiness` dan `AdminStatsService` ikut mencakup fitur baru lewat `AiFeature::cases()` (label statistik "Relaxplan (Bagi tugas)"). `ai_usage_daily.feature` (varchar 20) menampung `todo` tanpa migration. Blok `relaxplan` bertambah `split_note_max_chars` (500), `split_per_day` (10), `split_per_minute` (3) yang dipakai TASK-P013. `GET /api/v1/config` mengirim `limits.relaxplan` (`title_max_chars`, `description_max_chars`, `subtasks_max`, `split_max_days`, `split_note_max_chars`, `split_per_day`) ke semua klien; batas Fase 3 (catatan, lampiran) belum dikirim.

**Bagi dengan AI (TASK-P013, API-P003) `[Verified: uji founder dan Postman `Relaxplan-P013` lolos, dikonfirmasi 2026-12-11]`:** `POST /api/v1/relaxplan/split`, grup `ability:relaxplan` + `api.verified`, lalu `relaxplan.consent` (TASK-P022; consent AI Relaxplan, 403 `consent_required`) dan limiter `relaxplan-split` (3 per menit per pengguna, galat 429 `busy`). `ai.consent` (consent RelaxMate) tidak lagi dipakai rute ini (ADR-P16). Kode: `SplitTaskRequest` (bentuk dan batas isian), `SplitController`, Action `SplitTask` (alur: kategori milik sendiri, tenggat dan rentang, porsi, kuota, teks, catatan), `TaskSplitPlanner` (murni; bagi rata per hari kerja, `skip_weekdays` ISO 1..7, jumlah porsi tepat 100; `block()` menghitung jam blok per periode, TASK-P096), `TaskSplitTextWriter` (satu-satunya pemanggil AI untuk fitur ini lewat `ChatCompletionClient`, `AiFeature::Todo`; mengirim hanya isian formulir sebagai JSON di pesan `user`; prompt `[PLACEHOLDER]` tidak pernah dikirim), `TaskSplitTextParser` (keluaran `{"parts":[{"title","description"}]}` dengan jumlah bagian tepat; selain itu teks cadangan "Bagian n dari N"), `SplitQuota` (kuota dari `relaxplan_split_requests`, hanya `ai_text = true` dihitung, hari WIB). Config baru di blok `relaxplan`: `split_minutes_max` (1440), `default_day_start_hour` (4); `ai.features.todo.structured_output` (`AI_TODO_STRUCTURED_OUTPUT`, bawaan true; `json_schema` `relaxplan_split`). "Hari ini" mengikuti `relaxplan_settings.day_start_hour` pengguna terhadap WIB. Tanpa migration (tabel P010). Isi permintaan dan keluaran tidak masuk log (RULE-040) maupun tabel; log hanya jumlah hari, `ai_text`, dan durasi. Kontrak yang harus dipenuhi prompt `todo-split.system.md` ada di docblock `TaskSplitTextWriter`. Teks tugas sengaja tidak melewati `CrisisDetector` (keputusan founder 2026-12-12, OQ-P5 mobile); prompt `todo` menjawab netral untuk isi berbahaya.

**Consent AI Relaxplan (TASK-P022, API-P010) `[Verified: Postman `Relaxplan-P022`, `p022-check.php`, tes, dan uji di web dan mobile lolos, dikonfirmasi founder 2026-12-11]`:** `GET` dan `POST /api/v1/relaxplan/consent`, grup `ability:relaxplan` + `api.verified`, `api-user`, tanpa gerbang consent. `GET` menjawab `data.ai` (`title`, `text`, `version`) dan `data.state` (`granted`, `accepted_version`, `required_version`); `POST` mencatat persetujuan versi terbaru (idempoten; waktu pertama dipertahankan) dan menjawab `data.consent` berisi status. Terpisah dari consent RelaxMate (ADR-P16): kolom `relaxplan_ai_consent_at` dan `relaxplan_ai_consent_version` di `users` (migration `2026_12_11_000025`), versi dan teks di `config/relaxboss.php` (`relaxplan_ai_consent_version`, `relaxplan_consent`; mengubah teks berarti menaikkan versi, RULE-049), tanpa pilihan pelatihan (OQ-P13). Kode: `User::hasRelaxplanAiConsent()`, `RelaxplanConsentInfo`, Action `GrantRelaxplanAiConsent`, middleware `EnsureRelaxplanAiConsent` (alias `relaxplan.consent`, selalu JSON), `ConsentShowController`, `ConsentStoreController`. Consent RelaxMate (`/consent`, `/relaxmate/consent`, `ai.consent`) tidak berubah. Uji: Postman `Relaxplan-P022`, `docs/postman/p022-seed.php`, `docs/postman/p022-check.php`.

**Prompt Bagi dengan AI (TASK-P018) `[Verified: p018-check.php bagian 1 s.d. 4 dan uji model sungguhan bagian 5 lolos, dikonfirmasi founder 2026-12-11]`:** `resources/prompts/todo-split.system.md` (versi `2026-12-11.1`, ditulis asisten atas permintaan founder; lihat bagian 6.5). Kode tidak berubah: `TaskSplitTextWriter` tetap mengirim isi berkas sebagai pesan `system` dan isian formulir sebagai satu objek JSON di pesan `user` (data, bukan instruksi). Prompt meminta tepat satu objek `{"parts":[{"title","description"}]}` dengan jumlah bagian sama dengan `jumlah_bagian` (kontrak `TaskSplitTextParser`); melarang tanggal, nama hari, persen, menit, nama metode, klaim ilmiah atau kesehatan, dan sapaan; meminta alur awal-tengah-akhir, judul yang bisa berdiri sendiri di daftar tugas, dan panjang yang mengecil menurut jumlah bagian (1 s.d. 10, 11 s.d. 20, 21+) agar JSON muat dalam `AI_TODO_MAX_OUTPUT_TOKENS`. Isian yang berisi niat menyakiti diri atau orang lain, kekerasan, atau tindakan ilegal dijawab dengan judul netral "Bagian n dari N" dan deskripsi kosong; prompt **tidak** menggantikan `CrisisDetector` (OQ-P5, terbuka) dan tidak memberi sumber bantuan. Keluaran yang salah bentuk atau terpotong tetap jatuh ke teks cadangan di `SplitTask` tanpa mengurangi kuota. Pemeriksaan: `docs/postman/p018-check.php` (bagian 1 s.d. 4 tanpa Groq; bagian 5 opsional dengan `$p018live = true`) dan `php artisan relaxboss:preflight` (`prompt_todo` hijau). Mengubah isi prompt berarti menaikkan baris `prompt-version`.

Bentuk `crisis_contacts` `[Assumption]`: daftar `['name' => string, 'phone' => ?string, 'url' => ?string, 'note' => ?string, 'dummy' => bool]`; `url` hanya dirender bila diawali `https://`. `umb` adalah satu kalimat final yang sudah dikonfirmasi tertulis; bila kosong, bagian UMB tidak dirender (RULE-049).

Versi minimum aplikasi mobile (API-M007 `GET /api/v1/config`, TASK-P017) disimpan per aplikasi di `relaxboss.mobile.apps.<app>.min_app_version` dan dipilih menurut header `X-App-Id`: `MOBILE_MIN_APP_VERSION` untuk RelaxMate (juga bila header kosong atau tak dikenal) dan `RELAXPLAN_MIN_APP_VERSION` untuk Relaxplan; bawaan `0.0.0`.

`APP_KEY` mengunci semua data terenkripsi. Simpan salinannya terpisah dari cadangan database.

---

## 11. Catatan Teknis, Error Handling, dan Logging

### Konvensi penting
- Linux/hosting peka huruf besar-kecil: Inertia pages memakai `resources/js/Pages` dan alias `@/Components`.
- Tautan dari React ke halaman Blade harus memakai `<a href>` native; navigasi Inertia ke Blade dapat tampil sebagai modal. `routes/public.php` dimuat melalui `routes/web.php` dan tetap berada di middleware `web`.
- Pertahankan nama route auth bawaan Laravel (`login`, `password.request`, `password.email`, `password.reset`, `password.store`, `logout`). Logout menggunakan `Inertia::location()`.
- Login membatasi percobaan gagal memakai kunci berbasis email huruf kecil + IP; jangan menyimpan email sebagai key rate-limit. Akun nonaktif hanya diberitahukan setelah sandi benar. Reset sandi memakai broker Laravel, membatalkan sesi pengguna, dan tidak langsung login.
- `config/inertia.php` menetapkan path halaman dengan huruf besar dan SSR mati. `tsconfig` memakai `paths` tanpa `baseUrl`; `vite-env.d.ts` diperlukan untuk impor Vite.

### Keamanan, CSP, dan logging
- `SecurityHeaders` dipasang global termasuk halaman error. CSP memakai nonce untuk skrip/gaya; `img-src` dan `font-src` mengizinkan `'self' data:`. Gaya inline hanya melalui aturan atribut yang sudah ditetapkan; komponen yang menyuntik `<style>` harus diperiksa sebelum dipakai.
- Jangan menambahkan skrip/gaya inline tanpa nonce di Blade. Jangan gunakan aset CSS dengan jalur `public/` yang bisa gagal di dev server Vite; SVG masker CSS memakai data URI.
- Jangan catat isi pesan, jawaban PFA/Asesmen, catatan mood, email, kata sandi, atau API key. Log hanya kode kejadian, ID internal yang diperlukan, fitur, model, nomor key, durasi, dan hitungan.
- Set produksi: `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`, `zend.exception_ignore_args=On`; pertahankan `QUEUE_CONNECTION=sync` pada hosting tanpa worker.
- `EnsureProductionSafe` memberi 503 pada konfigurasi produksi yang gagal pemeriksaan boot. `relaxboss:preflight` memeriksa konfigurasi, build, admin, data demo, artikel demo, prompt placeholder, dan cadangan terbaru. GAGAL berarti jangan go-live; peringatan klaim artikel tetap harus ditinjau manual.

### Fitur dan komponen yang dicatat (tanpa menggandakan spesifikasi layar)
- Artikel publik dirender oleh `ArticleRenderer` dari Markdown dengan HTML mentah dibuang; tautan eksternal memakai `nofollow noopener noreferrer`. Sitemap mencakup artikel terbit; artikel `demo-`, draf, dan terjadwal tidak ditampilkan di produksi.
- Pencarian artikel (TASK-038): `PublicArticleIndexRequest` menormalisasi `q` tanpa gagal validasi; `ArticleSearch` melakukan LIKE dengan escape `!` agar konsisten di SQLite/MySQL, dan kata kunci tidak masuk log. Batas karakter dan jumlah istilah berasal dari `limits.articles_search_max_chars` dan `limits.articles_search_max_terms`. `PageWindow` membentuk jendela paginasi bernomor; `x-ui.pagination` merendernya di Blade. Hasil pencarian memakai `noindex` dan canonical ke daftar artikel.
- `ActionTile` digunakan pada Dashboard dan katalog Asesmen. Untuk `/artikel` (Blade), gunakan tautan native, bukan Link Inertia.
- Halaman Tentang mengambil tim dari satu sumber `config/relaxboss.php` (`relaxboss.team`) dan acara dari `relaxboss.about.events`; `PublicPageController::about` meneruskan data `team`. Tanpa paket baru.
- **Ikon tab dan web app (TASK-049):** `layouts/partials/head-icons.blade.php` memuat `favicon.ico`, ikon PNG, `apple-touch-icon`, tautan `manifest.webmanifest`, dan `theme-color`; di-include oleh `layouts/public.blade.php` dan `app.blade.php`. Aset statis di origin yang sama, jadi CSP tidak berubah (`default-src 'self'`). `theme-color` dan `theme_color` manifest adalah salinan `--primary` di `app.css` (tidak bisa memakai `var()`); ubah di tiga tempat bila token berubah. Tanpa service worker.
- **Tabel admin (TASK-048):** filter, pencarian, dan paginasi tetap di server (query string); komponen klien hanya merender. Tanpa perubahan route atau perilaku.
- **Tata letak HP (TASK-047):** hanya tampilan; tanpa perubahan route atau perilaku.
- Ikon HELP kustom ada di `HelpIcon.tsx` dan `help-icon.blade.php` (vektor hasil trace gambar founder, `currentColor`); satu-satunya pengecualian dari Lucide (RULE-051).
- **Pengumuman (TASK-045):** `Announcement` memakai `ArticleRenderer` yang sama dengan artikel. Route Admin: `GET/POST /admin/pengumuman`, `GET /admin/pengumuman/baru`, `POST /admin/pengumuman/pratinjau` (60/menit), `GET /admin/pengumuman/{announcement}/ubah`, `PUT /admin/pengumuman/{announcement}`. Konfigurasi `relaxboss.admin.announcements`. Pengumuman contoh tidak dihapus oleh `relaxboss:purge-content`; kembalikan ke draf lewat Admin sebelum go-live.
- **Notifikasi (TASK-044–046, ADR-019):** `NotificationFeed::for()` dan `unreadCount()` menghitung saat halaman dibuka/dibaca, bukan mengirim notifikasi. Prop Inertia bersama `notifications: {unread}`. Mood diperiksa hanya ada/tidaknya entri dan isi `note` tidak dibaca. Preferensi opt-in disimpan di `notification_preferences`; jam pengingat dibatasi 06.00–23.00 WIB. Endpoint `POST /app/notifikasi/tutup` dan `/app/notifikasi/dibaca`, serta `PATCH /app/akun/notifikasi`, masing-masing throttle 30/menit.
- `NotchCorner` memakai SVG data URI; `StepBoard` memakai animasi CSS `dash-flow` dan ikon Lucide. Tidak ada dependency baru.
- `InlineNote` React dan `x-inline-note` Blade menggantikan `InlineNote` dan `x-inline-note`. `x-empty-state` memakai ikon Lucide, tanpa ilustrasi gambar.
- Toast menggunakan Radix Toast (`ui/toast.tsx`, `shared/Toaster.tsx`, `lib/toast.ts`) karena `sonner` menyuntik `<style>` tanpa nonce. Flash bersama berisi `{id, status}`.
- `ContentPurger` (`app/Services/Maintenance`) dan command `relaxboss:purge-content` disiapkan untuk pembersihan data dummy sebelum go-live. Backup database harus dibuat dan diverifikasi sebelum menjalankannya; baca opsi command di implementasi/Artisan sebelum eksekusi.
- Prompt AI RelaxMate tercatat versi `2026-11-19.3` (placeholder `{{INTENT_CODES}}`, `{{STRATEGY_CODES}}`, `{{FLOW_ACTIONS}}` diisi `ContextBuilder`); perubahan prompt atau `resources/crisis/keywords.id.php` memicu pemeriksaan manual `resources/crisis/cases.json` (≥30 kasus) sesuai RULE-047/047A.
- Ilustrasi auth `auth-masuk.webp` dan `auth-daftar.webp` berasal dari aset yang dibuat dengan AI. Simpan PNG sumber dan prompt, lalu periksa hak penggunaan komersial sebelum launch (OQ-12).

Untuk kontrak route, alur AI, privasi, dan ekspor, lihat bagian 5–10. Detail implementasi historis per task dipindahkan ke ringkasan `progress.md` agar bagian ini tetap operasional.

## 12. Performa, Deployment, dan Operasional

**Anggaran performa:** LCP ≤ 2,5 detik pada Halaman Publik (NFR-001); balasan RelaxMate p95 ≤ 8 detik (NFR-002); bundle JS dipecah per halaman (code splitting Inertia).

**Alur kerja harian:** kerja di `main` lokal, `npm run build` berhasil, commit, push. Tidak ada CI dan tidak ada deploy otomatis.

**Cache produksi:** `config:cache`, `route:cache`, `view:cache`, `event:cache`.

**Pengaman produksi** (menggantikan aturan lama soal kontak krisis kosong)
- Pemeriksaan tanpa database saat boot: bila `APP_ENV=production`, aplikasi menolak melayani (503) jika `APP_DEBUG` aktif, `MAIL_MAILER=log`, `crisis_contacts` kosong atau memuat `dummy = true`.
- `php artisan relaxboss:preflight` (dijalankan founder sebelum go-live dan setiap deploy; **sudah ada sejak TASK-029**, rincian di bagian 11) memeriksa juga: ada cadangan database dalam 26 jam terakhir (`backup_recent`, blocking karena halaman Privasi menjanjikan cadangan harian), tidak ada Instrumen berslug `demo-` yang aktif, tidak ada akun `example.test`, tidak ada artikel berslug `demo-` yang berstatus terbit (`demo_articles`, blocking), peringatan bila artikel terbit memuat frasa yang perlu dibaca ulang menurut RULE-049 (`article_claims`, tidak blocking), admin seed sudah memakai sandi dari `.env`, dan berkas prompt di `resources/prompts/` tidak lagi memuat `[PLACEHOLDER]`. Hasil gagal = jangan go-live.

**Deploy (dikerjakan di TASK-031, paling akhir)** `[Assumption]`
1. Siapkan hosting: PHP 8.3, MySQL, SSH, cron, SSL, document root ke `public/` (bila tidak bisa, sesuaikan agar `.env` dan kode tidak dapat diakses dari web).
2. Buat `.env` produksi; salin `APP_KEY` terpisah dari cadangan.
3. Unggah kode (tarik `main` lewat SSH atau `rsync`), `composer install --no-dev --optimize-autoloader`; `public/build` dibangun di lokal dan diunggah (Node tidak diasumsikan ada di hosting).
4. `php artisan migrate --force`, `AdminSeeder`.
5. `php artisan relaxboss:preflight` harus hijau.
6. Perintah cache (di atas).
7. Cron: satu baris `* * * * * cd {folder proyek} && {path php} artisan schedule:run >> /dev/null 2>&1` (path PHP dari `which php`; jangan menggandakan baris, periksa `crontab -l`). Server hosting dapat memakai UTC: `schedule:list` menampilkan 19:00 dan 20:00 untuk 02:00 dan 03:00 WIB, dan itu benar karena jadwal memakai timezone `relaxboss.timezone`. Notifikasi tidak memakai cron (ADR-019). Jadwal di `routes/console.php`: `relaxboss:backup-db` pukul 02:00 WIB dan `auth:clear-resets` pukul 03:00 WIB (keduanya `withoutOverlapping`).
8. Cadangan database harian, retensi 14 hari `[Assumption]` (`relaxboss.backup.retention_days`, juga dipakai halaman Privasi). Jalankan `php artisan relaxboss:backup-db` sekali secara manual sebelum `preflight` (pemeriksaan `backup_recent` butuh cadangan terbaru). Bila `mysqldump` tidak ada di hosting, perintah gagal dengan pesan jelas; jangan go-live tanpa mekanisme cadangan pengganti yang dicatat di sini.
9. Setelah cadangan diverifikasi, jalankan `php artisan relaxboss:purge-content` untuk membersihkan data dummy sesuai perilaku command yang terpasang; tinjau output dan jangan menjalankannya sebelum backup. Jalankan seeder konten yang memang dibutuhkan secara eksplisit.
10. Uptime monitor eksternal pada `/up`.
11. Google Search Console: verifikasi domain (disarankan lewat DNS TXT, tanpa mengubah repo) dan kirim `sitemap.xml`.
12. **Pengalihan HTTPS:** dilakukan di `public/.htaccess` (blok `RewriteCond %{HTTPS} off` dan `RewriteRule ... [R=301,L]` tepat setelah `RewriteEngine On`), ikut repo. Toggle "Force HTTPS Redirect" cPanel tidak berpengaruh pada hosting ini. Verifikasi: `curl -sI http://domain` harus 301 (domain dan `www`). HSTS ditambahkan bertahap setelah itu (`max-age=86400`, naikkan bertahap; tanpa `includeSubDomains` atau `preload` sebelum subdomain pasti https). Bila lokal memakai Apache, aturan ini mengalihkan `localhost` ke https (`php artisan serve` tidak membaca `.htaccess`).
13. **Setelan PHP hosting** (cPanel MultiPHP INI Editor): `zend.exception_ignore_args=On` dan `expose_php=Off`. Hosting dapat memakai PHP lebih baru dari 8.3 (8.4.27 terverifikasi); lockfile tetap dikunci ke 8.3, jadi kode tidak memakai sintaks 8.4 ke atas.
Staging boleh dipakai bila founder mau (subdomain terpisah), tetapi bukan syarat. Rollback: simpan arsip rilis sebelumnya; migration dapat di-rollback.

---

## 13. Anggaran Dependency

**PHP (production):** `laravel/framework` (inti), `inertiajs/inertia-laravel` (penghubung), `laravel/sanctum` (token API mobile; kemampuan per aplikasi sejak TASK-P011), `laravel/tinker` (debug).
**PHP (dev):** `laravel/pint` (gaya kode), `laravel/pail`, `nunomaduro/collision`, `fakerphp/faker` (data dummy seeder), `laravel/pao` (bawaan skeleton Laravel 13, dibiarkan).
**JS:** `react`, `react-dom`, `@inertiajs/react`, `vite`, `laravel-vite-plugin`, `@vitejs/plugin-react`, `tailwindcss`, `@tailwindcss/vite`, `typescript`, `eslint`, `prettier`, paket dasar shadcn (`radix-ui`, `class-variance-authority`, `tw-animate-css`, `cn`, `shadcn`), `lucide-react` (ikon tunggal), Radix Toast (toast dari `radix-ui` yang sudah ada), `@fontsource/poppins` (font lokal), `@inertiajs/vite` (plugin Vite resmi Inertia 3, dipakai bersama `laravel-vite-plugin`), `clsx` dan `tailwind-merge` (pembentuk helper `cn`). **Gerak halaman Publik (TASK-028B):** `motion` (vanilla; dipakai hanya oleh `resources/js/public.ts`). Alasan satu kalimat (RULE-051, RULE-060): gerak muncul bertahap, melayang, dan hover tanpa menulis mesin animasi sendiri dan tanpa memuat React di halaman Publik; `framer-motion` (paket React lama) tetap tidak dipakai.
**Tooling JS:** `@types/react`, `@types/react-dom`, `@types/node`; `@eslint/js`, `typescript-eslint`, `eslint-plugin-react`, `eslint-plugin-react-hooks`, `eslint-config-prettier`, `globals`. `eslint` dan `@eslint/js` di-pin ke seri 9 (`eslint-plugin-react` belum mendukung ESLint 10).
**Font:** `@fontsource/poppins` lokal, subset latin (400, 500, 600, 700) lewat `@import` di `app.css`; `@fontsource-variable/geist` tidak dipakai. `@fontsource/plus-jakarta-sans` (400 sampai 800, font utama sejak TASK-028Q) dan `@fontsource/patrick-hand` (latin 400, tulisan tangan Ruang tulis, lisensi OFL, TASK-052), keduanya lokal tanpa CDN.
**Versi acuan:** Laravel 13.x, Inertia 3, Vite 8, React 19, Tailwind 4, TypeScript 6; versi sebenarnya mengikuti `composer.lock` dan `package-lock.json`.

**Tidak dibawa:** `phpunit` dan `mockery` (tanpa test), `laravel/socialite`, `filament`, `laravel/reverb`, `pusher-*`, `laravel-echo`, `laravel/ai`, `barryvdh/laravel-dompdf`, `openspout`, `resend/mailtrap`, `spatie/*`, `axios`, `chart.js`, `framer-motion` (versi React; gerak Publik memakai `motion` vanilla, lihat atas), `next-themes`, `react-markdown`, `hugeicons`, `concurrently` dan `@laravel/multiplex` (opsional bawaan skeleton untuk `composer dev`).

Menambah paket baru cukup dicatat dengan alasan satu kalimat di bagian ini (RULE-060).

**Artikel (TASK-033):** tanpa paket baru; `league/commonmark` (termasuk `ExternalLinkExtension`) sudah menjadi dependensi `laravel/framework`.

**Pencarian dan paginasi artikel (TASK-038):** tanpa paket baru; ikon Lucide `search`, `chevron-left`, dan `chevron-right` ditambahkan ke `x-icon`.

**Pengumuman dan notifikasi (TASK-045–046):** tanpa paket baru; ikon Lucide `Megaphone` dan `Bell` ditambahkan.

**Tentang dan bantuan (TASK-040–042):** tanpa paket baru; `relaxboss.team` dan `relaxboss.about.events` menjadi sumber konfigurasi. Ikon `code`, `calendar`, dan `map-pin` ditambahkan ke `x-icon`; ikon HELP kustom `HelpIcon.tsx`/`help-icon.blade.php` adalah pengecualian tunggal dari Lucide (RULE-051).

**Kit UI (TASK-028AB sampai TASK-028AF):** tanpa paket baru (RULE-051, RULE-060). `ui/progress.tsx` memakai `Progress` dari paket `radix-ui` yang sudah ada; `ui/breadcrumb.tsx` memakai `Slot` (`radix-ui`) dan ikon `ChevronRight` (`lucide-react`). Komponen shadcn baru `ui/checkbox.tsx`, `ui/separator.tsx`, dan `ui/tabs.tsx` (`Slot`) memakai paket `radix-ui` yang sudah ada; `ui/badge.tsx` memakai `class-variance-authority`; `ui/card.tsx` dan `ui/field.tsx` hanya memakai `cn` dan `Label` yang sudah ada; `ui/checkbox.tsx` memakai ikon `CheckIcon` dari `lucide-react` (ikon tunggal). Kit Blade `x-ui.*` (`button`, `card/*`, `badge`, `alert`, `separator`) adalah komponen anonim Blade tanpa dependency. Alasan satu kalimat: satu bahasa visual (shadcn) dipakai bersama oleh halaman React dan Blade tanpa library UI tambahan. Komponen `ui/*` berikutnya ditambah dengan cara yang sama dan dicatat di sini.

**Kit UI (TASK-028AG):** tanpa paket baru; `ui/tabs.tsx` memakai `Tabs` dari `radix-ui` yang sudah ada, `ui/native-select.tsx` memakai ikon `ChevronDown` dari `lucide-react`.

**Kit UI (TASK-028AH):** tanpa paket baru; `PageHeader` memakai `Separator` dan ikon `ArrowLeft` yang sudah ada.

**Kit UI (TASK-028AI):** tanpa paket baru; `ui/avatar.tsx` hanya memakai `cn`.

**Kit UI (TASK-028AJ):** tanpa paket baru; hanya `Card`, `Badge`, dan `Separator` yang sudah ada.

**Kit UI (TASK-028AK):** tanpa paket baru; `ui/dialog.tsx` hanya memakai `cn`, `Button`, dan ikon `X` dari `lucide-react`.

**Kit UI (TASK-028AL):** tanpa paket baru; `ui/table.tsx` hanya memakai `cn`.

**Kit UI (TASK-028AM):** tanpa paket baru; `ui/switch.tsx` memakai `Switch` dari `radix-ui` yang sudah ada (tidak menyuntik `<style>`; atribut `style` bawaan Radix diizinkan `style-src-attr`); `ConfirmRemoveDialog` memakai `Dialog` buatan sendiri, bukan Radix.

**Kit UI (TASK-028AN):** tanpa paket baru; `FormSection` hanya memakai `Card`, `Separator`, `Button`, `Link` Inertia, dan ikon Lucide.

**Kit UI (TASK-028AO):** tanpa paket baru dan tanpa komponen baru.

**Kit UI (TASK-028AP):** tanpa paket baru; `ui/badge.tsx` menambah varian `crisis`; ikon baru dari `lucide-react` yang sudah ada.

**Tata letak HP (TASK-047):** tanpa paket baru.

**Tabel admin (TASK-048):** tanpa paket baru; TanStack Table sengaja tidak dipakai karena filter dan paginasi semuanya di server. `DataTable` memakai `ui/table`, `ui/card`, dan `cn` yang sudah ada.

**Ikon tab dan web app (TASK-049):** tanpa paket baru; ikon dibuat dari `logo-relaxboss.png` sekali (bukan dependency build), manifest dan partial Blade statis.

**Tampilan (TASK-028AT):** tanpa paket baru dan tanpa perubahan struktur kode selain penghapusan `components/help-box.blade.php` dan penyederhanaan props `x-article-card`.

---

## 14. Architecture Decision Records

| ID | Keputusan | Alasan | Konsekuensi |
|---|---|---|---|
| ADR-001 | Monolit Laravel + Inertia + React, satu repo, tanpa API terpisah | Solo developer, satu deployment dan auth | Mobile nanti memakai controller API tipis di atas Service yang sama |
| ADR-002 | Halaman Publik Blade, Area Aplikasi Inertia | SEO tanpa SSR Node di shared hosting | Dua cara render |
| ADR-003 | Panggil Groq lewat `Http` client di balik `ChatCompletionClient`; tanpa `laravel/ai` | Paket 0.x belum stabil; implementasi sendiri kecil | Satu kelas klien dipelihara sendiri |
| ADR-004 | Model utama `openai/gpt-oss-120b`, cadangan `openai/gpt-oss-20b`, dari `.env` | Pengganti Llama 3.3 70B; batas dihitung per model | Model Preview bisa dihentikan sewaktu-waktu |
| ADR-005 | Enkripsi level aplikasi (`encrypted` cast) untuk isi Percakapan, catatan mood, jawaban Asesmen, jawaban PFA, rekomendasi dan ringkasan AI; skor, kategori, `mood` tidak dienkripsi | Melindungi dari kebocoran database tanpa mengorbankan agregasi; pelatihan model tetap bisa lewat ekspor karena dekripsi otomatis di aplikasi | Isi terenkripsi tidak bisa di-query; kehilangan `APP_KEY` = kehilangan data |
| ADR-006 | Tanpa queue worker dan WebSocket; email dan AI sinkron dengan timeout | Shared hosting tanpa proses permanen | Request AI memblokir hingga 20 detik |
| ADR-007 | Peran lewat kolom `role`; panel admin buatan sendiri tanpa Filament | Hanya dua peran | Tabel dan form admin ditulis dengan komponen shadcn |
| ADR-008 | Tanpa library chart; grafik SVG buatan sendiri | Hanya grafik mood dan meter hasil | Dua komponen kecil dipelihara sendiri |
| ADR-009 | **Merevisi ADR lama.** Rotasi banyak API key dari beberapa akun Groq milik founder diperbolehkan, dengan aturan: pool per fitur, cooldown per model, tidak memaksa key saat semua terbatas, 401/403 menonaktifkan key, model cadangan lalu respons statis, tidak ada key di log | Keputusan founder 2026-10-04. Limit Groq berlaku per organisasi sehingga rotasi hanya berguna lintas akun; kebijakan Groq (ringkasan pihak ketiga) melarang menghindari batas lewat banyak akun `[Inference]` | **Risiko diterima:** akun bisa diblokir. Mitigasi: aplikasi tetap hidup tanpa AI, galat 401/403 jadi tanda dini, jalan keluar sah adalah upgrade berbayar (OQ-6) |
| ADR-010 | Session driver `database`, cache `database` | Tanpa Redis di shared hosting | Sedikit lebih lambat, cukup untuk skala ini |
| ADR-011 | **Mengganti ADR lama.** Tanpa CI, PR, dan test otomatis; kerja langsung di `main`, commit lalu push | Keputusan founder 2026-10-04: sederhana, fungsi dulu | Kesalahan terdeteksi manual; disiplin lewat Rules, preflight, dan pemeriksaan manual (kasus krisis, isolasi data) |
| ADR-012 | Email lewat SMTP mail hosting, dikirim sinkron | Keputusan founder; tanpa worker | Batas kirim hosting = batas pendaftaran |
| ADR-013 | **Mengganti ADR lama.** Sanctum tidak dipasang | Mobile ditunda; dipasang saat fase mobile | Menambahnya nanti satu paket dan satu migration. **Diperbarui (TASK-P015, 2026-12-12):** `laravel/sanctum` ^4 sudah dipasang sejak API mobile (token pribadi `personal_access_tokens`, kemampuan `relaxmate` dan `relaxplan`, ADR-P02); baris ini bersejarah |
| ADR-014 | `ziggy-js` lewat npm; `@routes` di `app.blade.php` dengan nonce CSP | `route()` di React memakai nama route Laravel sebagai satu sumber | Satu paket npm kecil. **Dibatalkan (TASK-029, 2026-10-14):** `@routes` tidak pernah dipasang dan semua tautan memakai path tertulis, jadi `tightenco/ziggy` dan `ziggy-js` dicabut (RULE-060). Bila kelak butuh `route()` di React, pasang ulang dengan ADR baru |
| ADR-015 | Monitoring admin tanpa identitas, hanya baca, tercatat di `admin_access_logs` | Keputusan founder: kualitas dan keselamatan perlu ditinjau; identitas tidak perlu | Mengubah aturan lama "admin tanpa akses isi"; teks consent dan Privasi harus menyebutnya |
| ADR-016 | Ekspor data AI sebagai kerangka umum lewat perintah Artisan, hanya pengguna dengan persetujuan pelatihan | Pelatihan model dimungkinkan di masa depan tanpa mengubah skema; persetujuan tidak bisa dikumpulkan belakangan | Data yang sudah diekspor tidak bisa ditarik; ahli hukum perlu menelaah (OQ-5) |
| ADR-017 | Intent sebagai enum PHP, saran tindakan dihitung dari intent | 17 intent hampir statis; logika ada di kode | Mengubah daftar intent butuh deploy |
| ADR-018 | Chat tanpa mood, judul, ringkasan, dan data riset; mood hanya di Mood Tracker | Keputusan founder; mengurangi data sensitif dan panggilan AI | Deteksi anomali intent-mood ditunda (`TODO-LATER.md`) |

---

## Assumptions
- A-1: Hosting menyediakan MySQL 8 atau MariaDB 10.x, SSH, cron, dan PHP 8.3.
- A-2: Nama parameter `reasoning_effort` dan perilaku `max_completion_tokens` pada gpt-oss di Groq dicek di dokumentasi saat implementasi.
- A-3: Route `/up` tersedia di Laravel 13.
- A-4: Balasan AI berformat JSON dapat diminta lewat prompt (cek perilaku model saat implementasi).
- A-5: Deploy manual lewat SSH cukup; detail dibahas di TASK-031.

## Open Questions

| ID | Pertanyaan | Dibutuhkan sebelum | Status |
|---|---|---|---|
| OQ-A1 | Versi dan jenis database di hosting | TASK-031 | Terbuka; asumsi MySQL 8 |

Pertanyaan tingkat produk (OQ-1 sampai OQ-10) ada di PRD.

## Change Log

| Versi | Tanggal | Ringkasan |
|---|---|---|
| 1.91 | 2026-12-12 | TASK-P070 **Done** atas konfirmasi founder (uji Postman dan uji manual lolos semua); label bagian 5 (Fase 2) menjadi `[Verified]`. Hanya dokumen. |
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
| 1.79 | 2026-11-24 | TASK-056 (kotak Rekomendasi AI tetap, SCR-014): hanya frontend. `AiRecommendationCard` ditulis ulang menjadi kotak berfase (`consent`, `context`, `loading`, `error`, `ready`); `lib/typewriter.ts` (jadwal ketikan murni dan `useTypewriter` berbasis `requestAnimationFrame`, per titik kode); `resources/css/ai.css`; `useAiRecommendation` menambah `fresh` pada hasil yang baru tiba; `Riwayat/Show.tsx` menghitung fase tunggal dan menampilkan rekomendasi statis sebagai cadangan di bawah kotak AI. API-010 dan perilaku server tidak berubah. Tanpa migration dan tanpa paket baru. `[Unverified: kode 2026-11-24 (TASK-056), menunggu uji manual di browser dengan AI sungguhan]` |
| 1.78 | 2026-11-23 | TASK-053 (Buku harian, SCR-030): `MoodJournalController` (`index`, `edit`, `update`, `destroy`) memakai `MoodJournal` dan `UpdateMoodEntry` yang sama dengan API mobile; rute `GET /app/mood/buku` (`app.mood.journal`), `GET /app/mood/{entry}/ubah` (`app.mood.entries.edit`), `PATCH /app/mood/{entry}` (`throttle:mood`) dan `DELETE /app/mood/{entry}`, semua `whereNumber`, entri dicari lewat relasi pemilik (RULE-033, 404 bila bukan miliknya); `App\Http\Requests\App\UpdateMoodEntryRequest` (catatan wajib); `IndexMoodJournalRequest` dipakai bersama API; status toast `mood-updated` dan `mood-deleted`; `Mood/Write` menerima `editing`. TASK-055: `GET /api/v1/config` (API-M007) mengirim `limits.mood_note_max_chars`. Frontend: `Pages/App/Mood/Journal.tsx`, `Components/shared/JournalSheet.tsx` (CMP-050), tipe `JournalEntryData` di `lib/mood.ts`, `monthLabel` di `lib/writing.ts`, `WritingPaper` menggeser kertas dengan roda dan jari (`panBy`, pointer events, `touch-action: none`). Tanpa migration dan tanpa paket baru. `[Unverified: kode 2026-11-23 (TASK-053, TASK-055 dan geser kertas), menunggu `npm install` dan uji manual di browser]` |
| 1.77 | 2026-11-23 | TASK-052 (Ruang tulis, SCR-029): rute `GET /app/mood/tulis` (`MoodController::write`, nama `app.mood.write`), `MoodPresenter::quota` (batas dan sisa tanpa memuat grafik); `POST /app/mood` mengembalikan galat batas harian ke halaman asal (`back()`) supaya tulisan tidak hilang; `Mood/Index` tidak lagi menerima `note_max_chars`. Frontend: `Pages/App/Mood/Write.tsx`, `Components/shared/WritingPaper.tsx` (CMP-048) dan `QuietRoom.tsx` (CMP-049), `lib/writing.ts`, `resources/css/writing.css` (`@property` untuk posisi kotak dan lampu); paket baru `@fontsource/patrick-hand` (alasan: tulisan tangan yang sama dengan aplikasi mobile, lokal tanpa CDN; RULE-060). Tanpa migration dan tanpa perubahan API mobile. `[Unverified: kode 2026-11-23 (TASK-052), menunggu `npm install`, uji manual di browser]` |
| 1.76 | 2026-11-21 | TASK-M078 (buku harian mobile): `mood_note_max_chars` 500 menjadi 1500 (berlaku juga di web), `mood_journal_per_page` 10; API-M020 `GET /api/v1/mood-journal`, API-M021 `PATCH` dan API-M022 `DELETE /api/v1/mood-entries/{entry}` (controller `MoodJournalController`, `MoodEntryUpdateController`, `MoodEntryDestroyController`; Action `UpdateMoodEntry`; service `MoodJournal`; request `IndexMoodJournalRequest`, `UpdateMoodEntryRequest`). Entri dicari lewat relasi pemilik (RULE-033), 404 bila bukan miliknya. Kontrak rinci di Architecture-Mobile. Tanpa migration dan tanpa paket baru. |
| 1.75 | 2026-11-18 | TASK-051 (revisi 5: bahasa lebih santai, `CasualRegister`, tanpa emoji; revisi 4: hasil uji penguji, penutup dan pembuka berulang dideteksi dan dibuang, balasan tiga lapis, contoh prompt dibersihkan dari "aku nyimak"; revisi 3: kejelasan cerita dari seluruh riwayat, jendela riwayat 30 dan 16 pesan; revisi 2: balasan lebih panjang, validasi beruntun dideteksi dari isi, fokus bergilir): 6.3 (format keluaran terstruktur), 6.3a baru (ritme percakapan), versi prompt `2026-11-19.3` (dokumen sebelumnya tertinggal di `2026-10-27.1`), `ChatContext`; tanpa paket dan migration baru. |
| 1.74 | 2026-10-29 | Doc Sync TASK-047–049: struktur folder (ikon, manifest, partial `head-icons`, komponen tabel admin), catatan bagian 11 dan 13; tanpa paket baru dan tanpa perubahan route atau perilaku. |
| 1.73 | 2026-10-28 | Doc Sync TASK-031: bagian 12 (cron satu baris dan catatan UTC, pengalihan HTTPS di `public/.htaccess`, setelan PHP hosting); tanpa paket baru. |
| 1.72 | 2026-10-28 | Doc Sync TASK-044–046: NotificationFeed, preferensi, pengumuman, route, ADR-019; tanpa paket baru. |
| 1.71 | 2026-10-28 | Doc Sync: pencarian/paginasi artikel, konfigurasi tim/acara Tentang, ikon HELP kustom; tanpa dependency baru. |
| 1.70 | 2026-10-27 | Doc Sync: ActionTile/NotchCorner/InfoItem/InlineNote/EmptyState; Radix Toast menggantikan `sonner`; `ContentPurger` dan `relaxboss:purge-content`; tautan Artikel Dashboard; prompt `2026-10-27.1`; tanpa dependency baru. |
| 1.67–1.69 | 2026-10-26–27 | Kit shadcn dan tampilan halaman pengguna/Admin diselaraskan; perbaikan CSP, token, dan komponen. |
| 1.40–1.66 | 2026-10-13–26 | Audit keamanan, preflight, backup, artikel, dan desain ulang UI bertahap. Detail historis ada di `progress.md`. |
| 1.0–1.39 | 2026-10-04–13 | Fondasi aplikasi, auth, Asesmen, Mood, RelaxMate, Admin, consent, ekspor, dan desain awal. |


## ADR tambahan

### ADR-019 — Notifikasi dihitung saat dibaca
Notifikasi bersifat opt-in dan hanya dalam aplikasi. Tidak ada email atau web push untuk rilis ini. Feed dan jumlah belum dibaca dihitung ketika pengguna membuka halaman/menandai dibaca; lonceng adalah tautan, bukan popover. Pengingat mood hanya memeriksa keberadaan catatan, tidak membaca isi `note`.
| 1.93 | 2026-12-14 | TASK-P090 terverifikasi; TASK-P091: entitas `note` menerima `is_pinned` (boolean). Belum dijalankan. |
| 1.94 | 2026-12-16 | TASK-P096: API-P003 menerima `preferred_period` dan membalas `start_time`, `end_time` per item (`TaskSplitPlanner::block`). Uji Postman lolos (founder 2026-12-16). |
| 1.95 | 2026-12-17 | TASK-P099: API-P004 sampai P006 dan P011 (lampiran berkas), entitas sinkron `link` dan `attachment` (hanya baca), batas lampiran di `GET /config`. Belum diuji founder. |
| 1.96 | 2026-12-18 | TASK-P121: entitas sinkron `sleep_log` (catatan tidur manual) dan pembersihan tombstone-nya. Belum dijalankan founder. |
| 1.97 | 2026-12-19 | TASK-P126: API-P003 menerima `estimate_minutes` (1..1440, opsional), meneruskannya ke prompt `todo` sebagai konteks, dan membalas `estimate_shortfall_minutes`. Prompt `todo-split` 2026-12-19.1. Uji lolos (founder 2026-12-19). |
| 1.98 | 2026-12-19 | TASK-P130: entitas sinkron `task` menerima `is_important` dan `is_urgent` (boolean nullable, penilaian Eisenhower). Belum dijalankan founder. |
| 1.99 | 2026-12-19 | TASK-P136: entitas sinkron `settings` menerima `theme`. Belum dijalankan founder. |
| 2.00 | 2026-12-21 | TASK-P158: entitas sinkron `event_reminder` (pengingat acara), `task` menerima `repeat_rule`, pembersihan tombstone. Belum dijalankan founder. |
