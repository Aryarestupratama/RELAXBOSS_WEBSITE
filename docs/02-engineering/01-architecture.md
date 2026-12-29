# Architecture Overview

> Prinsip, stack, container, struktur folder, performa, dan anggaran dependency.

[← Indeks dokumentasi](../README.md)

## Daftar Isi

- [Prinsip](#prinsip)
- [Stack](#stack)
- [Konteks dan Container](#konteks-dan-container)
- [Struktur Folder](#struktur-folder)
- [Anggaran Dependency](#anggaran-dependency)
- [Asumsi](#asumsi)
- [Pertanyaan Terbuka](#pertanyaan-terbuka)

## Prinsip

1. **Satu monolit, satu repo, satu deployment.** Cocok untuk satu developer dan shared hosting.
2. **Logika bisnis di Action/Service, bukan di controller.** Controller tipis agar kelak controller API mobile memakai Service yang sama.
3. **Tanpa proses yang berjalan terus.** Tidak ada WebSocket, queue worker, atau SSR Node di server.
4. **Data sensitif diperlakukan paling hati-hati:** diminimalkan, dienkripsi di level aplikasi, tidak pernah masuk log.
5. **Sederhana dulu.** Founder membangun sendiri, langsung di `main`, tanpa PR, CI, atau test otomatis ([Engineering Guidelines](../04-process/01-engineering-guidelines.md)). Dokumentasi ada di `docs/`. Hosting dikerjakan paling akhir.
6. **Setiap dependency punya alasan satu kalimat** (bagian 12).

## Stack

| Lapisan | Pilihan | Alasan | Label |
|---|---|---|---|
| Bahasa server | PHP 8.3 | Versi minimum Laravel 13, tersedia di hosting |  persyaratan Laravel 13; dikunci dengan `config.platform.php = 8.3.0` di `composer.json` agar lockfile cocok dengan hosting |
| Framework | Laravel 13 | Ekosistem lengkap, sudah dikuasai |  |
| Penghubung | Inertia 3 (`inertiajs/inertia-laravel`, `@inertiajs/react`) | SPA tanpa API terpisah, satu auth |  |
| UI | React 19, TypeScript (strict) | Tipe aman, nilai plus portofolio | Versi sesuai lockfile |
| Bundler | Vite 8 + `laravel-vite-plugin` | Standar Laravel |  |
| Styling | Tailwind 4 + shadcn/ui (Radix) | Konsisten, dapat disesuaikan | Versi sesuai lockfile |
| Database | MySQL 8 atau MariaDB 10.x, utf8mb4 | Umum di shared hosting | (asumsi) (OQ-A1) |
| Halaman publik | Blade + Tailwind (CSS dari Vite) | SEO tanpa SSR Node (ADR-002) | Keputusan |
| AI | Groq API (kompatibel OpenAI) lewat Laravel `Http` client | Cepat, free plan | ADR-003, ADR-004, ADR-009 |
| Email | SMTP dari mail hosting | Keputusan founder | ADR-012 |

## Konteks dan Container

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

## Struktur Folder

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
  css/app.css                                          # token desain ([Design System](../03-design/01-design-system.md))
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
README.md                                            # ringkas; dokumentasi di docs/ (RULE-014)
```

**Lapisan:** `Controller -> FormRequest (validasi) -> Action/Service -> Model`. Controller dilarang berisi query kompleks atau aturan bisnis. Model dilarang memanggil HTTP eksternal.

**Komponen bersama:** `Components/ui/notch-corner.tsx` dan padanan Blade `x-ui.notch-corner`; `Components/shared/ActionTile.tsx`, `InfoItem.tsx`, `InlineNote.tsx`, serta `Toaster.tsx`; `Components/ui/toast.tsx` dan `lib/toast.ts`; Blade `x-inline-note` dan `x-empty-state`. `ActionTile` menerima tautan native untuk tujuan Blade. Flash UI dibagi sebagai `{id, status}`. **Tabel admin bersama (TASK-048):** `Components/shared/{DataTable,DataTableCard,TableToolbar,TableSearch,TableFilterTabs,TablePager}.tsx` dan `lib/adminTable.ts` (`ROW_BUTTON`, `MOBILE_CARD`); semua daftar admin memakainya. `ContentPurger` berada di `app/Services/Maintenance`; command `relaxboss:purge-content` dipakai sebelum go-live setelah backup diverifikasi.

## Anggaran Dependency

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

## Asumsi

- A-1: Hosting menyediakan MySQL 8 atau MariaDB 10.x, SSH, cron, dan PHP 8.3.
- A-2: Nama parameter `reasoning_effort` dan perilaku `max_completion_tokens` pada gpt-oss di Groq dicek di dokumentasi saat implementasi.
- A-3: Route `/up` tersedia di Laravel 13.
- A-4: Balasan AI berformat JSON dapat diminta lewat prompt (cek perilaku model saat implementasi).
- A-5: Deploy manual lewat SSH cukup; detail dibahas di TASK-031.

## Pertanyaan Terbuka

| ID | Pertanyaan | Dibutuhkan sebelum | Status |
|---|---|---|---|
| OQ-A1 | Versi dan jenis database di hosting | TASK-031 | Terbuka; asumsi MySQL 8 |

Pertanyaan tingkat produk (OQ-1 sampai OQ-10) ada di PRD.
