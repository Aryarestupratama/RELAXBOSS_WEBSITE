/** Tipe dan konstanta Mood Tracker (SCR-016). Label mengikuti Design.md dan enum `MoodLevel`. */

export type MoodValue = 1 | 2 | 3 | 4 | 5;
export type ArousalValue = 'energized' | 'tired';

export const MOOD_LABELS: Record<MoodValue, string> = {
  1: 'Sangat sedih',
  2: 'Sedih',
  3: 'Biasa',
  4: 'Senang',
  5: 'Luar biasa',
};

/** Label pada pilihan mood (Mood Tracker dan Ruang tulis), sama dengan Dashboard. */
export const MOOD_CHOICE_LABELS: Record<MoodValue, string> = {
  1: 'Berat banget',
  2: 'Lagi sedih',
  3: 'Biasa aja',
  4: 'Cukup baik',
  5: 'Senang',
};

export const AROUSAL_LABELS: Record<ArousalValue, string> = {
  energized: 'Bertenaga',
  tired: 'Lelah',
};

export type MoodEntryItem = {
  id: number;
  /** Jam WIB, "HH:mm". */
  time: string;
  /** Menit sejak 00:00 WIB (0 sampai 1439), untuk posisi di grafik hari. */
  minutes: number;
  mood: number;
  mood_label: string;
  arousal: string | null;
  arousal_label: string | null;
  note: string | null;
};

/** Satu catatan buku harian (bentuk sama dengan API-M020; `MoodJournal::entry` di server). */
export type JournalEntryData = {
  id: number;
  mood: MoodValue;
  mood_label: string;
  arousal_input: ArousalValue | null;
  arousal_label: string | null;
  note: string;
  /** Tanggal WIB `Y-m-d`. */
  entry_date: string;
  /** ISO UTC. */
  logged_at: string;
  /** Disimpan ulang lebih dari 2 detik setelah dibuat. */
  edited: boolean;
};

export type MoodDay = {
  /** Tanggal WIB, "Y-m-d". */
  date: string;
  /** Mis. "5 Okt". */
  label: string;
  is_today: boolean;
  /** Rata-rata hari itu; null bila tidak ada entri (celah, bukan nol). */
  average: number | null;
  entries: MoodEntryItem[];
};

/** Rata-rata ditampilkan dengan koma desimal Indonesia, mis. 3,5. */
export function formatAverage(value: number): string {
  return String(Math.round(value * 10) / 10).replace('.', ',');
}

/** Tingkat mood bulat (1 sampai 5) dari rata-rata sebuah hari, untuk memilih gambar dan warna. */
export function moodLevel(average: number): MoodValue {
  return Math.min(5, Math.max(1, Math.round(average))) as MoodValue;
}

/** Gambar blob untuk satu tingkat mood. */
export function moodImage(level: number): string {
  return `/images/mood/mood-${level >= 1 && level <= 5 ? level : 3}.webp`;
}

/** Nama hari singkat (Sen, Sel, Rab, ...) dari tanggal WIB "Y-m-d". */
export function weekdayShort(date: string): string {
  return new Intl.DateTimeFormat('id-ID', { weekday: 'short', timeZone: 'Asia/Jakarta' })
    .format(new Date(`${date}T12:00:00+07:00`))
    .replace('.', '');
}
