# Design System

> Prinsip desain, token, komponen, status standar, dan aksesibilitas.

[← Indeks dokumentasi](../README.md)

## Daftar Isi

- [Prinsip Desain](#prinsip-desain)
- [Token](#token)
- [Penerapan shadcn](#penerapan-shadcn)
- [Komponen](#komponen)
- [Status Standar (berlaku untuk semua layar)](#status-standar-berlaku-untuk-semua-layar)
- [Aksesibilitas (WCAG 2.2 AA)](#aksesibilitas-wcag-22-aa)
- [Asumsi](#asumsi)
- [Pertanyaan Terbuka](#pertanyaan-terbuka)

## Prinsip Desain

1. **Tenang dan jelas.** Banyak ruang kosong, satu aksi utama per layar, tanpa animasi yang mengganggu (gerak halaman Publik: bagian 2, "Gerak").
2. **Aman secara emosional.** Bahasa hangat dan tidak menghakimi; hasil Asesmen tidak pernah menakut-nakuti.
3. **Bantuan selalu terlihat.** Tautan bantuan dan Konsultasi Profesional dapat dicapai dari area aplikasi mana pun.
4. **Mobile dulu.** Dirancang mulai 360 px, lalu diperluas.
5. **Satu sumber token.** Warna dan ukuran hanya dari token di `resources/css/app.css`; komponen tidak memakai nilai heksadesimal langsung.
6. **Fungsi dulu, rapi seperlunya.** Versi sederhana yang konsisten lebih baik daripada desain rumit yang belum final.

## Token

### Warna (mode terang saja untuk rilis pertama)

Palet final: navy sebagai warna utama tombol, tautan, dan fokus; permukaan putih/mist; pastel untuk kartu; serta warna mood yang hanya dipakai untuk representasi mood.

| Token | Nilai | Pemakaian | Kontras (WCAG) |
|---|---|---|---|
| `--primary` | `#192338` | **Semua tombol**: utama (solid, teks putih), sekunder (garis tepi dan teks navy), dan variabel `--primary` shadcn | Teks putih di atasnya 15,69:1 |
| `--brand-soft` | `#C3B1FF` | **Baru (v1.33).** Sejak v1.51 hanya untuk lencana di atas permukaan gelap ("Admin" di rail navy) dan tint transparan penanda aktif navigasi (`bg-brand-soft/30`, teks `--primary` 5,15:1 di atasnya). Kartu, lingkaran hias, dan penanda terpilih memakai `--soft-lavender`. Teks di atasnya `--text`, **bukan putih** | Teks `--text` di atasnya 8,12:1 |
| `--page-bg` | `#FFFFFF` | Latar halaman | n/a |
| `--card` | `#FFFFFF` | Kartu, panel (dipisahkan dari latar oleh `--border`) | n/a |
| `--text` | `#232524` | Teks utama, judul, teks di atas warna mood | 15,42:1 dengan putih |
| `--text-secondary` | `#4D4F4C` | Teks pendukung (hanya di atas putih) | 8,27:1 dengan putih |
| `--text-muted` | `#63655F` | Keterangan, placeholder (hanya di atas putih) | 5,90:1 dengan putih |
| `--border` | `#D9D5CB` | Garis dekoratif kartu | Dekoratif, bukan batas komponen |
| `--input-border` | `#797B75` | Batas input, checkbox, radio | 4,28:1 dengan putih (komponen UI ≥ 3:1) |
| `--mood-blue` | `#9CCBF2` | Hiasan, skala mood tingkat 2 ("Sedih"). Diubah dari `#A2B1EA` (v1.33) agar tidak mirip ungu | Teks `--text` di atasnya 8,99:1 |
| `--mood-green` | `#ABEAA2` | Hiasan, gelembung "Lega", titik emosi, skala mood tingkat 4. Bukan latar kartu (pakai `--soft-mint`) | Teks `--text` di atasnya 11,03:1 |
| `--mood-red` | `#FC6663` | Hiasan, gelembung "Stres" | Teks `--text` di atasnya 5,30:1 |
| `--mood-yellow` | `#FCE46F` | Hiasan, gelembung "Cemas", titik emosi, skala mood tingkat 5. Bukan latar kartu | Teks `--text` di atasnya 12,09:1 |
| `--mood-purple` | `#A98BFF` | **Baru (v1.33).** Skala mood tingkat 1 ("Sangat sedih") | Teks `--text` di atasnya 5,75:1 |
| `--mood-peach` | `#FFB997` | **Baru (v1.33).** Skala mood tingkat 3 ("Biasa") | Teks `--text` di atasnya 9,28:1 |
| `--mood-1` sampai `--mood-5` | `var(--mood-purple)`, `--mood-blue`, `--mood-peach`, `--mood-green`, `--mood-yellow` | **Baru (v1.33).** Skala mood lima tingkat (Sangat sedih sampai Luar biasa); satu-satunya tempat memetakan warna skala, dipakai titik grafik (`fill-mood-N`) | Mengikuti warna yang dirujuk |
| `--success` | `#047857` | Teks dan ikon sukses | 5,48:1 dengan putih |
| `--warning` | `#B45309` | Teks dan ikon peringatan | 5,02:1 dengan putih |
| `--danger` | `#DC2626` | Teks galat, aksi merusak | 4,83:1 dengan putih |
| `--crisis-bg` / `--crisis-text` | `#FEF2F2` / `#991B1B` | Banner Crisis Response; latar hover tombol destruktif | 7,60:1 |
| `--surface-alt` | `#EEF2F8` | Permukaan alternatif “mist” untuk panel sekunder, hover netral, dan badge bawaan berbingkai | Teks `--text` navy di atasnya |
| `--soft-lavender` / `--soft-sky` / `--soft-mint` / `--soft-peach` | `#DED4FF` / `#C9E2F8` / `#CDEEDD` / `#FBDCCD` | **Baru (v1.41, tercatat dari TASK-028Q).** Pastel lebih terang untuk **semua** kartu, kotak ikon, dan hiasan (publik, tamu, aplikasi, admin); `--soft-lavender` juga penanda terpilih/aktif (sejak v1.51). Teks di atasnya `--text` (`--text-secondary` boleh, 5,90 sampai 6,65:1; `--text-muted` dan `--primary` dilarang di atas `--soft-lavender`, lihat "Peran warna") | Teks `--text` jauh di atas 4,5:1 |
| `--shadow-card` / `--shadow-popover` / `--shadow-lift` / `--shadow-lift-hover` | Diturunkan dari `--primary` lewat `color-mix` (6%/12%; 6%+8%; 8%+16%) di `app.css` | Sejak v1.51 bayangan tidak lagi memakai angka rgba terpisah (sebelumnya `rgba(31,29,46)` untuk kartu dan popover, `rgba(25,35,56)` untuk lift); semuanya ikut `--primary`. Kartu: `--shadow-lift` (hover `--shadow-lift-hover`); `--shadow-card` untuk elemen kecil di atas kartu; `--shadow-popover` untuk dialog | Dekoratif |
| `--nav-hover` | `#0A2244` | Warna hover **semua** tombol dan tautan bernavy, publik dan aplikasi (sejak v1.51; sebelumnya hanya navbar): tombol solid, tombol garis yang terisi saat hover, tab panah kartu. `--primary` tetap untuk keadaan diam dan terpilih | Teks putih di atasnya 16,6:1 |
| `--on-primary` | `#FFFFFF` | Teks di atas `--primary` (`--primary-foreground` shadcn) | 15,69:1 dengan `--primary` |

**Aturan warna mood**
- Warna pastel jenuh (`--mood-*`, `--brand-soft`) hanya untuk skala mood, titik emosi, grafik, dan lencana di permukaan gelap; kartu memakai `--soft-*`. Teks di atasnya selalu `--text`; **teks putih dilarang** (kontras 1,28:1 sampai 2,91:1) dan `--text-secondary` juga dilarang (di atas `--mood-blue` 3,94:1, di atas `--mood-red` 2,84:1).
- Warna mood bukan penanda status. Galat dan krisis memakai `--danger` dan `--crisis-*`.
- Warna tidak pernah menjadi satu-satunya pembawa makna (bagian 9).
- **Revisi v1.33 (permintaan founder):** skala mood lima tingkat kini punya warna sendiri lewat `--mood-1` sampai `--mood-5` (ungu, biru, persik, hijau, kuning). Warna tetap bukan satu-satunya pembawa makna: tiap pilihan punya label teks dan wajah berbeda, dan titik grafik diberi garis tepi `--primary` (pastel di atas putih hanya 1,3 sampai 2,7:1, di bawah batas 3:1 untuk elemen grafik). Gambar blob `public/images/mood/mood-{1..5}.webp` dan `mood-row.webp` diwarnai ulang agar sesuai; **gambar tidak ikut berubah bila token diubah**, jadi mengganti warna skala berarti mewarnai ulang gambar juga.
- **Kartu ungu muda (v1.33):** kartu dan lingkaran hias ungu memakai `--brand-soft` dengan teks `--text`, sama seperti kartu kuning dan hijau; kartu Riwayat di Dashboard memakai `--mood-peach` (sebelumnya `--mood-blue` yang mirip ungu).

**Catatan (TASK-049, OQ-18):** `theme-color` di `layouts/partials/head-icons.blade.php` dan `theme_color` di `public/manifest.webmanifest` adalah salinan `--primary` di `app.css` (`#0A2244`, tidak bisa memakai `var()`); ubah di tiga tempat bila token berubah. Nilai heksadesimal di tabel di atas untuk `--primary`, `--border`, dan `--text-secondary` belum disamakan dengan `app.css` (lihat OQ-18 di [Status & Roadmap](../01-product/02-roadmap.md)); kode yang berlaku sampai OQ-18 diputuskan.

**Token yang tidak dibawa:** `--rb-*` segmentasi produk, varian overlay putih, `--accent` teal, `.rb-*`.

### Peran warna dan keselarasan
Audit seluruh `resources/` (React, Blade, CSS): **tidak ada** heksadesimal, `rgb()/hsl()`, palet bawaan Tailwind (`red-500` dan sejenisnya), `bg-white/black`, atau `.rb-*` di luar `app.css`; satu-satunya pengecualian adalah `#fff` pada mask SVG `mood-ribbons` (bukan warna tampil). Sisanya diselaraskan ke peran berikut.

| Peran | Token | Aturan |
|---|---|---|
| Latar halaman publik | `--background`; bagian selang-seling, latar halaman tamu, dan Footer `--surface-alt` | Teks `--text` |
| Kanvas area aplikasi dan admin | `--background` (putih, `--page-bg` `#FFFFFF`) | Kartu `--card` di atasnya. Sejak v1.67 (TASK-028AT) bukan lagi `--surface-alt` (mist); blok di dalam kartu putih berbingkai `--border` 60%, bukan krem |
| Kartu dan panel | `--card` + `--shadow-lift` (hover `--shadow-lift-hover`) | `--border` hanya bila tanpa bayangan |
| Kartu berwarna, kotak ikon, hiasan | `--soft-lavender`, `--soft-sky`, `--soft-mint`, `--soft-peach` | Teks `--text` atau `--text-secondary`; kotak ikon `bg-card/60` di atasnya |
| Penanda terpilih atau aktif (pilihan jawaban, mood, tenaga, persetujuan, baris daftar aktif, gelembung pengguna) | garis `--primary` bila berbingkai + latar `--soft-lavender` | Selalu disertai teks tebal atau ikon centang, bukan warna saja |
| Tombol dan CTA | Diam `--primary`; hover `--nav-hover`; teks `--on-primary` | Berlaku untuk `Button`, `button-link`, tab panah kartu, tombol pil |
| Tautan teks | `--primary` bergaris bawah; hover `--nav-hover` | Garis bawah tetap terlihat tanpa mengandalkan warna; cincin fokus navy. |
| Bantuan dan krisis | `--crisis-bg` + `--crisis-text` | Dashboard, `CMP-008`, `CMP-019` krisis, kartu hapus akun |
| Status | `--success`, `--warning`, `--danger` | Teks hanya di atas `--card`/`--background` (`--danger` di atas `--surface-alt` 4,36:1 dan `--crisis-bg` 4,41:1 tidak lolos) |
| Skala dan titik mood | `--mood-1` sampai `--mood-5`, titik emosi `--mood-*` | Bukan latar kartu |
| Lencana di permukaan gelap, tint transparan navigasi aktif | `--brand-soft` | Teks `--text` (lencana) atau `--primary` di atas tint 30% |

Kontras yang dihitung (WCAG 2.x): `--text` di atas `--soft-*` 10,99 sampai 12,39:1; `--text-secondary` di atas `--soft-*` 5,90 sampai 6,65:1; `--text-muted` di atas `--soft-lavender` 4,21:1 dan `--soft-sky` 4,42:1 (**dilarang**, hanya di atas putih, `--surface-alt`); `--primary` di atas `--soft-lavender` 4,39:1 (dilarang untuk teks; ikon boleh, minimal 3:1).

Perubahan penyelarasan: selected-state `LikertScale` dari `--mood-yellow` ke `--soft-lavender`; `help-box` dari `--mood-red/25` ke `--crisis-bg`/`--crisis-text`; lingkaran `legal-section` dari `--mood-green`/`--brand-soft`/`--mood-yellow` ke `--soft-mint`/`--soft-lavender`/`--soft-peach` (prop `tone`: `peach`, `mint`, `lavender`); blob `GuestLayout` dan `x-inline-note` dari `--brand-soft` transparan ke `--soft-lavender`; lencana status di halaman Admin memakai `--surface-alt` (alias `bg-muted` dihapus); hover tombol dari `brightness-130` dan `--primary` ke `--nav-hover`; bayangan dari angka rgba ke `color-mix` atas `--primary`. Tidak diubah (disengaja): tint `--brand-soft` transparan pada penanda aktif navigasi (kontras `--primary` 5,15:1; `--soft-lavender` akan 4,39:1), badge "Admin" `--brand-soft` di rail navy, titik emosi dan skala mood `--mood-*`.

### Tipografi
Font **Plus Jakarta Sans** (400 sampai 800) lokal lewat `@fontsource/plus-jakarta-sans` sejak TASK-028Q (v1.41); Poppins tetap terpasang sebagai cadangan, lalu `system-ui, sans-serif`. Produksi tidak memakai CDN font.

| Peran | Ukuran | Berat | Tinggi baris |
|---|---|---|---|
| Teks isi | 1rem (16px) | 400 | 1,6 |
| Teks kecil | 0,875rem | 400 | 1,5 |
| Keterangan | 0,75rem | 400 | 1,4 |
| H3 | 1,125rem | 500 | 1,4 |
| H2 | 1,375rem | 600 | 1,3 |
| H1 | 1,75rem (mobile), 2,25rem (≥ 768px) | 600 | 1,2 |

### Jarak, bentuk, bayangan, gerak
- Jarak (basis 4px): 4, 8, 12, 16, 24, 32, 48, 64.
- Radius: 8px (input, tombol), 12px (kartu), 9999px (pil). Implementasi: `--radius: 0.5rem` (`rounded-lg` = 8px) dan `--radius-xl: 0.75rem` (`rounded-xl` = 12px).
- Bayangan: token `--shadow-card`, `--shadow-popover`, `--shadow-lift`, `--shadow-lift-hover` diturunkan dari `--primary` (lihat tabel Warna).
- Gerak: 150 ms ease-out untuk hover dan fokus; `prefers-reduced-motion` mematikan transisi non-esensial.
- **Gerak halaman Publik (v1.22, TASK-028B).** Hanya di halaman Publik Blade, memakai paket `motion` lewat satu entri `resources/js/public.ts` (tanpa React). Penanda di HTML: `data-load` (hero muncul saat dibuka, bergantian; nilai `pop` untuk membesar halus), `data-reveal` (muncul saat digulir; nilai `left`, `right`, `pop`), `data-stagger` pada induk dengan `data-item` pada anak (kartu atau langkah muncul bergantian, jeda 0,12 dtk), `data-float` (label emosi hero melayang pelan), `data-lift` (kartu naik 6px saat hover; gambar bertanda `data-tilt="sudut"` di dalamnya membesar dan miring), `data-press` (tombol mengecil sedikit saat ditekan). Durasi 0,25 sampai 0,8 dtk dengan kurva `[0.2, 0.7, 0.2, 1]`; tidak ada gerak berulang selain label hero. Elemen yang sudah terlihat saat halaman dibuka tidak disembunyikan lagi (tanpa kedipan). Bila `prefers-reduced-motion: reduce`, `public.ts` tidak menjalankan apa pun. Tanpa JS, semua elemen tampil normal; `motion.css` hanya menyembunyikan elemen `data-load` sampai JS berjalan, dengan jaring pengaman 3 detik. Efek warna dan bayangan saat hover tetap CSS (`transition-shadow`).
- Target sentuh minimal 44 x 44 px.
- Titik henti responsif: `360` (dasar), `640`, `768`, `1024`, `1280`. Teks dibatasi lebar 72 karakter.

### Pola visual dan interaksi

| Elemen | Spesifikasi |
|---|---|
| Tombol utama | Latar `--primary`, teks putih; hover `filter: brightness(1.3)` |
| Tombol sekunder | Transparan, garis tepi 1,5px dan teks `--primary`; hover latar `--primary`, teks putih |
| Ukuran tombol | Tinggi min. 44px, padding 10px 24px, radius 8px, teks 1rem/500, garis tepi 1,5px. Dua ukuran: `default` dan `icon` (44 x 44) |
| Tombol destruktif | (asumsi) Transparan, garis tepi dan teks `--danger`; hover latar `--crisis-bg`, teks `--crisis-text`. Tanpa teks putih di atas merah |
| Varian `Button` | `default`, `outline`, `ghost`, `destructive`. Varian `secondary` dan `link` tidak dibawa |
| Tautan | `--primary`; navigasi `--text-secondary`, hover `--primary` |
| Cincin fokus | Outline 2px `--primary`, offset 3px, radius 4px (hanya `:focus-visible`) |
| Kartu fitur | Tanpa garis tepi, bayangan kartu, radius 12px, padding 20px (24px mulai 1024px); ikon dalam lingkaran putih 56px berwarna `--primary`; judul 1,125rem/500; mulai 1024px tiga kolom |
| Beranda, bagian bawah (v1.20, TASK-028A; dibaca ulang founder sebelum launch) | "Tiga cara merawat dirimu". Pita: "Pelan-pelan juga tidak apa-apa." dengan langkah "Daftar gratis: Buat akun, lalu verifikasi emailmu.", "Kenali kondisimu: Kerjakan asesmen dan catat mood harianmu.", "Bercerita kapan saja: RelaxMate siap mendengarkan, kapan pun kamu butuh." RelaxMate: judul "Ada yang mendengarkan, kapan saja", isi "Ceritakan perasaanmu setelah kuliah, saat tugas menumpuk, atau kapan pun kamu butuh teman bicara. RelaxMate adalah AI, bukan psikolog atau layanan medis, dan akan mengarahkanmu ke bantuan nyata bila diperlukan.", tombol "Coba sapa RelaxMate". Ruang aman: judul "Ruang aman untuk mahasiswa"; "Bukan diagnosis: Hasil asesmen adalah gambaran awal untuk membantumu mengenali kondisi, bukan penilaian medis."; "Privasi dijaga: Isi catatan dan percakapanmu dienkripsi, dan tinjauan kualitas dilakukan tanpa identitasmu."; "Jalur ke profesional: Selalu ada arahan dan kontak bantuan bila kamu butuh pendampingan lebih lanjut." Bantuan: "Butuh bantuan sekarang?" / "Kamu tidak harus menghadapi ini sendirian." / "Lihat halaman Konsultasi Profesional". Penutup: "Mulai dari satu langkah kecil." / "Mulai dari asesmen atau catat mood pertamamu hari ini." **Revisi v1.67 (TASK-028AT):** hero "Catat suasana hati, bercerita pada RelaxMate, dan kenali dirimu lewat asesmen, mulai dari satu langkah kecil hari ini."; tombol "Mulai Tenang", "Kenali Kami", "Langkah Pertama"; tentang "RelaxBoss adalah ruang aman bagi mahasiswa dan pekerja untuk mengelola stres sehari-hari." dan "Bukan layanan darurat dan bukan pengganti tenaga profesional."; teks "Butuh bantuan sekarang?" / "Kamu tidak harus menghadapi ini sendirian." / "Lihat halaman Konsultasi Profesional" tidak lagi tampil di Beranda (komponen dihapus; "Butuh bantuan sekarang?" tetap dipakai `CMP-008` dan footer Area Aplikasi). |
| Gelembung hero | Lingkaran CSS, teks 0,75–0,9375rem/500 `--text`; "Tenang" di tengah `--primary`, teks putih 600; cincin titik dekoratif `--primary` opasitas 0,45 |
| Catatan disclaimer | Latar `--card`, garis tepi 1px `--border`, garis kiri 4px `--primary`, radius 8px, teks 0,875rem `--text` |
| Navbar | Logo gambar `images/logo-relaxboss.png` (32 px, radius 8px, `alt` kosong karena nama ada di sebelahnya) dan nama 1,25rem/600; tautan tengah mulai 768px dengan garis bawah `--primary` pada halaman aktif dan saat hover; tombol sekunder "Masuk" dan tombol utama "Daftar gratis" (mulai 640px) di kanan (menjadi "Dashboard" bila sudah login); menempel di atas mulai 768px dengan latar `--card` 90% dan blur; lebar kontainer sama dengan Footer (`max-w-6xl`) |
| Footer | Latar `--primary`, teks `--on-primary` (redaman 75 sampai 85%), kontainer `max-w-6xl` sama dengan Navbar. Tiga kolom: logo, "Gratis untuk mahasiswa." dan catatan bukan layanan medis; "Jelajahi" (Asesmen, Tentang, Konsultasi); "Bantuan" (tombol "Butuh bantuan sekarang?" berlatar `--mood-yellow` dan teks `--text`, Privasi, Ketentuan). Baris bawah: hak cipta. Selalu memuat "Butuh bantuan sekarang?", Privasi, Ketentuan |
| Ikon fitur | Lucide: `clipboard-check` (Asesmen), `smile` (Mood Tracker), `message-circle` (RelaxMate) |

## Penerapan shadcn

1. Jalankan `npx shadcn@latest init`; biarkan menghasilkan struktur CSS Tailwind 4 (`@theme inline`).
2. Timpa **nilai** variabel shadcn (`--primary`, `--background`, `--ring`, `--destructive`, dst.) dengan token di atas.
3. `--ring` = `--primary`. `--input` = `--input-border`. `--primary` tidak dipetakan ke variabel shadcn; `--accent` dibiarkan netral.
4. Tambahkan komponen sesuai kebutuhan layar: `button`, `input`, `label`, `select`, `radio-group`, `checkbox`, `textarea`, `card`, `dialog`, `alert`, `skeleton`, `table`, `tabs`, `badge`, dan Radix Toast.
5. Kelas custom `.rb-*` tidak dibawa.
6. Font bawaan `shadcn init` (Geist) dibuang; `--font-sans` memakai Poppins. Varian `dark` tetap terdefinisi (`@custom-variant dark`) agar kelas `dark:` komponen tidak mengikuti mode gelap OS, tetapi blok `.dark`, variabel `sidebar-*`, dan `chart-*` tidak dibawa.
7. Token memakai nama utilitas Tailwind: `text-text`, `text-text-secondary`, `text-text-muted`, `bg-brand`, `text-brand-strong`, `bg-mood-*`, `text-success`, `text-warning`, `text-danger`, `bg-crisis-bg`, `text-crisis-text`, `bg-neutral-soft`, `text-on-primary`, `shadow-card`, `shadow-popover`.
8. `Button` (CMP-001) disesuaikan: varian `default`, `outline`, `ghost`, `destructive`; ukuran `default` dan `icon`; tinggi min. 44px. Komponen shadcn yang memakai varian atau ukuran lain (`secondary`, `link`, `icon-sm`) disesuaikan saat ditambahkan.
9. `input` dan `label` ditulis manual (satu varian, tinggi min. 44px, tanpa helper `cn`), bukan lewat `shadcn add`. `FormField` (CMP-002) dan `PasswordInput` (CMP-017) sudah diimplementasikan di `Components/shared`. Galat sistem form (batas percobaan, tautan tidak valid) tampil sebagai `Alert` destruktif di atas form; galat per kolom tampil di bawah kolom dan fokus pindah ke kolom pertama yang salah.

## Komponen

| ID | Komponen | Dasar | Catatan |
|---|---|---|---|
| CMP-001 | Button | shadcn `button` | Satu tombol utama per layar. Sejak v1.51: hover `default` dan `outline` memakai `--nav-hover` (bukan `brightness-130` atau `--primary`), bayangan hover lewat token |
| CMP-002 | FormField | shadcn `label`, `input` | Render-prop di `Components/shared/FormField.tsx` yang menyuntikkan `id`, `aria-invalid`, `aria-describedby`; galat dalam teks Sejak v1.53 dibangun di atas `Field`, `FieldLabel`, `FieldDescription`, `FieldError` (CMP-024); pengait ARIA tetap di `FormField`. |
| CMP-003 | LikertScale | shadcn `radio-group` | Satu butir per kartu, keyboard; pilihan dari `assessments.options`. Sejak v1.45: tinggi min. 48px, radius 12px, teks 0,875rem, jarak 8px, geser 2px saat hover; terpilih garis `--primary` dan latar `--mood-yellow`. **Sejak v1.51/v1.56:** terpilih garis `--primary`, latar `--soft-lavender`, teks tebal, dan ikon centang di kanan (bukan hanya warna; diganti di v1.61, lihat di bawah); radius `rounded-2xl`; cincin fokus pada label lewat `has-focus-visible`. **Sejak v1.61 (TASK-028AK):** radio disembunyikan secara visual (tetap radio group, keyboard tidak berubah), ada penanda bundar di kiri, dan terpilih = bulatan `--primary` dengan centang; ini mengganti ikon centang di kanan |
| CMP-004 | ResultMeter | SVG sendiri | Satu meter per subskala: skor dan interpretasi; ada teks setara. Isi meter: `normal` `--success`, `mild` dan `moderate` `--primary`, `severe` `--warning`; isi minimal 4% bila skor > 0. Teks "Skor X dari Y" di bawah meter, dan `aria-label` memuat subskala, skor, dan interpretasi. Sejak v1.47: tinggi 10px, jalur `--border` |
| CMP-005 | MoodPicker | shadcn `radio-group` | Lima pilihan dengan ikon dan teks, ditambah pilihan tenaga opsional ("Bertenaga" atau "Lelah"). Sejak v1.48: kotak mood tinggi min. 6rem, `rounded-2xl`, terangkat 2px saat hover; terpilih (mood dan tenaga) = garis `--primary` 2px, latar `--soft-lavender`, teks tebal. **Sejak v1.57 (TASK-028AG):** terpilih kini memakai ikon centang (mood dan tenaga), radio `sr-only`, dan cincin fokus lewat `has-focus-visible` |
| CMP-006 | MoodChart | SVG sendiri | Mode 7 dan 30 hari (satu titik per hari = rata-rata) dan mode hari (semua titik berjam); tabel tersembunyi untuk pembaca layar. Sejak v1.73 (TASK-047) `MoodRangeChart` (ekspor di `MoodChart.tsx`) menjaga jarak label sumbu x minimum 64px agar tidak bertumpuk di HP |
| CMP-007 | ChatBubble, ChatInput | Kustom | Teks biasa; input tumbuh hingga 4 baris; Enter kirim, Shift+Enter baris baru. **Implementasi (TASK-020):** `Components/shared/ChatBubble.tsx` (pengguna rata kanan `bg-primary`, balasan rata kiri `bg-card` berbingkai, `whitespace-pre-wrap`, jam WIB, label tersembunyi "Kamu"/"RelaxMate") dan `ChatInput.tsx` (label tersembunyi "Pesanmu", penghitung "n/2000 karakter", tombol "Kirim" nonaktif bila kosong atau terlalu panjang, Enter saat komposisi IME tidak mengirim) |
| CMP-008 | CrisisBanner | shadcn `alert` | `--crisis-*`; kontak dari `config('relaxboss.crisis_contacts')`. Ikon HELP kustom size-6 (pengecualian Lucide, RULE-051); tanpa tombol tutup; judul "Butuh bantuan sekarang?", teks Crisis Response, daftar kontak dari prop `crisisContacts`, tautan "Lihat halaman Konsultasi Profesional". |
| CMP-009 | InlineNote | Kustom React + Blade (`Components/shared/InlineNote`, `x-inline-note`) | `role="note"`, border `--border/60`, latar `--surface-alt`, ikon `--primary`; satu kalimat, selebar konten; tone `warning` memakai `--warning`. Menggantikan komponen lama `DisclaimerNote` dan `x-disclaimer`. |
| CMP-010 | EmptyState | Kustom React + Blade (`x-empty-state`) | Ikon Lucide dalam lingkaran konsentris, judul opsional, pesan, dan satu aksi; tanpa ilustrasi gambar. |
| CMP-011 | Navbar, Footer, AppShell, Logo | Kustom | Navigasi bawah pada HP untuk Area Aplikasi. Sejak v1.73 (TASK-047) `Logo` punya prop `compact`: nama "RelaxBoss" disembunyikan secara visual (`sr-only`) di bawah 26rem sehingga header HP tidak melimpah, tetapi tetap terbaca pembaca layar. Header AppShell memuat tombol Keluar (CMP-018) dan "Butuh bantuan sekarang?"; ikon HELP kustom dipakai untuk bantuan. Sejak v1.55 rail kiri `AppShell` (>= 768px) adalah `Card` (CMP-022) berbingkai `--primary` 1,5px dengan `Separator` (CMP-026) di antara logo, menu, dan Bantuan atau Keluar. |
| CMP-012 | DataTable | shadcn `table` | Untuk admin (sejak v1.74 lewat CMP-047); gulir horizontal di dalam wadahnya. Sejak v1.62 diimplementasikan lewat `Table` (CMP-035) di dalam `Card` (CMP-022); di bawah 768px sebagian halaman Admin memakai kartu, bukan tabel |
| CMP-013 | Toast | Radix Toast (`Components/ui/toast.tsx`, `Components/shared/Toaster.tsx`, `lib/toast.ts`) | Notifikasi singkat non-kritis; peran ARIA status; durasi dan posisi ditentukan komponen. Flash bersama berbentuk `{id, status}`. `sonner` tidak digunakan karena isu CSP. |
| CMP-014 | ConsentDialog | shadcn `dialog` | Dua langkah: consent AI, lalu persetujuan pelatihan (dua tombol, tanpa nilai awal). Fokus terjebak di dalam. **Implementasi (TASK-019):** `Components/shared/ConsentDialog.tsx` memakai `Dialog` (CMP-033; sejak v1.61, sebelumnya elemen `<dialog>` bawaan langsung, bukan `dialog` shadcn/Radix yang menyuntik `<style>` tanpa nonce CSP). Props: `open`, `onDecline`, `onComplete`. Langkah mengikuti prop bersama `consent` (langkah 1 bila `ai_granted` salah, selain itu langkah 2), jadi dibuka ulang langsung ke langkah yang belum selesai. Teks "Langkah n dari 2" (sejak v1.61 berupa `Badge` lavender); judul langkah 1 "Sebelum bercerita ke RelaxMate" lalu teks bank "Consent AI"; langkah 2 memakai kalimat pertama bank "Persetujuan pelatihan" sebagai judul dan sisanya sebagai penjelasan. Tombol langkah 1: "Setuju dan lanjut" (utama) dan "Nanti saja" (ghost); langkah 2: "Tidak, terima kasih" dan "Ya, boleh" **sama-sama `outline`** (tidak ada yang menonjol atau terpilih), ditambah "Nanti saja". Fokus awal ke judul, bukan ke tombol pilihan. Esc atau "Nanti saja" memanggil `onDecline` (SCR-017: kembali ke Dashboard). Galat tampil sebagai `Alert` destruktif "Ada yang tidak berjalan semestinya. Coba lagi, ya." Teks ada di `lib/consent.ts` dan harus sama dengan bank teks; bila teks berubah naikkan versi di config |
| CMP-015 | GuestLayout | Kustom | Halaman tamu: logo ke Beranda, kartu `max-w-md` Sejak v1.53 kartu memakai `Card` (CMP-022) dan `AuthTabs` memakai `Tabs` (CMP-023). |
| CMP-016 | Alert | shadcn `alert` (di-patch) | Status `role="status"` (varian `default`), galat `role="alert"` (varian `destructive`); dapat ditimpa lewat prop `role`. Teks destruktif hanya di atas `--background` atau `--card` (4,83:1; di atas `--muted` 4,36:1 gagal AA). Ikon memakai pengubah penting (`text-success!`, `text-warning!`) Sejak v1.56 varian `default` juga dipakai sebagai catatan `role="note"` (disclaimer SCR-012A, petunjuk SCR-013). |
| CMP-017 | PasswordInput | shadcn `input` + `button` | Tombol tampil dan sembunyikan (`aria-label`, `aria-pressed`); dipakai di Daftar, Masuk, Reset Sandi |
| CMP-018 | LogoutButton | shadcn `button` | Ghost "Keluar" dengan ikon `LogOut`; `POST /keluar`. Sejak v1.73 (TASK-047) menerima `className` agar ukuran dan jarak bisa disesuaikan per tempat (bar atas HP, rail) |
| CMP-019 | SuggestionCard | shadcn `alert` | Saran tindakan chat; prioritas 1 tidak bisa ditutup, lainnya bisa. **Implementasi (TASK-020):** `Components/shared/SuggestionCard.tsx`; `escalate_crisis` memakai warna `--crisis-*`, ikon HELP kustom size-6, `role="alert"`, tautan "Lihat kontak bantuan" (`#bantuan`) dan "Konsultasi Profesional"; `recommend_professional` tautan "Bicara dengan profesional"; `recommend_support` tautan "Buka Mood Tracker" dan "Lihat asesmen"; tombol tutup "Tutup saran" hanya bila `dismissible` |
| CMP-020 | MonitoringItem | shadcn `card` | Tinjauan admin: ID semu, tanggal tanpa jam, isi, intent; hanya baca. Diimplementasikan sebagai `MonitoringItem` (`li` berisi ikon pembicara, judul, `Badge` teks, dan isi `whitespace-pre-wrap`). **Sejak v1.66 (TASK-028AP)** dibangun di atas `Card` (CMP-022) dengan prop `kind` (`user` ikon `UserRound` di `--soft-sky`; `assistant` dan `ai` ikon `Bot` atau `Sparkles` di `--soft-lavender`) dan `crisis` (latar `--crisis-bg`, garis `--crisis-text` 30%, teks isi tetap `--text`). |
| CMP-021 | Textarea | Kustom (`ui/textarea`) | Mengikuti `Input` (tinggi min. 6rem, `resize-y`, cincin fokus dari `app.css`, `aria-invalid` memberi garis galat); dipakai bersama `FormField`. Kolom PFA di SCR-014 |
| CMP-022 | Card | shadcn `card` (`Components/ui/card.tsx`) | Sejak v1.53. `Card`, `CardHeader`, `CardTitle`, `CardDescription`, `CardContent`, `CardFooter`; prop `tone` `default` (`--card`), `lavender`, `sky`, `mint`, `peach` (`--soft-*`), `muted` (`--surface-alt`); `rounded-3xl`, garis `--border` 60%, `--shadow-lift`; teks `--text` (RULE-052). Dipakai `GuestLayout`, rail `AppShell`, Dashboard (`ActionTile`, kartu hasil terakhir). Radius nyata kartu adalah `rounded-3xl` (React) dan `rounded-2xl` (Blade, prop `radius`), menggantikan 12px di bagian 2 untuk kartu hasil redesain |
| CMP-023 | Tabs | shadcn `tabs` (`Components/ui/tabs.tsx`) | Sejak v1.53; ditulis ulang di v1.57 (TASK-028AG). Ada dua keluarga. (1) `Tabs`, `TabsList`, `TabsTrigger`, `TabsContent` memakai Radix Tabs (tab ARIA) untuk **berganti isi** di halaman yang sama; Radix Tabs tidak menyuntik `<style>`, jadi aman untuk CSP. Tidak dipakai lagi untuk rentang grafik SCR-016 sejak TASK-039; (2) `NavTabsList` dan `NavTabsTrigger` untuk **tautan antarhalaman** (Masuk, Daftar), bukan tab ARIA: `NavTabsTrigger asChild` dengan `Link`, aktif lewat `active` (`data-state="active"`, `aria-current="page"`). Dua komponen ini sebelumnya bernama `TabsList` dan `TabsTrigger`. Dipakai `AuthTabs` |
| CMP-024 | Field | shadcn `field` (`Components/ui/field.tsx`) | Sejak v1.53. `Field` (`role="group"`), `FieldLabel` (di atas `Label`), `FieldDescription` (`--text-secondary`), `FieldError` (`text-destructive`). Dipakai `FormField` (CMP-002). **Sejak v1.57 (TASK-028AG):** ditambah `FieldSet` dan `FieldLegend` untuk mengelompokkan pilihan |
| CMP-025 | Badge | shadcn (`Components/ui/badge.tsx`) | Varian `secondary` memakai latar `--surface-alt` dengan bingkai; varian pastel/krisis tersedia. Makna selalu ditulis, bukan warna saja. |
| CMP-026 | Separator | shadcn `separator` (Radix, `Components/ui/separator.tsx`) | Sejak v1.55. Garis 1px `--border`, `decorative` bawaan; horizontal atau vertikal. Dipakai rail `AppShell` |
| CMP-027 | Checkbox, AuthCheckbox | shadcn `checkbox` (`Components/ui/checkbox.tsx`, Radix) | Sejak v1.52. Kotak centang halaman tamu: kotak 18px, area sentuh 44px lewat `after:`, centang `CheckIcon` Lucide, terpilih `--primary`, galat `aria-invalid`; `shared/AuthCheckbox` menambah `label` (boleh tautan), pesan galat, dan `required`. Dipakai Daftar. `CheckboxField` dihapus sejak v1.63 (TASK-028AM): Admin memakai `SwitchField` (CMP-037) |
| CMP-028 | Kit Blade `x-ui.*` | Komponen anonim Blade (`resources/views/components/ui/`) | Sejak v1.52, padanan CMP-001, CMP-016, CMP-022, CMP-025, CMP-026 untuk halaman Publik. `x-ui.button` (`href` opsional; varian `default`, `outline`, `secondary`, `ghost`, `link`; ukuran `default`, `sm`; tinggi min. 44px; hover `--nav-hover`), `x-ui.card` dan `x-ui.card.{header,title,description,content,footer}` (prop `tone`, `interactive`, `flush`, `radius`), `x-ui.badge` (`secondary`, `default`, `outline`, `soft` + `tone`), `x-ui.alert` (`default`, `crisis` memakai `--crisis-*`, `info`; `icon`, `title`, `compact`), `x-ui.separator`. `x-button-link`, `x-help-box`, `x-legal-section`, `x-article-card` kini dibangun di atasnya. Warna hanya dari token |
| CMP-029 | Progress | shadcn `progress` (Radix, `Components/ui/progress.tsx`) | Sejak v1.56. Tinggi 8px, jalur `--border`, isi `--primary`; wajib `aria-label`; `value` dan `max`. Dipakai SCR-013 untuk "Butir n dari N" (menggantikan bar segmen buatan sendiri); teks butir tetap ada di `Badge` sehingga makna tidak hanya visual |
| CMP-030 | Breadcrumb | shadcn `breadcrumb` (`Components/ui/breadcrumb.tsx`) | Sejak v1.56. `nav` berlabel "Jejak halaman"; tautan `asChild` dengan `Link` Inertia, tinggi min. 44px, hover `--primary`; halaman aktif `BreadcrumbPage` dengan `aria-current="page"` dan dipotong (`truncate`) bila panjang. Dipakai SCR-012A (Asesmen > nama) dan SCR-013 (Asesmen > nama > Mengerjakan) |
| CMP-031 | PageHeader | Kustom (`Components/shared/PageHeader.tsx`) | Sejak v1.58 (TASK-028AH). Props: `title`, `description`, `back`, `actions`. Terdiri dari `h1` 1,5rem (md 1,75rem), pengantar `text-sm`, `Separator` (CMP-026), dan `mb-5`. Dipakai SCR-011, SCR-012, SCR-014, SCR-015, SCR-016, SCR-018; sejak v1.60 juga SCR-017 (daftar); sejak v1.62 juga SCR-019, sejak v1.65 SCR-021, dan sejak v1.66 SCR-022 (kepala Admin tidak memakai `Breadcrumb`; halaman detail memakai prop `back`). Aturan: halaman daftar memakai `PageHeader`; halaman detail memakai `Breadcrumb` (CMP-030) dan judul di kartu; halaman fill-height (SCR-017 Percakapan) memakai kepala di dalam kartu |
| CMP-032 | Avatar | Kustom (`Components/ui/avatar.tsx`) | Sejak v1.59 (TASK-028AI). Hanya `Avatar` dan `AvatarFallback`, bukan Radix. Bulat 48px, teks `--text` di atas `--soft-lavender`. Dipakai SCR-018 (strip identitas) |
| CMP-033 | Dialog | Berbasis elemen `<dialog>` bawaan (`Components/ui/dialog.tsx`), bukan Radix (CSP) | Sejak v1.61 (TASK-028AK). Bagian: `Dialog`, `DialogHeader`, `DialogTitle`, `DialogDescription`, `DialogFooter`, `DialogClose`. `rounded-3xl`, animasi masuk `motion-safe:`, tombol pil. Dipakai `ConsentDialog` (CMP-014), `ConfirmLeaveDialog` (SCR-013), dan `DeleteAccountDialog` (SCR-018) |
| CMP-034 | NativeSelect | Kustom (`Components/ui/native-select.tsx`) | Sejak v1.57 (TASK-028AG). Varian `pill` dengan panah `ChevronDown` (Lucide); varian bawaan untuk Admin tidak berubah. Tetap `<select>` bawaan sehingga keyboard dan pembaca layar tidak berubah. Dipakai SCR-016 ("Lihat catatan satu hari") |
| CMP-035 | Table | shadcn `table` (`Components/ui/table.tsx`) | Sejak v1.62 (TASK-028AL). `Table`, `TableHeader`, `TableBody`, `TableFooter`, `TableRow`, `TableHead`, `TableCell`, `TableCaption`. `Table` membungkus `<table>` dalam `overflow-x-auto`; `TableHead` bawaan `scope="col"` (pakai `scope="row"` untuk sel judul baris); baris disorot `--surface-alt` saat hover; kepala tabel Admin berlatar `--surface-alt` bersudut membulat; `TableCaption` boleh `sr-only`. Dipakai SCR-019, SCR-020, SCR-021, SCR-022, SCR-026 (implementasi CMP-012) |
| CMP-036 | StatCard | Kustom (`Components/shared/StatCard.tsx`) | Sejak v1.62 (TASK-028AL). Berada di dalam `<dl>` (label `dt`, angka `dd`). Nada `lavender`, `sky`, `mint`, `peach` (`--soft-*`), atau `crisis` (`--crisis-bg` dan `--crisis-text`); ikon di lingkaran `bg-card/60`. Dipakai SCR-019 dan SCR-020 (Index) |
| CMP-037 | Switch, SwitchField | shadcn `switch` (`Components/ui/switch.tsx`, Radix) dan `Components/shared/SwitchField.tsx` | Sejak v1.63 (TASK-028AM). Baris `--surface-alt`; jalur mati `--input-border`, hidup `--primary`; area sentuh 44px lewat `after:`; `Switch` Radix tidak menyuntik `<style>` (atribut `style` bawaan Radix diizinkan `style-src-attr`). Menggantikan `CheckboxField` di Admin (SCR-020) |
| CMP-038 | ConfirmRemoveDialog | Kustom (`Components/shared/ConfirmRemoveDialog.tsx`) di atas `Dialog` (CMP-033) | Sejak v1.63 (TASK-028AM). Konfirmasi hapus baris formulir Admin Asesmen (butir, aturan, dan sejenisnya); fokus awal di "Batal". Dipakai tiga editor di `AssessmentForm` |
| CMP-039 | FormSection | Kustom (`Components/shared/FormSection.tsx`) | Sejak v1.64 (TASK-028AN). `FormSection` (kartu bagian formulir Admin berkepala ikon pastel dan `Separator`), `FormSectionNav` (navigasi bagian, tampil di >= 1024px), `FormSaveBar` (bar simpan menempel dengan status simpan). Dipakai `AssessmentForm` (SCR-020) dan `ArticleForm` (SCR-026) |
| CMP-040 | Pendukung Monitoring | Kustom (`Components/shared/Monitoring*.tsx`) | Metadata dan ID semu untuk halaman Monitoring Admin (`MonitoringMeta`, `MonitoringPseudoId`), selain `MonitoringHeader` dan `MonitoringItem`. Sejak v1.74 (TASK-048) `MonitoringFilter` dan `MonitoringPager` **dihapus**; saringan dan paginasi memakai `TableFilterTabs` dan `TablePager` (CMP-047). |
| CMP-041 | NotchCorner | React + Blade (`Components/ui/notch-corner.tsx`, `x-ui.notch-corner`) | Cakram panah 44px pada takik kartu; masker `notch-cut` memakai SVG data URI. Pakai sibling di dalam wrapper `group relative`; bayangan ada di pembungkus, bukan kartu yang dipotong. |
| CMP-042 | ActionTile | `Components/shared/ActionTile.tsx` | Kartu aksi untuk Dashboard dan katalog Asesmen; props `icon`, `title`, `description`, `href`, `tone`, `children`; dukung tautan native untuk tujuan Blade. |
| CMP-043 | InfoItem | `Components/shared/InfoItem.tsx` | Menampilkan label dan nilai profil pada halaman Akun. |
| CMP-044 | Pagination | Blade (`x-ui.pagination`) | Paginasi bernomor: "Sebelumnya", nomor dengan titik-titik, "Berikutnya"; halaman aktif memakai `aria-current`; pil minimum 44px; token `--primary`, `--soft-lavender`, `--border`. |
| CMP-045 | NotificationBell | React (`Components/shared/NotificationBell.tsx`) | Tautan di rail dan bar atas HP menuju SCR-027; badge jumlah belum dibaca, maksimum `9+`, `aria-label` memuat jumlah penuh. Bukan popover; tidak ada perilaku Esc. |
| CMP-046 | NotificationSettingsCard | React (`Components/shared/NotificationSettingsCard.tsx`) | Kartu preferensi notifikasi di SCR-018; dua `SwitchField` dan `NativeSelect` pil untuk jam pengingat; toast sukses memakai pola CMP-013. |
| CMP-047 | DataTable, DataTableCard, TableToolbar, TableSearch, TableFilterTabs, TablePager | Kustom (`Components/shared/`, konstanta di `lib/adminTable.ts`) | Sejak v1.74 (TASK-048). `DataTableCard` membungkus daftar admin (judul, bar alat, tabel, pager); `DataTable` merender satu sumber data sebagai tabel padat di >= 768px dan daftar kartu (`mobileCard`) di bawahnya, dengan `caption`, `th scope`, dan kolom aksi yang judulnya `sr-only`. `TableToolbar` menampung `TableSearch` dan `TableFilterTabs`; `TablePager` untuk paginasi berpil. Filter, pencarian, dan paginasi tetap di server. **Aturan pakai:** (1) daftar admin wajib memakai `DataTableCard` dan `DataTable`, tanpa kartu tabel buatan sendiri; (2) tombol di tabel, bar saring, dan pager memakai `ROW_BUTTON` (44px di HP, 36px di >= 768px); (3) kolom pencarian tidak boleh dilebarkan penuh di desktop dan tidak boleh memakai font < 16px di HP (mencegah zoom otomatis iOS); (4) di HP blok yang menyatu dengan kartu induk memakai `MOBILE_CARD`. Dipakai SCR-020, SCR-021, SCR-022, SCR-026, SCR-028 |
| CMP-048 | WritingPaper | Kustom (`Components/shared/WritingPaper.tsx`, gaya di `resources/css/writing.css`) | Sejak v1.77 (TASK-052); direvisi v1.78 (TASK-054). Kertas bergaris bergaya mesin tik: textarea asli (kursor bawaan disembunyikan) di atas garis buku. **Tanpa batang gulir** (`overflow: clip`, `scrollTop` dikembalikan ke 0): lembar naik lewat `transform` sehingga baris aktif berhenti di jangkar (42% tinggi) dan kertas yang bergeser satu baris demi satu baris; panah keyboard atau ketukan yang memindahkan kursor menarik kertas kembali. **Pencetak huruf** ada DI BAWAH baris aktif, di tempat huruf berikutnya dicetak (di depan huruf terakhir), bukan di atas huruf; berbentuk penunjuk titik cetak mesin tik (baji logam dengan kilau baja dan garis logam di sisi atas), TANPA cahaya (keputusan founder 2026-11-23: sorotan dan pita cahaya kursor dihapus; hanya bayangan tipis di kertas). Bayangan rol di tepi atas. Mengetuk bagian kertas yang kosong memfokuskan kolom. Props: `value`, `onChange`, `maxLength`, `ariaLabel`, `placeholder`, `disabled`, `autoFocus`, `invalid`, `describedBy`, `quiet`, `onSubmitShortcut`, `className`. `quiet`: latar kertas diredupkan menjauh dari lampu pojok. Pengurangan gerak: tanpa transisi dan napas. |
| CMP-049 | QuietRoom | Kustom (`Components/shared/QuietRoom.tsx`, gaya `.quiet-room` di `writing.css`) | Sejak v1.77 (TASK-052); direvisi v1.78 (TASK-054). Ruang sunyi: layar penuh lewat portal ke `body` (`role="dialog"`, `aria-modal`), semua yang di belakangnya `inert`, gulir halaman terkunci, Esc keluar, fokus kembali ke pemicu. **Gelap** (navy digelapkan, `--room`) dengan **kepala lampu baca di pojok kanan atas** (kap kubah besar tanpa tiang yang hampir seluruhnya di luar layar, hanya sebagian di pojok yang terlihat; SVG hiasan `aria-hidden` dua lapis: `LampCone` di bawah kertas agar tulisan tidak tertutup, `LampHead` di atas kertas) yang mulutnya menghadap kertas (sumbu 70 derajat, hampir mendatar ke kiri); tombol keluar di kiri kepala. Di HP (< 640px) kap lebih kecil dan teks kepala diberi ruang kanan. Slot: kepala kecil, isi, bilah bawah. Tombol di atas latar gelap memakai kelas `.quiet-button` (kuning `--mood-yellow`) dan `.quiet-ghost`. |
| CMP-050 | JournalSheet | Kustom (`Components/shared/JournalSheet.tsx`, gaya `.reading-*` di `resources/css/writing.css`) | Sejak v1.79 (TASK-053). Satu halaman buku harian untuk dibaca: kepala (tanggal, jam WIB, tenaga, tanda "diedit", stiker mood) dan isi catatan dalam tulisan tangan di atas garis buku yang sama dengan kertas Ruang tulis; catatan panjang digulir di dalam halaman (`role="region"`, dapat difokus keyboard); animasi masuk 260 ms dari sisi arah baca (mati bila pengurangan gerak). Props: `entry`, `direction`. |

Varian destruktif `Alert` memakai `text-destructive` tanpa opasitas 90% (4,83:1; dengan opasitas 4,30:1 gagal AA).


### Pola tambahan
- **NotchCorner:** sudut kanan bawah kartu fitur dipotong dengan `notch-cut` (SVG data URI di `app.css` agar stabil pada Vite); cakram panah 44px berwarna `--primary`, hover `--nav-hover`. Bungkus kartu dengan `drop-lift`; `NotchCorner` menjadi sibling.
- **StepBoard:** pola Beranda, bukan komponen terpisah; kartu `--card`, panel `--soft-lavender`, pin dan ikon Lucide, garis `--border` putus-putus dengan animasi CSS `dash-flow`; kemiringan ringan responsif. Hormati `prefers-reduced-motion`.
- **ActionTile:** digunakan Dashboard dan katalog Asesmen; tautan menuju halaman Blade harus berupa `<a>` native, bukan Link Inertia.
- **InfoItem:** label/nilai profil pada Akun.
- **Toast:** Radix Toast; flash bersama `{id, status}`. Jangan memakai `sonner` karena gaya yang disuntikkan tidak sesuai CSP.

## Status Standar (berlaku untuk semua layar)

| Status | Perilaku |
|---|---|
| Memuat | Skeleton sebentuk konten; tombol aksi menampilkan "Memproses..." dan dinonaktifkan |
| Kosong | `CMP-010` dengan pesan hangat dan satu aksi |
| Galat validasi | Pesan di bawah kolom, fokus pindah ke kolom pertama yang salah |
| Galat sistem | `Alert` dengan pesan ramah dan tombol "Coba lagi"; tanpa detail teknis |
| Sukses | Radix Toast singkat atau perubahan status yang jelas |
| Tidak ada koneksi | Pesan "Koneksi terputus" dan isian tidak hilang |

### Pola tata letak responsif
- **Grid dua kolom di layar besar wajib punya `grid-cols-1` dasar.** Tulis `grid grid-cols-1 lg:grid-cols-2`, bukan hanya `lg:grid-cols-2`; tanpa kolom dasar, anak grid bisa melebihi lebar layar 360px dan memicu gulir horizontal. Anak flex atau grid yang berisi teks panjang atau tabel diberi `min-w-0`.
- **`hidden` bentrok dengan `inline-flex` bawaan tombol.** `Button` memakai `inline-flex`, jadi `hidden` saja tidak menyembunyikannya (kelas yang terakhir dalam CSS menang). Sembunyikan lewat pembungkus, atau pakai pasangan yang eksplisit (`max-md:hidden` pada pembungkus atau `md:inline-flex` bersama `hidden`), lalu uji di 360px.
- Pemeriksaan wajib di 360px: tidak ada gulir horizontal halaman, header tidak melimpah, dan bar tab bawah tidak menutup konten terakhir (RULE-055).

## Aksesibilitas (WCAG 2.2 AA)

- Kontras teks ≥ 4,5:1 dan komponen UI ≥ 3:1, sesuai tabel token.
- Semua alur dapat dioperasikan dengan keyboard; urutan fokus logis; cincin fokus `--primary` 2px dengan offset.
- Setiap input punya `label` terlihat; galat dihubungkan lewat `aria-describedby`; status memuat dan hasil chat diumumkan lewat `aria-live="polite"`.
- Grafik punya padanan teks atau tabel tersembunyi.
- Warna bukan satu-satunya pembawa makna.
- Hormati `prefers-reduced-motion`; teks bisa diperbesar sampai 200%.
- Tata letak HP: ikuti pola bagian 5 ("Pola tata letak responsif"); periksa tanpa gulir horizontal di 360px dan pada zoom 200%.
- Pemeriksaan manual: Lighthouse, axe DevTools, uji keyboard, per milestone.

## Asumsi

- A-1: Mode gelap tidak ada di rilis pertama; bila ditambahkan, token gelap didefinisikan bersamaan untuk seluruh komponen.
- A-2: Kontras dihitung dengan rumus WCAG pada 2026-10-03 dan sesuai tabel; verifikasi ulang saat token berubah.
- A-3: (v1.20) Ilustrasi Beranda memakai aset gambar khusus buatan founder (WebP di `public/images/landing/`, logo di `public/images/logo-relaxboss.png`). Halaman lain dan area aplikasi tetap memakai ikon Lucide. Lisensi pemakaian ilustrasi buatan AI diperiksa di TASK-030 (OQ-12 di [Status & Roadmap](../01-product/02-roadmap.md)).
- A-4: Tata letak versi sederhana dibangun founder tanpa menunggu desain final; desain final menyusul.
- A-5: Label mood (Sangat sedih, Sedih, Biasa, Senang, Luar biasa) dan pilihan tenaga mengikuti skema lama founder.
- A-6: Header AppShell memuat tombol Keluar; tata letak layar sempit belum diuji dengan perangkat nyata.

## Pertanyaan Terbuka

Tidak ada yang spesifik untuk dokumen ini. Pertanyaan proyek ada di PRD.

### Notifikasi dan Pengumuman
- `CMP-045 NotificationBell`: tautan pada rail dan bar atas HP; badge maksimal “9+” tetapi `aria-label` menyebut jumlah penuh; tidak memakai popover atau Esc.
- `SCR-027`: dua bagian “Untukmu hari ini” dan “Pembaruan RelaxBoss”; setiap kartu berisi satu kalimat dan satu tautan. Nudge memiliki tombol “Tutup”; kondisi kosong memakai `EmptyState`.
- `SCR-018`: kartu “Notifikasi” dengan dua `SwitchField` dan `NativeSelect` pil untuk jam pengingat. Pilihan opt-in, jam dibatasi 06.00–23.00 WIB. Toast: “Pengaturan notifikasi tersimpan.”
- `SCR-028`: Admin Pengumuman mengikuti pola SCR-026; nav Admin “Info” dengan `Megaphone`; bar tab HP enam kolom.
- Lima kalimat notifikasi dari spesifikasi TASK-044 dipakai persis; jangan mengubah copy saat implementasi.

### Teks dan aset terbaru (2026-10-27)
- Daftar: “Saya telah membaca Ketentuan dan Kebijakan privasi.”
- Keterangan Jurusan: “Untuk konteks RelaxMate.”
- Keterangan Kampus: “Tidak dikirim ke AI.”
- Panel tamu: “Bukan diagnosis. Hasil asesmen hanya gambaran awal, bukan penilaian medis.”
- Dashboard: judul kartu “Artikel”; deskripsi mengajak membaca artikel edukasi.
- Empty state memakai ikon Lucide; tidak memakai ilustrasi `asesmen-kosong.webp` atau `robot-wave.webp`.
