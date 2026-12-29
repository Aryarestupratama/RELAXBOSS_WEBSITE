# Status & Roadmap

> Kondisi proyek saat ini, milestone, dan keputusan yang masih terbuka.

[← Indeks dokumentasi](../README.md)

## Daftar Isi

- [Status Saat Ini](#status-saat-ini)
- [Roadmap](#roadmap)
- [Keterlacakan (ringkas)](#keterlacakan-ringkas)
- [Pertanyaan Terbuka](#pertanyaan-terbuka)
- [Keputusan Kunci (ringkas)](#keputusan-kunci-ringkas)

## Status Saat Ini

| Area | Status |
|---|---|
| Fitur inti (auth, Asesmen, Mood Tracker, RelaxMate, Admin) | Selesai |
| Artikel edukasi, notifikasi, pengumuman, backup, preflight | Selesai |
| Hosting | Aktif di `https://relaxboss.my.id` |

**Perlu ditindaklanjuti** (menurut catatan terakhir, cek kembali sebelum dikerjakan):

- Tutup OQ-1: sumber dan izin pemakaian setiap instrumen asesmen.
- Verifikasi kontak bantuan krisis dengan menelepon langsung.
- Jawab OQ-5 (kebijakan data penyedia AI dan UU PDP) sebelum data ekspor dipakai melatih model.
- Pastikan backup otomatis berjalan dan pasang uptime monitor.
- Selesaikan uji manual task yang masih berstatus `Doing` di [Task Board](../archive/01-task-board.md).

## Roadmap

Tanggal (asumsi). Hosting adalah task paling akhir.

| Milestone | Isi | Target | Task |
|---|---|---|---|
| M0 | Dokumen v1.0 | 2026-10-07 | selesai |
| M1 | Fondasi, Auth, Halaman Publik dasar + SEO dasar | 2026-10-25 | TASK-001 s.d. 007 (selesai) |
| M2 | Asesmen | 2026-11-15 | TASK-008 s.d. 011 (selesai) |
| M3 | Mood Tracker dan Dashboard | 2026-11-29 | TASK-012 s.d. 014 (selesai) |
| M4 | RelaxMate, krisis, rotasi key, consent | 2026-12-20 | TASK-015 s.d. 021 (selesai) |
| M5 | Hapus akun, admin, monitoring, ekspor | 2027-01-10 | TASK-022 s.d. 027 (selesai) |
| M6 | Audit, data nyata, artikel edukasi, hosting, go-live | 2027-01-17 | TASK-028 s.d. 035 (TASK-031 dikerjakan terakhir) |

## Keterlacakan (ringkas)

| Fitur | FR | Task |
|---|---|---|
| Auth | FR-001 s.d. 005 | 003 s.d. 006 |
| Halaman Publik dan SEO | FR-020, 022 | 007, 011, 028, 031 |
| Asesmen | FR-006 s.d. 010 | 008 s.d. 011, 021 |
| Mood Tracker | FR-011, 012 | 012 s.d. 014 |
| RelaxMate | FR-013 s.d. 018, 026 s.d. 029 | 015 s.d. 020 |
| Akun | FR-019 | 022 |
| Admin | FR-023, 024, 025, 031 | 023 s.d. 026 |
| Ekspor data AI | FR-030 | 027 |
| Artikel edukasi | FR-021, FR-032 | 032 s.d. 037 |

## Pertanyaan Terbuka

| ID | Pertanyaan | Dibutuhkan sebelum | Status |
|---|---|---|---|
| OQ-1 | Sumber dan izin Instrumen asli; periksa perilaku skor terbalik MBI | TASK-030 | Sebagian: enam Instrumen asli aktif di produksi (PHQ-9, GAD-7, DASS-21, K10, SWLS, WHO-5). Tutup setelah `source_reference` dan izin pemakaian tiap Instrumen terkonfirmasi (K10 perlu dicek sendiri) |
| OQ-2 | Catat izin dan batas penggunaan nama/logo UMB, Lab, tim, pembimbing, dan acara secara terpisah | TASK-030 | Sebagian dikonfirmasi founder pada 2026-10-28: penyebutan acara dan nama UMB di halaman Tentang boleh ditampilkan. Nama/jabatan dekan, kepala lab, dan peserta serta bentuk konfirmasi spesifik belum tercantum pada catatan yang tersedia; logo UMB dan kontak Lab (`PSYCH_LAB_HOTLINE_PHONE`) tetap belum terkonfirmasi. `relaxboss.umb` tetap kosong sampai klaim spesifik terverifikasi. |
| OQ-3 | Kontak bantuan krisis terverifikasi (ada pertentangan dengan arahan konsultasi ke Laboratorium Terapan Psikologi) | TASK-030 | Sebagian: Healing119.id (119 ext 8) terisi dari sumber resmi; **telepon sendiri untuk memastikan nomor aktif sebelum go-live**; kontak Laboratorium Terapan Psikologi hanya setelah OQ-2 |
| OQ-5 | Kebijakan data Groq, UU PDP, dan pelatihan model | TASK-030 | Terbuka |
| OQ-6 | Pemicu upgrade ke plan berbayar | Setelah ada pengguna | Ditunda |
| OQ-11 | Teks bebas pengguna (pesan chat, jawaban PFA) bisa memuat email atau nomor telepon yang diketik sendiri; ekspor hanya mengganti kontak bantuan resmi. Perlu pemindaian email dan telepon (atau tinjauan manual wajib) sebelum data dipakai? | Sebelum data ekspor dipakai melatih (RULE-073), TASK-030 | Terbuka |
| OQ-12 | Ilustrasi dan maskot dibuat dengan alat AI (ChatGPT, Gemini). Periksa ketentuan pemakaian komersial dan kepemilikan sebelum launch; simpan berkas sumber dan prompt | TASK-030 | Terbuka |
| OQ-A1 | Versi database di hosting | TASK-031 | Terbuka |
| OQ-13 | Daftar kategori awal artikel (stres, tidur, kecemasan, burnout) adalah keputusan konten founder; ganti di enum `ArticleCategory` bila perlu (artikel yang sudah memakai kategori lama harus diubah datanya dulu). Pertanyaan "Admin atau seeder" ditutup: dipilih halaman Admin (TASK-034) | Sebelum artikel pertama terbit | Sebagian |
| OQ-14 | Target sentuh 40px di halaman tamu (Masuk, Daftar, dsb.) diterima, atau kembali ke 44px sesuai [Design System](../03-design/01-design-system.md)? Bila 44px: ganti `min-h-10` jadi `min-h-11` di `lib/authStyles.ts` dan `h-10` jadi `h-11` di `AuthSubmitButton` | Sebelum launch | Terbuka |

| OQ-15 | Mood Tracker menyederhanakan tampilan ke grafik 7/30 hari dan menghapus rincian semua entri satu hari; putuskan apakah FR-012 harus diubah atau fitur harian dipulihkan | Sebelum menandai dokumen konsisten | Terbuka (RULE-006); TASK-039 hanya mengubah tampilan grafik, tidak memulihkan rincian entri per jam |
| OQ-16 | Jendela waktu pengingat/notifikasi | TASK-044 | Ditutup: jendela 7 hari. |
| OQ-17 | Dokumen belum mencatat beberapa hal yang ada di kode (hasil pembacaan repo 2026-10-28): (a) route `POST /admin/pengguna/admin` (`storeAdmin`, `CreateAdminDialog`) tidak ada di [Routes & API Reference](../02-engineering/02-api-reference.md) dan bertentangan dengan asumsi "admin tunggal" di PRD dan [Backlog](03-backlog.md); (b) route `PATCH /app/akun/profil`, `PUT /app/akun/sandi`, dan `GET/POST/DELETE /app/akun/foto` tidak ada di tabel route; (c) komentar route pengumuman merujuk FR-038 yang tidak ada di PRD; (d) `Components/shared/DisclaimerNote.tsx` masih ada padahal dokumen menyebutnya sudah digantikan `InlineNote` (kode mati, RULE-027); (e) header Schema masih menyebut "Depends on: PRD v1.5, Architecture v1.44". Putuskan: dokumen yang menyesuaikan kode, atau kode yang menyesuaikan dokumen (RULE-006); jangan ditebak | Sebelum menandai dokumen konsisten | Terbuka |
| OQ-18 | Tabel token [Design System](../03-design/01-design-system.md) masih menulis `--primary` `#192338`, `--border` `#D9D5CB`, dan `--text-secondary` `#4D4F4C`, sedangkan `resources/css/app.css` memakai `--primary` `#0A2244`, `--border` `#D5DCE8`, dan `--text-secondary` `#42506A` (hasil TASK-028BE). Kontras di tabel belum dihitung ulang. `theme-color` dan `theme_color` manifest (TASK-049) mengikuti `app.css`. Putuskan: tabel Design menyesuaikan kode (dan hitung ulang kontras), atau sebaliknya (RULE-006); jangan ditebak | Sebelum menandai dokumen konsisten | Terbuka |
| OQ-19 | [Architecture Overview](../02-engineering/01-architecture.md) dan ADR-013 menulis Sanctum tidak dipasang, padahal kode memakainya (`laravel/sanctum` v4.3.3, API mobile `/api/v1`). Dokumen di repo ini tampak tertinggal dari dokumen sumber di luar repo (RULE-014); samakan saat Doc Sync berikutnya | Doc Sync berikutnya | **Ditutup 2026-12-12 (TASK-P015):** Architecture 13 dan ADR-013 menyebut Sanctum terpasang (`laravel/sanctum` ^4, token per aplikasi ADR-P02) |

**Ditutup:** OQ-4, OQ-7, OQ-8, OQ-9, OQ-10 (risiko rotasi key diterima, ADR-009).

## Keputusan Kunci (ringkas)

- Batas percobaan di halaman tamu dikembalikan sebagai galat form (bukan 429); `Registered` tidak dipakai.
- Segmen mahasiswa saja; Google login, artikel, dan mobile ditunda.
- Alur kerja: `main` saja, tanpa PR, CI, test; commit bahasa Inggris.
- Skema: 4 tabel Asesmen (multi-subskala, pengali, PFA), `conversations` UUID dan `messages` (`turn_number`), `mood_entries` banyak entri per hari dengan tenaga, `users` ramping (jurusan dikirim ke AI, kampus tidak), `ai_usage_daily` per fitur, `admin_access_logs`.
- Intent adalah enum PHP; saran tindakan dihitung dari intent.
- Rotasi banyak akun Groq milik founder diterima sebagai risiko (R-9).
- Admin: satu orang; boleh meninjau isi tanpa identitas, hanya baca, tercatat.
- Ekspor data AI: kerangka umum lewat Artisan; persetujuan pelatihan terpisah, dua tombol wajib pilih, percakapan krisis ikut diekspor.
- Isi sensitif tetap terenkripsi; ekspor mendekripsi lewat aplikasi.
- Satu prompt per fitur AI; isi prompt milik founder (kode hanya memuatnya); jawaban PFA diperiksa krisis sebelum ke AI.
- Langkah PFA (TASK-010): opsional dan hanya sekali simpan (tidak bisa ditimpa). "Lewati" menyimpan `[]`; `null` berarti belum memutuskan. Batas 1000 karakter per jawaban (`limits.pfa_answer_max_chars`, angka asumsi). Riwayat 15 per halaman (`limits.history_per_page`).
