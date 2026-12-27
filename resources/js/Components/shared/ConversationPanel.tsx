import { useRef } from 'react';
import { Link } from '@inertiajs/react';
import { History, LoaderCircle, X } from 'lucide-react';
import { RELAXMATE_EMPTY } from '@/lib/relaxmate';

export type ConversationItem = {
  id: string;
  label: string;
  total_turns: number;
};

type ConversationPanelProps = {
  conversations: ConversationItem[];
  /** Percakapan yang sedang dibuka (halaman Percakapan); kosong di halaman awal. */
  activeId?: string;
  prevUrl: string | null;
  nextUrl: string | null;
  starting: boolean;
  onStart: () => void;
};

/** Paginasi hanya memuat ulang daftar, jadi laci tetap terbuka dan pesan tidak ikut dimuat. */
const PAGER_PROPS = { only: ['conversations', 'prev_page_url', 'next_page_url'], preserveState: true, preserveScroll: true };

/**
 * Tombol "Riwayat percakapan" dan laci "Percakapanmu" di kiri: daftar (tanggal dan jam, tanpa judul), paginasi, dan tombol
 * mulai. Memakai <dialog> bawaan browser: fokus terkunci, Esc menutup, ketukan di luar laci menutup.
 */
export default function ConversationPanel({ conversations, activeId, prevUrl, nextUrl, starting, onStart }: ConversationPanelProps) {
  const ref = useRef<HTMLDialogElement>(null);
  const close = () => ref.current?.close();

  return (
    <>
      <button
        type="button"
        onClick={() => ref.current?.showModal()}
        className="inline-flex min-h-11 items-center gap-2 text-left text-sm font-medium text-text hover:text-nav-hover md:text-sm"
      >
        <History className="size-4" aria-hidden="true" />
        Riwayat percakapan
      </button>

      <dialog
        data-anim="drawer"
        ref={ref}
        aria-labelledby="daftar-percakapan"
        onClick={(event) => event.target === event.currentTarget && close()}
        className="fixed inset-y-0 left-0 m-0 h-dvh max-h-none w-[min(20rem,85vw)] flex-col bg-card p-0 text-text shadow-popover backdrop:bg-text/15 open:flex"
      >
        <div className="flex h-18 shrink-0 items-center justify-between gap-3 border-b border-border px-6">
          <h2 id="daftar-percakapan" className="text-h3 font-bold">
            Percakapanmu
          </h2>
          <button type="button" onClick={close} aria-label="Tutup" className="-mr-2 grid size-11 place-items-center rounded-full hover:bg-surface-alt">
            <X className="size-4" aria-hidden="true" />
          </button>
        </div>

        <div className="min-h-0 flex-1 overflow-y-auto px-6 py-3">
          {conversations.length === 0 ? (
            <p className="py-3 text-sm text-text-secondary">{RELAXMATE_EMPTY}</p>
          ) : (
            <ul className="divide-y divide-border">
              {conversations.map((conversation) => (
                <li key={conversation.id}>
                  <Link
                    href={`/app/relaxmate/${conversation.id}`}
                    onClick={close}
                    aria-current={conversation.id === activeId ? 'page' : undefined}
                    className="block truncate py-4 text-sm text-text-secondary hover:text-nav-hover aria-[current=page]:font-bold aria-[current=page]:text-text"
                  >
                    {conversation.label}
                  </Link>
                </li>
              ))}
            </ul>
          )}

          {prevUrl || nextUrl ? (
            <nav aria-label="Halaman daftar percakapan" className="flex justify-between gap-3 pt-3 text-sm font-medium">
              {prevUrl ? (
                <Link href={prevUrl} {...PAGER_PROPS} className="inline-flex min-h-11 items-center underline underline-offset-4">
                  Sebelumnya
                </Link>
              ) : (
                <span />
              )}
              {nextUrl ? (
                <Link href={nextUrl} {...PAGER_PROPS} className="inline-flex min-h-11 items-center underline underline-offset-4">
                  Berikutnya
                </Link>
              ) : null}
            </nav>
          ) : null}
        </div>

        <div className="shrink-0 border-t border-border p-6">
          <button
            type="button"
            disabled={starting}
            onClick={() => {
              close();
              onStart();
            }}
            className="flex min-h-11 w-full items-center justify-center gap-2 rounded-full bg-primary text-sm font-semibold text-on-primary hover:bg-nav-hover disabled:opacity-60"
          >
            {starting ? <LoaderCircle className="size-4 motion-safe:animate-spin" aria-hidden="true" /> : null}
            {starting ? 'Memproses...' : 'Percakapan baru'}
          </button>
        </div>
      </dialog>
    </>
  );
}
