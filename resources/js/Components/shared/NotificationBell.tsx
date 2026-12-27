import { useRef, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { Bell, X } from 'lucide-react';
import NotificationList from '@/Components/shared/NotificationList';
import type { ActionNotification, NotificationItem, SharedNotificationProps } from '@/lib/notification';
import { cn } from '@/lib/utils';

const TRIGGER =
  'inline-flex size-11 items-center justify-center rounded-full text-primary transition-colors hover:text-nav-hover';

/** POST tanpa pindah halaman. Server menjawab dengan redirect, yang sengaja tidak diikuti. */
async function post(url: string, body: object): Promise<void> {
  const token = decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
  const response = await fetch(url, {
    method: 'POST',
    redirect: 'manual',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-XSRF-TOKEN': token,
    },
    body: JSON.stringify(body),
  });
  if (response.type !== 'opaqueredirect' && !response.ok) {
    throw new Error(String(response.status));
  }
}

/**
 * CMP-045. Lonceng yang membuka panel notifikasi: popover di >= 768px, layar penuh di HP.
 * Isi diambil dari halaman Notifikasi (SCR-027) hanya saat dibuka, sebagai JSON Inertia, tanpa pindah halaman.
 */
export default function NotificationBell({ active }: { active: boolean }) {
  const { props, version } = usePage<SharedNotificationProps>();
  const shared = props.notifications?.unread ?? 0;
  const ref = useRef<HTMLDialogElement>(null);
  const [items, setItems] = useState<NotificationItem[] | null>(null);
  const [freshKeys, setFreshKeys] = useState(() => new Set<string>());
  const [error, setError] = useState('');
  // Hitungan setelah ditandai dibaca; berlaku sampai server mengirim angka lain.
  const [override, setOverride] = useState<{ from: number; value: number } | null>(null);

  const unread = override?.from === shared ? override.value : shared;
  const label = unread > 0 ? `Notifikasi, ${unread} belum dibaca` : 'Notifikasi';

  const load = async () => {
    setError('');
    try {
      const response = await fetch('/app/notifikasi', {
        headers: {
          'X-Inertia': 'true',
          'X-Inertia-Version': version ?? '',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });
      if (!response.ok) {
        throw new Error(String(response.status));
      }
      const next: NotificationItem[] = (await response.json()).props.items;
      const fresh = new Set(next.filter((item) => item.kind === 'announcement' && item.unread).map((item) => item.key));
      setItems(next);
      setFreshKeys(fresh);
      if (fresh.size > 0) {
        await post('/app/notifikasi/dibaca', {}).then(
          () => setOverride({ from: shared, value: next.filter((item) => item.kind === 'mood_reminder').length }),
          () => undefined, // Gagal menandai: angka tetap, dicoba lagi saat dibuka berikutnya.
        );
      }
    } catch {
      setError('Notifikasi belum bisa dimuat.');
    }
  };

  const open = () => {
    ref.current?.showModal();
    void load();
  };
  const close = () => ref.current?.close();

  const dismiss = (item: ActionNotification) => {
    setError('');
    post('/app/notifikasi/tutup', { kind: item.kind }).then(
      () => setItems((current) => current?.filter((other) => other.key !== item.key) ?? null),
      () => setError('Belum bisa menutup notifikasi ini.'),
    );
  };

  const icon = (
    <span className="relative inline-flex">
      <Bell className="size-5" aria-hidden="true" />
      {unread > 0 ? (
        <span aria-hidden="true" className="absolute -top-0.5 -right-0.5 size-2 rounded-full bg-primary ring-2 ring-card" />
      ) : null}
    </span>
  );

  // Di halaman Notifikasi daftarnya sudah tampil, jadi panel tidak diperlukan.
  if (active) {
    return (
      <Link href="/app/notifikasi" aria-label={label} aria-current="page" className={cn(TRIGGER, 'bg-soft-lavender')}>
        {icon}
      </Link>
    );
  }

  return (
    <>
      <button
        type="button"
        aria-label={label}
        aria-haspopup="dialog"
        onClick={open}
        className={cn(TRIGGER, 'has-[+dialog[open]]:bg-soft-lavender')}
      >
        {icon}
      </button>
      <dialog
        ref={ref}
        data-anim="panel"
        aria-labelledby="panel-notifikasi"
        // Ketukan di latar (di luar isi panel) menutup.
        onClick={(event) => event.target === event.currentTarget && close()}
        className="fixed inset-0 m-0 h-dvh max-h-none w-full max-w-none overflow-hidden bg-card p-0 text-text backdrop:bg-transparent open:flex md:top-18.5 md:right-8 md:bottom-auto md:left-auto md:h-auto md:max-h-[calc(100dvh-6rem)] md:w-95 md:rounded-2xl md:border md:border-border md:shadow-popover"
      >
        <div className="flex min-h-0 w-full flex-col">
          <div className="flex h-16 shrink-0 items-center justify-between border-b border-border px-5 md:h-15">
            <h2 id="panel-notifikasi" tabIndex={-1} autoFocus className="text-h3 font-bold outline-none">
              Notifikasi
            </h2>
            <button
              type="button"
              aria-label="Tutup notifikasi"
              onClick={close}
              className="-mr-2.5 grid size-11 place-items-center rounded-full md:sr-only md:focus-visible:not-sr-only"
            >
              <X className="size-5" aria-hidden="true" />
            </button>
          </div>
          <div className="flex min-h-0 flex-1 flex-col overflow-y-auto">
            {error ? (
              <div role="alert" className="flex items-center justify-between gap-3 px-5 py-3 text-sm text-text-secondary">
                {error}
                <button type="button" onClick={() => void load()} className="min-h-11 font-semibold text-text underline underline-offset-4">
                  Muat ulang
                </button>
              </div>
            ) : null}
            {items ? (
              <NotificationList items={items} freshKeys={freshKeys} onDismiss={dismiss} onNavigate={close} />
            ) : error ? null : (
              <p role="status" className="px-5 py-10 text-center text-sm text-text-secondary">
                Memuat…
              </p>
            )}
          </div>
        </div>
      </dialog>
    </>
  );
}
