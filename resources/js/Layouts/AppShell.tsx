import { useEffect, useRef, type ReactNode } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import NotificationBell from '@/Components/shared/NotificationBell';
import Toaster from '@/Components/shared/Toaster';
import { initMotion } from '@/lib/motion';

const NAV_ITEMS = [
  { label: 'Beranda', href: '/dashboard' },
  { label: 'Mood', href: '/app/mood' },
  { label: 'RelaxMate', href: '/app/relaxmate' },
  { label: 'Asesmen', href: '/app/asesmen' },
];

type AppShellProps = {
  title: string;
  /** Konten lebih lebar (Dashboard). Halaman lain tetap sempit agar enak dibaca. */
  wide?: boolean;
  /** Halaman mengatur gerak masuknya sendiri lewat penanda data-load; bila tidak, seluruh konten masuk sekaligus. */
  staggered?: boolean;
  /**
   * Halaman setinggi layar tanpa gulir halaman (RelaxMate Percakapan): konten mengisi sisa tinggi dan yang
   * boleh digulir hanya panel di dalamnya. Bila layar lebih pendek dari 36rem, halaman tetap bisa digulir.
   * Akar `relative` wajib: tanpa itu elemen `sr-only` (absolut) di tiap ChatBubble lolos dari `overflow-hidden`
   * dan memanjangkan dokumen sehingga halaman bisa digulir pada percakapan panjang.
   */
  fill?: boolean;
  /** Di HP, bar navigasi bawah disembunyikan karena halaman memakai tempatnya (bar simpan Ruang tulis). */
  hideBottomNav?: boolean;
  /** Latar bergradasi ungu muda (obrolan RelaxMate). */
  tint?: boolean;
  children: ReactNode;
};

function isActive(currentUrl: string, href: string): boolean {
  // Hasil dan riwayat asesmen (/app/riwayat) termasuk menu Asesmen.
  const path = currentUrl.split('?')[0].replace(/^\/app\/riwayat/, '/app/asesmen');
  return path === href || path.startsWith(`${href}/`);
}

const NAV_LINK =
  'inline-flex min-h-9 items-center rounded-full px-3 text-sm font-medium text-text-secondary transition-colors hover:text-nav-hover aria-[current=page]:bg-soft-lavender aria-[current=page]:font-semibold aria-[current=page]:text-text md:px-4';

const MENU_LINK = 'flex min-h-11 w-full items-center rounded-lg px-3 text-left text-sm text-text hover:bg-surface-alt';

/** Menu akun di balik inisial. Tertutup lewat Esc, ketukan di luar, atau pindah halaman. */
function AccountMenu({ initial, isAdmin, active }: { initial: string; isAdmin: boolean; active: boolean }) {
  const ref = useRef<HTMLDetailsElement>(null);

  useEffect(() => {
    const close = (event: Event) => {
      const menu = ref.current;
      if (!menu?.open) {
        return;
      }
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
      <summary
        aria-label="Menu akun"
        className="grid size-11 cursor-pointer list-none place-items-center [&::-webkit-details-marker]:hidden"
      >
        <span className={`grid size-9 place-items-center rounded-full bg-soft-lavender text-sm font-semibold text-text ${active ? 'ring-2 ring-text ring-offset-2 ring-offset-card' : ''}`}>{initial}</span>
      </summary>
      <div className="absolute top-12 right-0 z-50 w-52 rounded-xl border border-border bg-card p-2 shadow-popover">
        <Link href="/app/akun" className={MENU_LINK}>Akun</Link>
        <Link href="/app/riwayat" className={MENU_LINK}>Riwayat asesmen</Link>
        {/* /artikel adalah halaman Blade, jadi tautan biasa. */}
        <a href="/artikel" className={MENU_LINK}>Artikel</a>
        {isAdmin ? <Link href="/admin" className={MENU_LINK}>Panel Admin</Link> : null}
        <div className="my-1 border-t border-border" />
        <button type="button" onClick={() => router.post('/keluar')} className={`${MENU_LINK} text-text-secondary`}>
          Keluar
        </button>
      </div>
    </details>
  );
}

/** Kerangka area pengguna: bar atas di semua layar; navigasi utama di tengah (>= 768px) atau di bar bawah (HP). */
export default function AppShell({ title, wide = false, staggered = false, fill = false, hideBottomNav = false, tint = false, children }: AppShellProps) {
  const { url, props } = usePage();
  const auth = (props as { auth?: { is_admin: boolean; initial: string } | null }).auth;
  const onNotifications = isActive(url, '/app/notifikasi');

  useEffect(() => {
    initMotion();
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
      <Head title={`${title} | RelaxBoss`} />
      <Toaster />
      <div
        className={`${tint ? 'bg-linear-to-b from-card to-soft-lavender/40' : 'bg-background'} ${hideBottomNav && fill ? '' : 'pb-16'} md:pb-0 ${fill ? 'relative flex h-dvh min-h-144 flex-col overflow-hidden' : 'min-h-screen'}`}
      >
        <a
          href="#konten"
          className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-card focus:px-4 focus:py-2 focus:shadow-popover"
        >
          Lewati ke konten
        </a>

        <header className="relative z-40 shrink-0 border-b border-border bg-card md:sticky md:top-0">
          <div className="flex h-16 items-center justify-between gap-3 px-5 md:grid md:h-18 md:grid-cols-[1fr_auto_1fr] md:px-8">
            <a href="/" aria-label="RelaxBoss, ke Beranda" className="inline-flex min-h-11 items-center gap-2 justify-self-start text-base font-semibold text-text">
              <img src="/images/logo-relaxboss.png" width={32} height={32} alt="" className="size-8 rounded-lg" />
              RelaxBoss
            </a>
            <nav aria-label="Navigasi utama" className="hidden md:block">
              <ul data-slide="pill" data-slide-name="nav" className="flex items-center gap-2">{links}</ul>
            </nav>
            <div className="flex items-center gap-1 justify-self-end md:gap-3">
              <a href="/konsultasi" className="inline-flex min-h-11 items-center px-1 text-sm font-medium text-text hover:text-nav-hover">
                Bantuan
              </a>
              <NotificationBell active={onNotifications} />
              <AccountMenu initial={auth?.initial ?? ''} isAdmin={auth?.is_admin === true} active={isActive(url, '/app/akun')} />
            </div>
          </div>
        </header>

        <main
          id="konten"
          className={`mx-auto w-full px-4 py-5 md:px-6 md:py-7 ${fill ? 'max-w-none md:px-8' : wide ? 'max-w-7xl' : 'max-w-4xl'} ${
            fill ? 'flex min-h-0 flex-1 flex-col' : ''
          } [&_h1:not([class])]:text-h1 [&_h2:not([class])]:text-h3`}
        >
          <div data-seq={staggered ? undefined : ''} className={fill ? 'flex min-h-0 flex-1 flex-col' : undefined}>
            {children}
          </div>
        </main>

        <nav aria-label="Navigasi bawah" className={`fixed inset-x-0 bottom-0 z-40 border-t border-border bg-card md:hidden ${hideBottomNav ? 'hidden' : ''}`}>
          <ul data-slide="pill" data-slide-name="bottom" className="flex h-16 items-center justify-around px-2">{links}</ul>
        </nav>
      </div>
    </>
  );
}
