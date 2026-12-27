/**
 * Gerak bersama (paket `motion`) untuk halaman Publik (Blade, lewat `public.ts`) dan area pengguna (React, lewat `AppShell`).
 * Penanda di HTML: data-load, data-reveal, data-stagger + data-item, data-float, data-lift
 * (+ data-tilt pada gambar di dalamnya), data-press. Bila pengguna meminta pengurangan gerak,
 * gerak tidak dijalankan dan semua elemen tampil normal. Elemen yang sudah diproses tidak
 * diproses ulang, jadi `initMotion()` aman dipanggil lagi setelah navigasi.
 */
import { animate, hover, inView } from 'motion';
import { initSliders } from './slider';

type Kind = 'up' | 'left' | 'right' | 'pop';

const EASE = [0.22, 1, 0.36, 1] as const;

const done = new WeakSet<Element>();

function fresh(el: Element): boolean {
  if (done.has(el)) return false;
  done.add(el);
  return true;
}

function keyframes(kind: string | undefined): Record<string, number[]> {
  switch (kind as Kind | undefined) {
    case 'left':
      return { opacity: [0, 1], x: [-12, 0] };
    case 'right':
      return { opacity: [0, 1], x: [12, 0] };
    case 'pop':
      return { opacity: [0, 1], scale: [0.96, 1] };
    default:
      return { opacity: [0, 1], y: [12, 0] };
  }
}

/** Elemen yang sudah terlihat saat halaman dibuka tidak disembunyikan lagi agar tidak berkedip. */
function isBelowFold(el: Element): boolean {
  return el.getBoundingClientRect().top >= window.innerHeight;
}

function initLoad(): void {
  Array.from(document.querySelectorAll<HTMLElement>('[data-load]'))
    .filter(fresh)
    .forEach((el, index) => {
      const play = (delay: number) => {
        animate(el, keyframes(el.dataset.load || undefined), { duration: 0.25, delay, ease: EASE });
      };
      // Yang di bawah lipatan menunggu sampai digulir, sekali saja.
      if (isBelowFold(el)) inView(el, () => play(0));
      else play(Math.min(index * 0.06, 0.35));
    });
}

function initReveal(): void {
  Array.from(document.querySelectorAll<HTMLElement>('[data-reveal]'))
    .filter(fresh)
    .forEach((el) => {
      if (!isBelowFold(el)) return;
      el.style.opacity = '0';
      inView(
        el,
        () => {
          animate(el, keyframes(el.dataset.reveal || undefined), { duration: 0.45, ease: EASE });
        },
        { amount: 0.2 },
      );
    });

  Array.from(document.querySelectorAll<HTMLElement>('[data-stagger]'))
    .filter(fresh)
    .forEach((group) => {
      const items = Array.from(group.querySelectorAll<HTMLElement>('[data-item]'));
      if (items.length === 0 || !isBelowFold(group)) return;
      items.forEach((item) => {
        item.style.opacity = '0';
      });
      inView(
        group,
        () => {
          items.forEach((item, index) => {
            animate(item, keyframes(group.dataset.stagger || undefined), {
              duration: 0.25,
              delay: Math.min(index * 0.06, 0.35),
              ease: EASE,
            });
          });
        },
        { amount: 0.2 },
      );
    });
}

function initFloat(): void {
  Array.from(document.querySelectorAll<HTMLElement>('[data-float]'))
    .filter(fresh)
    .forEach((el, index) => {
      animate(el, { scale: [1, 1.02, 1] }, { duration: 5, delay: index * 0.6, repeat: Infinity, ease: 'easeInOut' });
    });
}

function initHover(): void {
  Array.from(document.querySelectorAll<HTMLElement>('[data-lift]'))
    .filter(fresh)
    .forEach((card) => {
      const tilt = card.querySelector<HTMLElement>('[data-tilt]');
      const angle = Number(tilt?.dataset.tilt ?? 0);
      hover(card, () => {
        animate(card, { y: -2 }, { duration: 0.25, ease: EASE });
        if (tilt) animate(tilt, { scale: 1.1, rotate: angle }, { duration: 0.3, ease: EASE });
        return () => {
          animate(card, { y: 0 }, { duration: 0.25, ease: EASE });
          if (tilt) animate(tilt, { scale: 1, rotate: 0 }, { duration: 0.3, ease: EASE });
        };
      });
    });
}

export function initMotion(): void {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  initLoad();
  initReveal();
  initFloat();
  initHover();
  initSliders();
}
