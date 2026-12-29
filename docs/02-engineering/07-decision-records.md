# Architecture Decision Records

> Keputusan teknis penting dan alasannya.

[← Indeks dokumentasi](../README.md)

## Architecture Decision Records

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
| ADR-009 | **Merevisi ADR lama.** Rotasi banyak API key dari beberapa akun Groq milik founder diperbolehkan, dengan aturan: pool per fitur, cooldown per model, tidak memaksa key saat semua terbatas, 401/403 menonaktifkan key, model cadangan lalu respons statis, tidak ada key di log | Keputusan founder 2026-10-04. Limit Groq berlaku per organisasi sehingga rotasi hanya berguna lintas akun; kebijakan Groq (ringkasan pihak ketiga) melarang menghindari batas lewat banyak akun  | **Risiko diterima:** akun bisa diblokir. Mitigasi: aplikasi tetap hidup tanpa AI, galat 401/403 jadi tanda dini, jalan keluar sah adalah upgrade berbayar (OQ-6) |
| ADR-010 | Session driver `database`, cache `database` | Tanpa Redis di shared hosting | Sedikit lebih lambat, cukup untuk skala ini |
| ADR-011 | **Mengganti ADR lama.** Tanpa CI, PR, dan test otomatis; kerja langsung di `main`, commit lalu push | Keputusan founder 2026-10-04: sederhana, fungsi dulu | Kesalahan terdeteksi manual; disiplin lewat Rules, preflight, dan pemeriksaan manual (kasus krisis, isolasi data) |
| ADR-012 | Email lewat SMTP mail hosting, dikirim sinkron | Keputusan founder; tanpa worker | Batas kirim hosting = batas pendaftaran |
| ADR-013 | **Mengganti ADR lama.** Sanctum tidak dipasang | Mobile ditunda; dipasang saat fase mobile | Menambahnya nanti satu paket dan satu migration. **Diperbarui (TASK-P015, 2026-12-12):** `laravel/sanctum` ^4 sudah dipasang sejak API mobile (token pribadi `personal_access_tokens`, kemampuan `relaxmate` dan `relaxplan`, ADR-P02); baris ini bersejarah |
| ADR-014 | `ziggy-js` lewat npm; `@routes` di `app.blade.php` dengan nonce CSP | `route()` di React memakai nama route Laravel sebagai satu sumber | Satu paket npm kecil. **Dibatalkan (TASK-029, 2026-10-14):** `@routes` tidak pernah dipasang dan semua tautan memakai path tertulis, jadi `tightenco/ziggy` dan `ziggy-js` dicabut (RULE-060). Bila kelak butuh `route()` di React, pasang ulang dengan ADR baru |
| ADR-015 | Monitoring admin tanpa identitas, hanya baca, tercatat di `admin_access_logs` | Keputusan founder: kualitas dan keselamatan perlu ditinjau; identitas tidak perlu | Mengubah aturan lama "admin tanpa akses isi"; teks consent dan Privasi harus menyebutnya |
| ADR-016 | Ekspor data AI sebagai kerangka umum lewat perintah Artisan, hanya pengguna dengan persetujuan pelatihan | Pelatihan model dimungkinkan di masa depan tanpa mengubah skema; persetujuan tidak bisa dikumpulkan belakangan | Data yang sudah diekspor tidak bisa ditarik; ahli hukum perlu menelaah (OQ-5) |
| ADR-017 | Intent sebagai enum PHP, saran tindakan dihitung dari intent | 17 intent hampir statis; logika ada di kode | Mengubah daftar intent butuh deploy |
| ADR-018 | Chat tanpa mood, judul, ringkasan, dan data riset; mood hanya di Mood Tracker | Keputusan founder; mengurangi data sensitif dan panggilan AI | Deteksi anomali intent-mood ditunda ([Backlog](../01-product/03-backlog.md)) |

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
