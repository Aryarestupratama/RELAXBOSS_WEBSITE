/**
 * Gerak bersama (paket `motion`) untuk halaman Publik (Blade, lewat `public.ts`) dan area pengguna (React, lewat `AppShell`).
 * Penanda di HTML: data-load, data-reveal, data-stagger + data-item, data-float, data-lift
 * (+ data-tilt pada gambar di dalamnya), data-press. Bila pengguna meminta pengurangan gerak,
 * gerak tidak dijalankan dan semua elemen tampil normal. Elemen yang sudah diproses tidak
 * diproses ulang, jadi `initMotion()` aman dipanggil lagi setelah navigasi.
 */
import { animate, hover } from 'motion';
import { initReveal } from './reveal';
import { initSliders } from './slider';

const EASE = [0.22, 1, 0.36, 1] as const;

const done = new WeakSet<Element>();

function fresh(el: Element): boolean {
  if (done.has(el)) return false;
  done.add(el);
  return true;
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
  initReveal();
  initFloat();
  initHover();
  initSliders();
}
