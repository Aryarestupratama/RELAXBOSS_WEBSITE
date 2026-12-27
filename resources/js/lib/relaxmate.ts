export type SuggestionKind = 'escalate_crisis' | 'recommend_professional' | 'recommend_support';

export type ChatSuggestion = {
  type: SuggestionKind;
  priority: number;
  dismissible: boolean;
};

export type ChatMessage = {
  /** Angka dari server; string `tmp-...` untuk pesan yang baru dikirim dan belum dijawab. */
  id: number | string;
  role: 'user' | 'assistant';
  content: string;
  time: string;
  is_crisis: boolean;
  suggestion: ChatSuggestion | null;
  pending?: boolean;
};

export type SendResponse = {
  user_message: ChatMessage;
  assistant_message: ChatMessage;
  has_crisis: boolean;
  remaining_today: number;
};

/** Bank teks Design (SCR-017). */
export const RELAXMATE_NOTE = 'RelaxMate itu AI, bukan psikolog.';
export const RELAXMATE_GREETING = 'Halo! Aku RelaxMate, kamu bisa panggil aku Mates.';
export const RELAXMATE_NEW = 'Mulai bercerita kapan pun kamu siap.';
export const RELAXMATE_EMPTY = 'Belum ada percakapan. Mulai bercerita kapan pun kamu siap.';
export const RELAXMATE_TYPING = 'RelaxMate sedang menulis...';
export const RELAXMATE_UNANSWERED = 'Pesan terakhirmu belum dibalas. Pesanmu tetap tersimpan.';
export const RELAXMATE_CONSENT_NEEDED = 'Kamu perlu menyetujui penggunaan AI dulu sebelum bercerita.';
export const RELAXMATE_DAILY_LIMIT =
  'Kamu sudah mencapai batas percakapan hari ini. Besok kamu bisa lanjut bercerita. Kalau kamu butuh bantuan sekarang, lihat halaman Konsultasi Profesional.';

export const SUGGESTION_TEXT: Record<SuggestionKind, string> = {
  escalate_crisis:
    'Kamu tidak sendirian. Kontak bantuan ada di bagian atas halaman ini, dan kamu bisa membuka halaman Konsultasi Profesional.',
  recommend_professional:
    'Kalau terasa berat atau sudah berlangsung lama, bicara dengan psikolog atau tenaga profesional bisa sangat membantu.',
  recommend_support:
    'Kamu bisa mencatat perasaanmu di Mood Tracker atau mengerjakan Asesmen untuk mengenali kondisimu.',
};

/** Jeda minimal (ms) sebelum balasan tampil, agar animasi berpikir terlihat walau AI membalas cepat. */
export const RELAXMATE_THINK_MS = 2800;

/** Draf dari Dashboard yang diisikan ke kolom pesan Percakapan baru (tidak dikirim otomatis). */
export const CHAT_DRAFT_KEY = 'relaxmate-draft';
/** Penanda bahwa draf dari halaman awal RelaxMate langsung dikirim. */
export const CHAT_SEND_KEY = 'relaxmate-send';
