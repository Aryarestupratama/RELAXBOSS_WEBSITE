# Dokumentasi RelaxBoss

Pusat dokumentasi teknis dan produk. Baru bergabung? Baca [Product Requirements](01-product/01-product-requirements.md), lalu [Architecture Overview](02-engineering/01-architecture.md) dan [Engineering Guidelines](04-process/01-engineering-guidelines.md).

## Produk

| Dokumen | Isi |
|---|---|
| [Product Requirements](01-product/01-product-requirements.md) | Masalah yang diselesaikan, pengguna, ruang lingkup, kebutuhan fungsional dan non-fungsional, serta risiko produk. |
| [Status & Roadmap](01-product/02-roadmap.md) | Kondisi proyek saat ini, milestone, dan keputusan yang masih terbuka. |
| [Backlog](01-product/03-backlog.md) | Ide yang sengaja ditunda sampai masuk PRD dan Task Board. |

## Engineering

| Dokumen | Isi |
|---|---|
| [Architecture Overview](02-engineering/01-architecture.md) | Prinsip, stack, container, struktur folder, performa, dan anggaran dependency. |
| [Routes & API Reference](02-engineering/02-api-reference.md) | Daftar halaman web, aksi, dan endpoint API beserta hak akses dan kegagalan utamanya. |
| [AI Subsystem](02-engineering/03-ai-subsystem.md) | Integrasi Groq, rotasi API key, pipeline percakapan, prompt, dan kuota. |
| [Database Schema](02-engineering/04-database-schema.md) | Konvensi, relasi, entitas, akses data, retensi, dan seed. |
| [Security & Privacy](02-engineering/05-security-and-privacy.md) | Autentikasi, otorisasi, perlindungan data, dan ekspor data AI. |
| [Operations](02-engineering/06-operations.md) | Konfigurasi, penanganan error, logging, deployment, dan operasional. |
| [Architecture Decision Records](02-engineering/07-decision-records.md) | Keputusan teknis penting dan alasannya. |

## Desain

| Dokumen | Isi |
|---|---|
| [Design System](03-design/01-design-system.md) | Prinsip desain, token, komponen, status standar, dan aksesibilitas. |
| [Screen Specifications](03-design/02-screen-specifications.md) | Inventaris layar dan spesifikasi tiap halaman. |
| [UX Writing](03-design/03-ux-writing.md) | Bank teks antarmuka. |

## Proses

| Dokumen | Isi |
|---|---|
| [Engineering Guidelines](04-process/01-engineering-guidelines.md) | Aturan kerja, Git, kode, keamanan, UI, dan Definition of Done. |

## Arsip

| Dokumen | Isi |
|---|---|
| [Arsip: Task Board](archive/01-task-board.md) | Riwayat seluruh task dan statusnya. |
| [Arsip: Log Sesi](archive/02-session-log.md) | Catatan pengerjaan per tanggal. |
| [Arsip: Catatan Serah Terima](archive/03-handover-notes.md) | Catatan teknis antar sesi pengerjaan. Sebagian mungkin sudah usang. |
| [Arsip: Riwayat Perubahan Dokumen](archive/04-changelog.md) | Change log lama dari setiap dokumen. |

## Pengujian API

Koleksi Postman dan skrip uji ada di [postman/](postman/README.md).

## Konvensi

- Nama folder dan berkas: `NN-nama-berkas.md` (huruf kecil, dipisah tanda hubung, dua digit untuk urutan).
- ID rujukan: `FR-` kebutuhan, `TASK-` pekerjaan, `RULE-` aturan, `ADR-` keputusan, `SCR-` layar, `API-` endpoint, `OQ-` pertanyaan terbuka.
- Perubahan perilaku, route, atau skema memperbarui dokumen terkait pada commit yang sama.
- Dokumen di `archive/` adalah catatan historis, bukan acuan terbaru.
- Repo ini dapat diakses publik: jangan menulis rahasia atau detail server.
