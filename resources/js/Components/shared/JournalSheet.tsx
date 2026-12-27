import type { JournalEntryData } from '@/lib/mood';
import { MOOD_CHOICE_LABELS, moodImage } from '@/lib/mood';
import { writingStamp } from '@/lib/writing';

/**
 * CMP-050. Satu catatan untuk dibaca: kepala (blob mood, tanggal, jam WIB, tenaga, tanda "diedit") dan isi catatan dalam
 * tulisan tangan di atas garis buku, sama dengan kertas Ruang tulis (CMP-048). Catatan panjang digulir di dalam kertas
 * (dapat difokus dengan keyboard). Isi tidak dapat diubah di sini; ubah lewat Ruang tulis.
 */
export default function JournalSheet({ entry }: { entry: JournalEntryData }) {
  const stamp = writingStamp(new Date(entry.logged_at));
  const detail = [MOOD_CHOICE_LABELS[entry.mood], entry.arousal_label, entry.edited ? 'diedit' : null]
    .filter(Boolean)
    .join(' · ');

  return (
    <article aria-label={`Catatan ${stamp.date}`}>
      <header className="flex items-center gap-3">
        <img src={moodImage(entry.mood)} width={360} height={360} alt="" className="size-9 shrink-0 object-contain" />
        <div className="min-w-0">
          <h1 className="text-sm font-bold text-text md:text-base">
            {stamp.date} · {stamp.time} WIB
          </h1>
          <p className="text-xs text-text-secondary">{detail}</p>
        </div>
      </header>
      <div className="reading-paper mt-5 rounded-2xl border-[1.5px] border-border px-3 pt-3 pb-4 md:px-7">
        <div
          tabIndex={0}
          role="region"
          aria-label="Isi catatan"
          className="reading-text max-h-[65dvh] min-h-[32.5rem]! overflow-y-auto rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
        >
          {entry.note}
        </div>
      </div>
    </article>
  );
}
