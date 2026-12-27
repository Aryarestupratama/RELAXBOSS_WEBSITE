<?php

declare(strict_types=1);

// Kontak Laboratorium Terapan Psikologi (OQ-2, OQ-3): hanya tampil bila PSYCH_LAB_HOTLINE_PHONE terisi
// di .env, yaitu setelah dikonfirmasi tertulis (RULE-049). Nomor dinormalkan ke format +62.
$labDigits = preg_replace('/\D+/', '', (string) env('PSYCH_LAB_HOTLINE_PHONE', '')) ?? '';
if (str_starts_with($labDigits, '0')) {
    $labDigits = '62'.substr($labDigits, 1);
}

return [
    'admin_seed' => [
        'email' => env('ADMIN_SEED_EMAIL'),
        'password' => env('ADMIN_SEED_PASSWORD'),
    ],

    'timezone' => 'Asia/Jakarta',
    'ai_consent_version' => 1,
    'ai_training_consent_version' => 1,
    // Consent AI Relaxplan (ADR-P16, TASK-P022): versi dan teks sendiri, terpisah dari RelaxMate.
    // Mengubah teks `relaxplan_consent` berarti menaikkan versi ini (RULE-049).
    'relaxplan_ai_consent_version' => 1,

    // Teks consent: sumber tunggal untuk web (prop bersama `consent.texts`) dan API mobile (`GET /consent`, OQ-MA8).
    // Mengubah teks berarti menaikkan versi di atas (RULE-049). Bank teks Design: "Consent AI" dan "Persetujuan pelatihan".
    'consent' => [
        'ai_title' => 'Sebelum bercerita ke RelaxMate',
        'ai_text' => 'RelaxMate adalah teman bicara berbasis AI, bukan psikolog atau layanan medis. Pesanmu dan jurusanmu (bila kamu isi) dikirim ke penyedia AI pihak ketiga untuk dibalas, tanpa nama, email, atau kampusmu. Pengelola RelaxBoss dapat meninjau isi percakapan tanpa identitasmu untuk menjaga kualitas dan keselamatan. Jangan bagikan data yang sangat pribadi seperti alamat atau nomor identitas. Dengan melanjutkan, kamu menyetujui hal ini.',
        'training_question' => 'Bolehkah percakapan dan hasil asesmenmu dipakai untuk melatih model AI di masa depan?',
        'training_text' => 'Datanya diekspor tanpa nama, email, jurusan, dan kampus, dan termasuk percakapan yang menyentuh topik sensitif seperti menyakiti diri. Pilihanmu tidak memengaruhi akses ke fitur apa pun dan bisa kamu ubah kapan saja di pengaturan akun. Data yang sudah diekspor tidak bisa ditarik kembali.',
    ],

    // Teks consent Bagi dengan AI (Relaxplan, FR-P002). Hanya yang benar: apa yang dikirim, ke siapa, dan apa yang
    // tidak dilakukan (RULE-P049, RULE-P082, RULE-P083). Tanpa nama metode atau klaim ilmiah (RULE-P084).
    'relaxplan_consent' => [
        'title' => 'Sebelum memakai Bagi dengan AI',
        'text' => 'Bagi dengan AI membantu menyusun judul dan deskripsi tiap bagian tugasmu. Untuk itu, nama tugas, kategori, tanggal mulai dan tenggat, waktu per hari, hari yang kamu lewati, dan catatan yang kamu isi di formulir dikirim ke penyedia AI pihak ketiga. Yang dikirim hanya isian formulir itu: tanpa namamu, emailmu, atau tugas dan catatanmu yang lain. Pembagian porsi per hari dihitung oleh server tanpa AI. Server tidak menyimpan isi permintaan maupun jawaban AI, dan hasilnya tidak diterapkan sebelum kamu menekan Terapkan. Jangan menulis data yang sangat pribadi di nama tugas atau catatan. Saran AI bukan layanan medis. Tugas dan pengingatmu tetap bisa dipakai tanpa fitur ini. Dengan melanjutkan, kamu menyetujui hal ini.',
    ],

    'limits' => [
        'chat_per_day' => 20,
        'chat_per_minute' => 5,
        'message_max_chars' => 2000,
        'context_max_messages' => 10,
        'context_max_chars' => 9000,
        'mood_per_day' => 5,
        'mood_note_max_chars' => 1500,
        'mood_journal_per_page' => 10,
        'mood_per_minute' => 10,
        'assessment_ai_per_day' => 5,
        'pfa_answer_max_chars' => 1000,
        'history_per_page' => 15,
        // Artikel edukasi per halaman di /artikel (FR-021). Angka asumsi (RULE-026).
        'articles_per_page' => 9,
        // Artikel terkait di bawah artikel (tautan internal). Angka asumsi.
        'articles_related' => 3,
        // Pencarian artikel Publik (/artikel?q=). Angka asumsi (RULE-026): panjang kata kunci dan jumlah kata yang dipakai.
        'articles_search_max_chars' => 100,
        'articles_search_max_terms' => 5,
    ],

    // Notifikasi dalam aplikasi (FR-036, FR-037, ADR-019). Semua angka asumsi (RULE-026).
    'notifications' => [
        // Jam WIB bawaan pengingat mood, dan batas pilihan jam di halaman Akun.
        'default_mood_hour' => 20,
        'mood_hour_min' => 6,
        'mood_hour_max' => 23,
        // Nudge Asesmen: tampil bila belum pernah mengerjakan atau terakhir lebih dari sekian hari lalu.
        'assessment_idle_days' => 30,
        // Nudge artikel: tampil bila ada artikel terbit dalam sekian hari terakhir.
        'article_recent_days' => 7,
        // Jumlah pengumuman terbaru yang tampil di halaman Notifikasi.
        'max_visible' => 5,
    ],

    'admin' => [
        // Kelompok di bawah angka ini disamarkan di semua statistik admin (RULE-042).
        'min_group_size' => 5,

        // Jumlah akun per halaman di daftar Pengguna admin (FR-024). Angka asumsi (RULE-026).
        'users_per_page' => 25,

        // Admin Artikel (FR-021, SCR-026). Angka asumsi (RULE-026).
        'articles' => [
            'per_page' => 25,
            // Batas panjang isi Markdown (karakter).
            'body_max_chars' => 100000,
        ],

        // Admin Pengumuman (FR-038, SCR-028). Angka asumsi (RULE-026).
        'announcements' => [
            'per_page' => 25,
            // Batas panjang isi Markdown (karakter); pengumuman dibaca di lonceng, jadi singkat.
            'body_max_chars' => 2000,
        ],

        // Tinjauan admin tanpa identitas (FR-031, SCR-022). Angka asumsi (RULE-026).
        'monitoring' => [
            'per_page' => 20,
            // Jumlah Percakapan pada "Sampel acak".
            'sample_size' => 10,
            // Balasan AI dengan keyakinan di bawah angka ini ditandai "Keyakinan rendah" (0 sampai 1).
            'low_confidence' => 0.5,
        ],

        // Batas formulir Instrumen (FR-023). Angka asumsi; ubah di sini, bukan di kode (RULE-026).
        'assessment' => [
            'max_questions' => 100,
            'max_options' => 10,
            'max_rules' => 60,
            'max_option_value' => 100,
        ],
    ],

    'auth' => [
        'password_min_length' => 8,
        'verification_expire_minutes' => 60,
        'register_per_minute' => 5,
        'resend_per_hour' => 3,
        'resend_window_seconds' => 3600,
        'login_per_minute' => 5,
        'login_window_seconds' => 60,
        'delete_account_per_minute' => 5,
        'change_password_per_minute' => 5,
        'reset_expire_minutes' => 60,
    ],

    // API mobile (Architecture-M bagian 7 dan 9). Semua angka asumsi (RULE-026).
    'mobile' => [
        // Token Sanctum: satu per perangkat per aplikasi, bernama sama, kemampuan terbatas pada aplikasinya
        // (A-MA2, ADR-P02). Aplikasi dipilih lewat header `X-App-Id`; tanpa header dianggap `default_app`
        // agar RelaxMate yang sudah beredar tidak berubah. Nilai tak dikenal ditolak 422 oleh middleware `mobile.app`.
        'default_app' => 'relaxmate',
        // `min_app_version`: versi paling lama yang masih diizinkan (API-M007, TASK-P017), per aplikasi karena
        // nomor versinya terpisah. Naikkan lewat .env bila API berubah tidak kompatibel untuk aplikasi itu.
        'apps' => [
            'relaxmate' => [
                'token_name' => 'mobile-android',
                'token_abilities' => ['relaxmate'],
                'min_app_version' => env('MOBILE_MIN_APP_VERSION', '0.0.0'),
            ],
            'relaxplan' => [
                'token_name' => 'mobile-relaxplan-android',
                'token_abilities' => ['relaxplan'],
                'min_app_version' => env('RELAXPLAN_MIN_APP_VERSION', '0.0.0'),
            ],
        ],
        'token_expiration_days' => 60,
        // Batas kasar per IP untuk rute tamu (login, lupa sandi) sebagai pelapis batas per akun di Action.
        'guest_per_minute' => 20,
        // Batas per IP untuk rute publik (`GET /config`) dan per pengguna untuk rute bertoken yang ringan (`/me`, `/consent`, dst.).
        'public_per_minute' => 60,
        'user_per_minute' => 60,
        // Jam (WIB) pergantian "hari percakapan" untuk API mobile (FR-M004): 00.00-03.59 masih dihitung hari sebelumnya.
        // Kuota harian `limits.chat_per_day` tetap reset 00.00 WIB (OQ-MA7, opsi A).
        'day_cutoff_hour' => 4,
        // Penanda fitur yang dapat dimatikan dari server tanpa rilis aplikasi (PRD-M risiko R-M4).
        'features' => [
            'overlay' => true,
        ],
    ],

    // Relaxplan (aplikasi mobile to-do; Architecture-P bagian 5 dan 9). Semua angka asumsi (RULE-026).
    // Batas isi sama dengan nilai cadangan di aplikasi (`AppConstants`) dan dipakai validasi sinkron (API-P002).
    'relaxplan' => [
        'title_max_chars' => 120,
        'description_max_chars' => 2000,
        'subtasks_max' => 20,
        'split_max_days' => 31,
        // API-P003 (TASK-P013 memakainya; TASK-P014 hanya menyediakan angkanya). Kuota harian dihitung per permintaan
        // pembagian, terpisah dari kuota chat (OQ-P3); batas per menit dipakai limiter `relaxplan-split`.
        'split_note_max_chars' => 500,
        'split_per_day' => 10,
        'split_per_minute' => 3,
        // Waktu per hari pada formulir Bagi dengan AI: split_minutes_min sampai split_minutes_max menit, sama dengan
        // validasi `minutes_per_day` pada mutasi `plan` (OQ-P34, diputuskan founder 2026-12-18).
        'split_minutes_min' => 15,
        'split_minutes_max' => 720,
        // Estimasi total tugas opsional pada formulir Bagi dengan AI (FR-P012a, TASK-P126): menit, sama dengan sheet Estimasi.
        'split_estimate_min' => 1,
        'split_estimate_max' => 1440,
        // Jam awal hari bawaan (kolom `relaxplan_settings.day_start_hour`, rentang 0..6) bila pengguna belum punya baris pengaturan.
        'default_day_start_hour' => 4,
        // Sesi fokus (ENT-P07, TASK-P070): batas `planned_seconds` dan `actual_seconds` pada mutasi `focus_session`,
        // sehari penuh (86400 detik). Pengaturan Pomodoro tertinggi (90 menit) jauh di bawahnya. Angka asumsi (RULE-026).
        'focus_max_seconds' => 86400,
        // Catatan belajar (ENT-P08, TASK-P090).
        'note_topic_max_chars' => 120,
        'note_max_chars' => 10000,
        // Lampiran (ENT-P09, ENT-P11, TASK-P099; OQ-P81). Angka asumsi (RULE-026), kecuali yang diputuskan founder
        // 2026-12-16: berkas maks. 5 MB, 3 per tugas atau catatan, kuota total 50 MB per pengguna. Tautan: batas
        // jumlah, panjang tautan, dan panjang deskripsi adalah `[Assumption]` (OQ-P81c).
        'attachment_max_bytes' => 5242880,
        'attachments_per_item' => 3,
        'attachments_quota_bytes' => 52428800,
        'attachment_uploads_per_minute' => 20,
        // Daftar putih tipe berkas (jenis terdeteksi di server, bukan ekstensi atau tipe kiriman klien).
        'attachment_mimes' => [
            'image/jpeg',
            'image/png',
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ],
        'links_per_item' => 10,
        'link_url_max_chars' => 2000,
        'link_description_max_chars' => 200,
        'sync' => [
            // API-P002: batas per permintaan dan batas per menit per pengguna (limiter `relaxplan-sync`).
            'max_mutations' => 100,
            'max_body_bytes' => 262144,
            'push_per_minute' => 30,
            // API-P001: jumlah perubahan per halaman. `limit` di luar rentang dijawab 422.
            'pull_default_limit' => 200,
            'pull_max_limit' => 500,
            // Tombstone disimpan segini lama; kursor yang lebih tua dijawab 410 `cursor_expired`.
            'tombstone_days' => 90,
            // Catatan idempotensi mutasi (`relaxplan_mutations`) disimpan segini lama. Keduanya dibersihkan oleh
            // `relaxplan:prune-tombstones` (TASK-P016).
            'mutation_days' => 30,
            // Pull tidak mengirim baris yang baru ditulis kurang dari segini detik lalu. Transaksi yang baru
            // commit dapat memuat `updated_at` lebih tua dari kursor yang sudah diberikan ke perangkat lain;
            // jeda ini mencegah baris itu terlewat selamanya.
            'settle_seconds' => 2,
        ],
    ],

    // Foto profil (FR-033). Berkas ada di disk privat dan hanya disajikan kepada pemiliknya (RULE-042).
    'avatar' => [
        'max_kb' => 2048,
        'max_pixels' => 4096,
        'size' => 256,
        'quality' => 85,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'per_minute' => 10,
    ],

    'ai' => [
        // Pool API key per fitur (ADR-009): daftar dipisah koma di .env. Jangan pernah dicatat di log (RULE-040, RULE-043).
        'keys' => [
            'chat' => array_values(array_filter(array_map('trim', explode(',', (string) env('GROQ_KEYS_CHAT', ''))))),
            'assessment' => array_values(array_filter(array_map('trim', explode(',', (string) env('GROQ_KEYS_ASSESSMENT', ''))))),
            // Relaxplan (pembagian tugas). Pool sendiri agar kuota satu produk tidak menghabiskan produk lain (ADR-P14).
            'todo' => array_values(array_filter(array_map('trim', explode(',', (string) env('GROQ_KEYS_TODO', ''))))),
        ],

        // Model yang mendukung `strict: true` pada json_schema (constrained decoding). Model lain: best-effort.
        'strict_schema_models' => ['openai/gpt-oss-120b'],

        'features' => [
            'chat' => [
                'prompt' => 'relaxmate.system.md',
                // Keluaran terstruktur (json_schema) untuk balasan chat. Matikan lewat .env bila Groq menolaknya.
                'structured_output' => filter_var(env('AI_CHAT_STRUCTURED_OUTPUT', true), FILTER_VALIDATE_BOOL),
                'model' => env('GROQ_MODEL_PRIMARY', 'openai/gpt-oss-120b'),
                'fallback_model' => env('GROQ_MODEL_FALLBACK', 'openai/gpt-oss-20b'),
                'max_completion_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 800),
                // low, medium, atau high. Naikkan ke medium bila balasan terasa dangkal atau mengulang
                // pertanyaan; ongkosnya latensi sedikit lebih tinggi dan token penalaran ikut menghitung
                // terhadap max_completion_tokens.
                'reasoning_effort' => in_array(env('AI_CHAT_REASONING_EFFORT', 'low'), ['low', 'medium', 'high'], true)
                    ? env('AI_CHAT_REASONING_EFFORT', 'low')
                    : 'low',
                'timeout' => (int) env('GROQ_TIMEOUT_SECONDS', 20),
            ],
            'assessment' => [
                'prompt' => 'assessment-recommendation.system.md',
                'model' => env('GROQ_MODEL_PRIMARY', 'openai/gpt-oss-120b'),
                'fallback_model' => env('GROQ_MODEL_FALLBACK', 'openai/gpt-oss-20b'),
                'max_completion_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 800),
                'reasoning_effort' => 'low',
                'timeout' => (int) env('GROQ_TIMEOUT_SECONDS', 20),
            ],
            // Relaxplan: AI hanya menulis judul dan deskripsi per hari; porsi dihitung server (ADR-P04, ADR-P17).
            // Keluaran bisa sampai `split_max_days` bagian, jadi batas token lebih besar dari fitur lain.
            'todo' => [
                'prompt' => 'todo-split.system.md',
                // Keluaran terstruktur (json_schema) untuk judul dan deskripsi per hari. Matikan lewat .env bila Groq menolaknya.
                'structured_output' => filter_var(env('AI_TODO_STRUCTURED_OUTPUT', true), FILTER_VALIDATE_BOOL),
                'model' => env('GROQ_MODEL_PRIMARY', 'openai/gpt-oss-120b'),
                'fallback_model' => env('GROQ_MODEL_FALLBACK', 'openai/gpt-oss-20b'),
                'max_completion_tokens' => (int) env('AI_TODO_MAX_OUTPUT_TOKENS', 1600),
                'reasoning_effort' => 'low',
                'timeout' => (int) env('GROQ_TIMEOUT_SECONDS', 20),
                // Batas total semua percobaan (model utama dan cadangan) untuk satu permintaan Bagi dengan AI (OQ-P33).
                // Tiap percobaan dibatasi sisa waktu ini; klien mobile menunggu 25 detik.
                'total_timeout' => (int) env('AI_TODO_TOTAL_TIMEOUT_SECONDS', 20),
            ],
        ],
    ],

    // Cadangan database (TASK-031). Retensi 14 hari juga ditulis di halaman Privasi, jadi angkanya satu tempat ini (RULE-026).
    'backup' => [
        'retention_days' => 14,
        // Relatif terhadap storage_path(); non-publik dan tidak masuk repo (RULE-013).
        'path' => 'app/private/backups',
        // Preflight gagal bila cadangan terbaru lebih tua dari ini (cron harian + selisih).
        'max_age_hours' => 26,
        'timeout_seconds' => 300,
        'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),
        // Opsi tambahan, dipisah spasi. Hapus nilainya bila mysqldump di hosting tidak mengenal opsi ini.
        'mysqldump_extra' => env('BACKUP_MYSQLDUMP_EXTRA', '--no-tablespaces'),
    ],

    // Kontak bantuan krisis (OQ-3, RULE-049). Hanya yang terverifikasi dari sumber resmi.
    // Healing119.id: layanan Kemenkes, 24 jam, gratis, dilayani tenaga kesehatan terlatih
    // (FAQ Healing119.id, kesprimkom.kemkes.go.id). Verifikasi dengan menelepon sebelum go-live.
    // Tambahkan kontak Laboratorium Terapan Psikologi di sini hanya setelah dikonfirmasi tertulis (OQ-2).
    'crisis_contacts' => [
        [
            'name' => 'Healing119.id (Kementerian Kesehatan)',
            'phone' => '119 ext 8',
            'url' => 'https://www.healing119.id',
            'note' => 'Layanan konseling gratis, 24 jam.',
            'dummy' => false,
        ],
        ...($labDigits === '' ? [] : [[
            'name' => (string) env('PSYCH_LAB_HOTLINE_NAME', 'Laboratorium Terapan Psikologi'),
            'phone' => '+'.$labDigits,
            'url' => null,
            'note' => 'Kontak konsultasi psikologi.',
            'dummy' => false,
        ]]),
    ],

    // Video pengenalan di Beranda (berkas di public/). Kosong = bagian video disembunyikan.
    'landing_video' => 'videos/relaxboss-reel.mp4',
    'landing_video_poster' => 'videos/relaxboss-reel.webp',

    // Kosong sampai OQ-2 terjawab (RULE-049).
    'umb' => '',

    // Judul kartu di /asesmen, dicocokkan dengan kode instrumen (huruf besar) di nama Asesmen.
    'assessment_headlines' => [
        'GAD-7' => 'Pikiran susah berhenti khawatir',
        'PHQ-9' => 'Sedih atau hampa yang nggak pergi-pergi',
    ],

    // Klaim validasi Asesmen di halaman Publik /asesmen (RULE-049). Isi hanya yang sudah terkonfirmasi;
    // kosongkan array untuk menyembunyikan seluruh bagian.
    'assessment_validation' => [
        [
            'icon' => 'graduation-cap',
            'title' => 'Dibantu psikologi Universitas Mercu Buana',
            'text' => 'Asesmen divalidasi dengan bantuan pihak psikologi Universitas Mercu Buana.',
        ],
        [
            'icon' => 'shield-check',
            'title' => 'Divalidasi psikolog berlisensi',
            'text' => 'Asesmen juga divalidasi oleh psikolog berlisensi.',
        ],
    ],

    // Cerita di halaman Tentang (SCR-004). Klaim publik (RULE-049): isi hanya yang sudah terkonfirmasi.
    // Kosongkan sebuah bagian (atau seluruh blok) untuk menyembunyikannya.
    'about' => [
        'collaboration' => 'RelaxBoss adalah hasil kolaborasi Fakultas Psikologi dan Fakultas Ilmu Komputer Universitas Mercu Buana.',
        'award' => [
            'title' => 'Medali Emas',
            'event' => 'Pekan Inovasi Universitas Mercu Buana',
            'year' => '2025',
            'image' => 'gold-medal.webp', // di public/images/about
        ],
        // Acara yang pernah diikuti RelaxBoss (Tentang, "Jejak RelaxBoss"). Urut seperti tampil. `date` dan `place`
        // boleh null (tidak ditampilkan).
        // Media: `images` (daftar berkas di public/images/about) atau `video` + `poster` (di public/videos). Kosong = placeholder.
        // Isi hanya yang pasti benar (RULE-049). Kosongkan array untuk menyembunyikan bagian.
        'events' => [
            [
                'type' => 'Pameran karya',
                'title' => 'Open House Universitas Mercu Buana Menteng',
                'date' => null,
                'place' => 'Universitas Mercu Buana, Menteng',
                'description' => 'Pameran karya mahasiswa Fakultas Ilmu Komputer untuk calon mahasiswa dan pengunjung.',
                'role' => 'Memamerkan RelaxBoss sebagai karya Fakultas Ilmu Komputer.',
                'video' => 'open-house.mp4',
                'poster' => 'open-house.webp',
                'duration' => '00:21',
            ],
            [
                'type' => 'Expo pendidikan',
                'title' => 'Indonesia International Education & Training Expo (IIETE) 2026',
                'date' => null,
                'place' => null,
                'description' => 'Pameran pendidikan dan pelatihan, tempat Universitas Mercu Buana membuka stan.',
                'role' => 'Mengisi stan Universitas Mercu Buana sebagai proyek hasil kolaborasi Fakultas Psikologi dan Fakultas Ilmu Komputer.',
                'images' => ['iiete.webp'],
                'position' => 'object-[center_80%]',
            ],
            [
                'type' => 'Seminar',
                'title' => 'Why We Stay: Membongkar Alasan Mengapa Sulit Keluar dari Hubungan Toxic',
                'date' => '20 April 2026',
                'place' => 'Aula Gedung Rektorat Lantai 2, Universitas Mercu Buana',
                'description' => 'Seminar dalam rangka HUT ke-106 RS Soeharto Heerdjan bersama Fakultas Psikologi Universitas Mercu Buana.',
                'role' => 'Mengisi stan pameran karya.',
                'video' => 'seminar.mp4',
                'poster' => 'seminar.webp',
                'duration' => '00:29',
            ],
            [
                'type' => 'Asesmen lapangan',
                'title' => 'Asesmen Lapangan Program Studi S1 Psikologi Universitas Mercu Buana',
                'date' => '17–19 Mei 2026',
                'place' => null,
                'description' => 'Rangkaian asesmen lapangan akreditasi Program Studi S1 Psikologi.',
                'role' => 'Mengisi ruang FGD Fakultas Psikologi.',
                'images' => ['asesmen-lapangan.webp'],
            ],
        ],
    ],

    // Tim dan pihak yang berperan di halaman Tentang (SCR-004). Klaim publik (RULE-049): semua nama ada
    // izinnya (OQ-2, dikonfirmasi founder). Bukan bagan organisasi: kelompok sejajar, tanpa foto.
    // Kosongkan array untuk menyembunyikan bagian ini. Peran fitur yang tidak ada di rilis ini sengaja
    // tidak ditulis (Komunitas, Program, Todolist).
    'team' => [
        [
            'title' => 'Pembimbing dan penasihat',
            'description' => 'Mendampingi dan memantau pengembangan RelaxBoss.',
            'icon' => 'graduation-cap',
            'members' => [
                ['name' => 'Dr. Bambang Jokonowo, S.Si., M.T.I.', 'role' => 'Dekan Fakultas Ilmu Komputer dan Supervisor'],
                ['name' => 'Laila Meiliyandrie Indah Wardani, S.Psi, MA., M.Psi., Ph.D, Psikolog', 'role' => 'Dekan Fakultas Psikologi dan Ahli Klinis'],
                ['name' => 'Irma Himmatul Aliyyah, S.Psi., M.Psi., Psikolog', 'role' => 'Penasihat Metodologi'],
            ],
        ],
        [
            'title' => 'Tim pengembang',
            'description' => 'Mahasiswa Fakultas Ilmu Komputer yang membangun RelaxBoss.',
            'icon' => 'code',
            'members' => [
                ['name' => 'Arya Restu Pratama', 'role' => 'Founder dan Full-Stack'],
                ['name' => 'Rezky Budiawan', 'role' => 'Co-Founder'],
                ['name' => 'Krisna Septiawan', 'role' => 'Co-Founder'],
                ['name' => 'M. Rifqi Abdillah', 'role' => 'Co-Founder'],
                ['name' => 'Ersa Ahmad Yassin', 'role' => 'Pengembang Fitur Asesmen'],
                ['name' => 'Adika Faris M.H', 'role' => 'Pengembang (versi awal)'],
            ],
        ],
        [
            'title' => 'Tim konten',
            'description' => 'Menyiapkan konten untuk RelaxBoss.',
            'icon' => 'pen-line',
            'members' => [
                ['name' => 'Widya Indah Kamila', 'role' => 'Content Creator'],
            ],
        ],
        [
            'title' => 'Kontributor psikologi',
            'description' => 'Magang dan mahasiswa psikologi yang ikut berkontribusi.',
            'icon' => 'heart',
            'members' => [
                ['name' => 'Felicia Ivana', 'role' => 'Magang Psikologi dan Penghubung Fasilkom–Psikologi'],
                ['name' => 'Kayla Arlynthia', 'role' => 'Magang Psikologi'],
                ['name' => 'Salsabila Amanda Rahmawati', 'role' => 'Magang Psikologi'],
            ],
        ],
    ],

    // Tautan media sosial resmi RelaxBoss, tampil sebagai ikon di Footer halaman publik. Kosongkan nilai
    // untuk menyembunyikan ikonnya. Tanpa parameter pelacakan (mis. `?dlrf=`): hanya alamat profil.
    'social' => [
        'instagram' => 'https://www.instagram.com/relaxboss_id',
    ],

    // Eksportir data AI (FR-030, RULE-072). Fitur AI baru = satu kelas AiDataExporter + satu baris di sini.
    'exporters' => [
        \App\Services\Export\ChatExporter::class,
        \App\Services\Export\AssessmentExporter::class,
    ],
];