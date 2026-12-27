import { useState } from 'react';
import { Link } from '@inertiajs/react';
import { X } from 'lucide-react';
import { ANNOUNCEMENT_PROSE_CLASS, type ActionNotification, type NotificationItem } from '@/lib/notification';
import { cn } from '@/lib/utils';

type NotificationListProps = {
  items: NotificationItem[];
  /** Kunci pengumuman yang belum dibaca saat daftar dibuka. */
  freshKeys: Set<string>;
  onDismiss: (item: ActionNotification) => void;
  /** Dipanggil saat tautan diketuk, agar panel bisa ditutup. */
  onNavigate?: () => void;
};

const ROW = 'block min-h-11 w-full text-left';
const TIME = 'mt-0.5 block text-xs text-text-secondary';

/** Daftar notifikasi (CMP-045 dan SCR-027): satu baris per notifikasi, titik untuk yang belum dibaca. */
export default function NotificationList({ items, freshKeys, onDismiss, onNavigate }: NotificationListProps) {
  const [openKey, setOpenKey] = useState<string | null>(null);

  /** Baris menyusut dulu; bila server menolak, baris dikembalikan. */
  const dismiss = (row: HTMLElement | null, item: ActionNotification) => {
    if (!row || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      onDismiss(item);
      return;
    }
    row.style.overflow = 'hidden';
    const shrink = row.animate(
      [{ height: `${row.offsetHeight}px`, opacity: 1 }, { height: '0px', opacity: 0, paddingBlock: '0px' }],
      { duration: 250, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'forwards' },
    );
    shrink.onfinish = () => {
      onDismiss(item);
      window.setTimeout(() => row.isConnected && shrink.cancel(), 3000);
    };
  };

  if (items.length === 0) {
    return (
      <div className="flex flex-1 flex-col items-center justify-center px-5 py-10 text-center">
        <img src="/images/mood/blob-tidur.webp" width={512} height={496} alt="" className="h-auto w-14" />
        <p className="mt-5 text-base text-text-secondary md:text-sm">Belum ada yang perlu dibaca.</p>
        <Link
          href="/app/akun#judul-notifikasi"
          onClick={onNavigate}
          className="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-text underline underline-offset-4 hover:text-nav-hover"
        >
          Atur notifikasi
        </Link>
      </div>
    );
  }

  return (
    <ul className="divide-y divide-border">
      {items.map((item) => {
        const announcement = item.kind === 'announcement';
        const unread = announcement ? freshKeys.has(item.key) : item.kind === 'mood_reminder';
        const title = cn('block text-base leading-snug text-text md:text-sm', unread && 'font-semibold');

        return (
          <li key={item.key} className="flex items-start gap-3 px-5 py-4">
            <span aria-hidden="true" className={cn('mt-2 size-2 shrink-0 rounded-full', unread && 'bg-primary')} />
            <div className="min-w-0 flex-1">
              {unread ? <span className="sr-only">Belum dibaca: </span> : null}
              {item.kind === 'announcement' ? (
                <>
                  <button
                    type="button"
                    aria-expanded={openKey === item.key}
                    onClick={() => setOpenKey(openKey === item.key ? null : item.key)}
                    className={ROW}
                  >
                    <span className={title}>{item.title}</span>
                    {item.date_label ? <span className={TIME}>{item.date_label}</span> : null}
                  </button>
                  {openKey === item.key ? (
                    <div className={cn(ANNOUNCEMENT_PROSE_CLASS, 'mt-3')} dangerouslySetInnerHTML={{ __html: item.html }} />
                  ) : null}
                </>
              ) : item.native ? (
                <a href={item.href} onClick={onNavigate} className={ROW}>
                  <span className={title}>{item.text}</span>
                </a>
              ) : (
                <Link href={item.href} onClick={onNavigate} className={ROW}>
                  <span className={title}>{item.text}</span>
                </Link>
              )}
            </div>
            {item.kind !== 'announcement' && item.dismissible ? (
              <button
                type="button"
                aria-label={`Tutup: ${item.text}`}
                onClick={(event) => dismiss(event.currentTarget.closest('li'), item)}
                className="-mt-2.5 -mr-3 grid size-11 shrink-0 place-items-center rounded-full text-text-secondary hover:text-nav-hover"
              >
                <X className="size-4" aria-hidden="true" />
              </button>
            ) : null}
          </li>
        );
      })}
    </ul>
  );
}
