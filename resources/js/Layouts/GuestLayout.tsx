import type { ReactNode } from 'react';
import { Head, Link } from '@inertiajs/react';
import Logo from '@/Components/shared/Logo';
import Toaster from '@/Components/shared/Toaster';
import { AUTH_LINK } from '@/lib/authStyles';
import { useEnter, useFloat } from '@/lib/useMotion';

type Variant = 'masuk' | 'daftar' | 'bantuan';

type GuestLayoutProps = {
  title: string;
  /** Isi panel dan tautan pindah halaman. Lupa Sandi, Reset Sandi, dan Verifikasi Email memakai 'bantuan'. */
  variant?: Variant;
  children: ReactNode;
};

const PANELS = {
  masuk: {
    heading: 'Senang kamu balik lagi.',
    text: 'Nggak apa-apa kalau sudah lama nggak mampir.',
    art: { src: '/images/mood/blob-senang.webp', width: 512, height: 428 },
    other: { question: 'Belum punya akun?', label: 'Daftar', href: '/daftar' },
  },
  daftar: {
    heading: 'Mulai pelan-pelan aja.',
    text: 'Satu akun untuk menyimpan perasaan, cerita, dan hasil asesmenmu.',
    art: { src: '/images/mood/blob-tenang.webp', width: 512, height: 426 },
    other: { question: 'Sudah punya akun?', label: 'Masuk', href: '/masuk' },
  },
  bantuan: {
    heading: 'Pelan-pelan juga tidak apa-apa.',
    text: 'Ikuti langkahnya untuk kembali ke akunmu.',
    art: { src: '/images/auth/auth-masuk.webp', width: 800, height: 800 },
    other: null,
  },
} as const;

/**
 * Kerangka halaman tamu. Layar lebar (>= 1024px): panel lavender di kiri, formulir di kanan.
 * HP: panel jadi kepala ringkas di atas formulir. Maskot melayang pelan dan isi formulir masuk
 * bergantian (`data-m-enter`); keduanya mati bila pengguna meminta pengurangan gerak.
 */
export default function GuestLayout({ title, variant = 'bantuan', children }: GuestLayoutProps) {
  const enter = useEnter<HTMLElement>();
  const float = useFloat<HTMLDivElement>();
  const { heading, text, art, other } = PANELS[variant];

  return (
    <>
      <Head title={`${title} | RelaxBoss`} />
      <Toaster />
      <div className="flex min-h-screen flex-col bg-card lg:grid lg:grid-cols-[44%_minmax(0,1fr)] lg:items-start">
        <aside className="flex flex-col bg-soft-lavender px-5 pt-4 pb-6 lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto lg:p-12 lg:pt-8" aria-label="RelaxBoss">
          <div>
            <Logo />
          </div>
          <div className="mt-3 flex items-center gap-5 lg:mt-0 lg:flex-1 lg:flex-col lg:items-start lg:justify-center lg:gap-10">
            <div ref={float} className="shrink-0">
              <img src={art.src} width={art.width} height={art.height} alt="" className="h-auto w-16 lg:w-50" />
            </div>
            <div>
              <p className="text-2xl leading-tight font-extrabold tracking-tight text-text lg:text-[2.5rem]">{heading}</p>
              <p className="mt-1.5 max-w-md text-sm leading-relaxed text-text-secondary lg:mt-4 lg:text-lg">{text}</p>
            </div>
          </div>
        </aside>

        <div className="relative flex flex-1 flex-col px-5 py-7 lg:min-h-screen lg:px-12 lg:py-20">
          {other ? (
            <p className="mb-6 text-right text-sm text-text-secondary lg:absolute lg:top-8 lg:right-12 lg:mb-0">
              {other.question}{' '}
              <Link href={other.href} className={AUTH_LINK}>
                {other.label}
              </Link>
            </p>
          ) : null}
          <main id="konten" ref={enter} className="mx-auto w-full max-w-[27.5rem] lg:my-auto">
            {children}
          </main>
        </div>
      </div>
    </>
  );
}
