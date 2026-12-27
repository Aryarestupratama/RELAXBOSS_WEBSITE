import { useEffect, useRef, type ReactNode, useLayoutEffect } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import Logo from '@/Components/shared/Logo';
import Toaster from '@/Components/shared/Toaster';
import { Badge } from '@/Components/ui/badge';
import { initMotion } from '@/lib/motion';

const NAV_ITEMS = [
  { label: 'Ringkasan', href: '/admin' },
  { label: 'Asesmen', href: '/admin/asesmen' },
  { label: 'Artikel', href: '/admin/artikel' },
  { label: 'Info', href: '/admin/pengumuman' },
  { label: 'Pengguna', href: '/admin/pengguna' },
  { label: 'Monitoring', href: '/admin/monitoring' },
];

const NAV_LINK =
  'inline-flex min-h-9 items-center rounded-full px-3 text-sm font-medium whitespace-nowrap text-text-secondary transition-colors hover:text-nav-hover aria-[current=page]:bg-soft-lavender aria-[current=page]:px-4 aria-[current=page]:font-bold aria-[current=page]:text-text';

const MENU_LINK = 'flex min-h-11 w-full items-center rounded-lg px-3 text-left text-sm text-text hover:bg-surface-alt';

/** Menu akun di balik inisial. Tertutup lewat Esc atau ketukan di luar. */
function AdminMenu({ initial }: { initial: string }) {
  const ref = useRef<HTMLDetailsElement>(null);

  useEffect(() => {
    const close = (event: Event) => {
      const menu = ref.current;
      if (!menu?.open) return;
      if (event instanceof KeyboardEvent) {
        if (event.key === 'Escape') {
          menu.open = false;
          menu.querySelector('summary')?.focus();
        }
      } else if (!menu.contains(event.target as Node)) {
        menu.open = false;
      }
    };
    document.addEventListener('keydown', close);
    document.addEventListener('click', close);
    return () => {
      document.removeEventListener('keydown', close);
      document.removeEventListener('click', close);
    };
  }, []);

  return (
    <details ref={ref} className="relative">
      <summary aria-label="Menu akun" className="grid size-11 cursor-pointer list-none place-items-center [&::-webkit-details-marker]:hidden">
        <span className="grid size-8 place-items-center rounded-full bg-soft-lavender text-sm font-bold text-text">{initial}</span>
      </summary>
      <div className="absolute top-12 right-0 z-50 w-44 rounded-xl border border-border bg-card p-2 shadow-popover">
        <Link href="/app/akun" className={MENU_LINK}>Akun</Link>
        <button type="button" onClick={() => router.post('/keluar')} className={`${MENU_LINK} text-text-secondary`}>
          Keluar
        </button>
      </div>
    </details>
  );
}

type AdminShellProps = {
  title: string;
  /** Halaman mengatur gerak masuknya sendiri lewat penanda data-load; bila tidak, seluruh konten masuk sekaligus. */
  staggered?: boolean;
  children: ReactNode;
};

function isActive(currentUrl: string, href: string): boolean {
  const path = currentUrl.split('?')[0];
  return href === '/admin' ? path === href : path === href || path.startsWith(`${href}/`);
}

/**
 * Kerangka area admin (SCR-019 dst.). Bukan pengganti pemeriksaan server: middleware `admin` menjaga route.
 * Bar atas di semua layar; menu di tengah (>= 1024px) atau baris gulir di bawahnya (layar lebih sempit).
 */
export default function AdminShell({ title, staggered = false, children }: AdminShellProps) {
  const { url, props } = usePage();
  const initial = (props as { auth?: { initial: string } | null }).auth?.initial ?? '';
  const tabs = useRef<HTMLUListElement>(null);

  useLayoutEffect(() => {
    initMotion();
  }, [url]);

  // Di layar sempit, tab aktif digeser ke tengah agar tidak tersembunyi di luar layar.
  useEffect(() => {
    const list = tabs.current;
    const active = list?.querySelector<HTMLElement>('[aria-current="page"]');
    if (list && active) list.scrollLeft = active.offsetLeft - (list.clientWidth - active.offsetWidth) / 2;
  }, [url]);

  const links = NAV_ITEMS.map(({ label, href }) => (
    <li key={href}>
      <Link href={href} aria-current={isActive(url, href) ? 'page' : undefined} className={NAV_LINK}>
        {label}
      </Link>
    </li>
  ));

  return (
    <>
      <Head title={`${title} | Admin RelaxBoss`} />
      <Toaster />
      <div className="min-h-screen bg-background">
        <a
          href="#konten"
          className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-card focus:px-4 focus:py-2 focus:shadow-popover"
        >
          Lewati ke konten
        </a>

        <header className="relative z-40 border-b border-border bg-card lg:sticky lg:top-0">
          <div className="flex h-16 items-center justify-between gap-2 px-4 lg:grid lg:grid-cols-[1fr_auto_1fr] lg:px-6">
            <div className="flex min-w-0 items-center gap-2 justify-self-start">
              <span className="contents max-[389px]:[&_img+span]:sr-only">
                <Logo />
              </span>
              <Badge>Admin</Badge>
            </div>
            <nav aria-label="Navigasi admin" className="hidden lg:block">
              <ul className="flex items-center gap-1">{links}</ul>
            </nav>
            <div className="flex items-center gap-1 justify-self-end md:gap-3">
              <Link href="/dashboard" className="inline-flex min-h-11 items-center text-xs font-medium whitespace-nowrap text-primary hover:text-nav-hover md:text-sm">
                Kembali ke aplikasi
              </Link>
              <AdminMenu initial={initial} />
            </div>
          </div>
        </header>

        <nav aria-label="Navigasi admin" className="border-b border-border bg-card lg:hidden">
          <ul ref={tabs} className="relative flex gap-1 overflow-x-auto px-4 py-1.5">{links}</ul>
        </nav>

        <main id="konten" className="mx-auto w-full max-w-[75rem] px-4 py-6 md:px-6 md:py-8">
          <div data-load={staggered ? undefined : ''}>{children}</div>
        </main>
      </div>
    </>
  );
}
