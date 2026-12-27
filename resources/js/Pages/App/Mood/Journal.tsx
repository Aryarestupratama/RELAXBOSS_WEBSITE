import { useCallback, useEffect, useRef, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import AppShell from '@/Layouts/AppShell';
import JournalSheet from '@/Components/shared/JournalSheet';
import ConfirmLeaveDialog from '@/Components/shared/ConfirmLeaveDialog';
import { MOOD_CHOICE_LABELS, moodImage, type JournalEntryData } from '@/lib/mood';
import { monthLabel } from '@/lib/writing';

type JournalProps = {
  entries: JournalEntryData[];
  next_before: number | null;
};

const shortDate = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', timeZone: 'UTC' });
const TOP_LINK = 'inline-flex min-h-11 items-center gap-2 text-sm font-medium text-text-secondary hover:text-nav-hover';
const PILL = 'inline-flex min-h-11 items-center justify-center rounded-full bg-primary px-5 text-sm font-semibold text-on-primary hover:bg-nav-hover md:px-6';

/** SCR-030. Buku harian: daftar catatan per bulan, terbaru dulu; satu catatan dibuka untuk dibaca, diubah, atau dihapus. */
export default function Journal({ entries: firstPage, next_before }: JournalProps) {
  const [entries, setEntries] = useState(firstPage);
  const [nextBefore, setNextBefore] = useState(next_before);
  const [openId, setOpenId] = useState<number | null>(null);
  const [loadingMore, setLoadingMore] = useState(false);
  const [confirmDelete, setConfirmDelete] = useState(false);
  const loading = useRef(false);

  const entry = entries.find((item) => item.id === openId);

  useEffect(() => {
    window.scrollTo(0, 0);
  }, [openId]);

  const loadMore = useCallback(() => {
    if (nextBefore === null || loading.current) {
      return;
    }
    loading.current = true;
    setLoadingMore(true);
    router.get(
      '/app/mood/buku',
      { before: nextBefore },
      {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['entries', 'next_before'],
        onSuccess: (page) => {
          const props = page.props as unknown as JournalProps;
          setEntries((current) => [...current, ...props.entries]);
          setNextBefore(props.next_before);
        },
        onFinish: () => {
          loading.current = false;
          setLoadingMore(false);
        },
      },
    );
  }, [nextBefore]);

  const remove = () => {
    if (!entry) {
      return;
    }
    const id = entry.id;
    setConfirmDelete(false);
    router.delete(`/app/mood/${id}`, {
      preserveState: true,
      preserveScroll: true,
      onSuccess: () => {
        setEntries((current) => current.filter((item) => item.id !== id));
        setOpenId(null);
      },
    });
  };

  // Server sudah mengurutkan dari yang terbaru, jadi urutan bulan ikut terjaga.
  const months = new Map<string, JournalEntryData[]>();
  entries.forEach((item) => {
    const month = monthLabel(item.entry_date);
    months.set(month, [...(months.get(month) ?? []), item]);
  });

  return (
    <AppShell title="Buku harian" staggered>
      <div className="mx-auto w-full max-w-[42rem] md:pt-2">
        {entry ? (
          <>
            <div className="mb-4 flex items-center justify-between gap-3">
              <button type="button" onClick={() => setOpenId(null)} className={TOP_LINK}>
                <ChevronLeft className="size-4" aria-hidden="true" />
                Buku harian
              </button>
              <div className="flex items-center gap-5">
                <Link href={`/app/mood/${entry.id}/ubah`} className={`${TOP_LINK} text-text`}>
                  Ubah
                </Link>
                <button type="button" onClick={() => setConfirmDelete(true)} className={TOP_LINK}>
                  Hapus
                </button>
              </div>
            </div>
            <JournalSheet entry={entry} />
          </>
        ) : (
          <>
            <Link href="/app/mood" className={TOP_LINK}>
              <ChevronLeft className="size-4" aria-hidden="true" />
              Mood Tracker
            </Link>
            <div className="mt-3 flex items-center justify-between gap-3 md:mt-5">
              <h1 className="text-[2.125rem] leading-tight font-extrabold tracking-tight text-text md:text-[2.875rem]">
                Buku harian
              </h1>
              <Link href="/app/mood/tulis" className={PILL}>
                Tulis baru
              </Link>
            </div>

            {entries.length === 0 && nextBefore === null ? (
              <div data-load className="mt-36 flex flex-col items-center text-center md:mt-56">
                <img src="/images/mood/blob-buku.webp" width={512} height={496} alt="" className="h-auto w-24" />
                <h2 className="mt-6 text-2xl font-bold text-text">Halaman pertamanya masih kosong.</h2>
                <p className="mt-2 text-text-secondary">Tulis kapan pun kamu siap.</p>
                <Link href="/app/mood/tulis" className={`${PILL} mt-7 min-h-12 px-8`}>
                  Mulai menulis
                </Link>
              </div>
            ) : (
              Array.from(months, ([month, items]) => (
                <section key={month} data-load className="mt-8 md:mt-12">
                  <h2 className="border-b border-border pb-3 text-sm font-bold text-text-secondary">{month}</h2>
                  <ul>
                    {items.map((item) => (
                      <li key={item.id}>
                        <button
                          type="button"
                          onClick={() => setOpenId(item.id)}
                          className="-mx-3 flex w-[calc(100%+1.5rem)] cursor-pointer items-center gap-4 rounded-3xl border-b border-border px-3 py-5 text-left transition-colors hover:bg-surface-alt md:gap-5"
                        >
                          <span className="w-11 shrink-0 text-xs text-text-secondary md:w-16 md:text-sm">
                            {shortDate.format(new Date(`${item.entry_date}T00:00:00Z`))}
                          </span>
                          <img
                            src={moodImage(item.mood)}
                            width={360}
                            height={360}
                            alt={MOOD_CHOICE_LABELS[item.mood]}
                            className="size-7 shrink-0 object-contain"
                          />
                          <span className="line-clamp-2 min-w-0 flex-1 font-[Patrick_Hand] text-xl break-words text-text md:line-clamp-1">
                            {item.note?.trim().split('\n')[0]}
                          </span>
                          <ChevronRight className="size-4 shrink-0 text-text-secondary" aria-hidden="true" />
                        </button>
                      </li>
                    ))}
                  </ul>
                </section>
              ))
            )}

            {nextBefore !== null ? (
              <button type="button" onClick={loadMore} disabled={loadingMore} className={`${TOP_LINK} mt-4 underline underline-offset-4`}>
                {loadingMore ? 'Memuat...' : 'Muat catatan lebih lama'}
              </button>
            ) : null}
          </>
        )}
      </div>

      <ConfirmLeaveDialog
        open={confirmDelete}
        title="Hapus catatan ini?"
        description="Catatan beserta perasaan yang tercatat bersamanya akan dihapus dan tidak bisa dikembalikan."
        stayLabel="Batal"
        leaveLabel="Hapus"
        onStay={() => setConfirmDelete(false)}
        onLeave={remove}
      />
    </AppShell>
  );
}
