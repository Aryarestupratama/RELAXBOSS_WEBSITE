/**
 * Entri halaman Publik (Blade). Satu entri kecil tanpa React. Gerak ada di `lib/motion.ts`
 * (dipakai juga area pengguna); penanda daftar isi (data-toc-link) bukan gerak, jadi tetap berjalan
 * walau pengguna meminta pengurangan gerak.
 */
import { initLandingVideo } from './lib/landingVideo';
import { initMediaViewer } from './lib/mediaViewer';
import { initMotion } from './lib/motion';

/** Daftar isi halaman hukum (Privasi, Ketentuan): menandai bagian yang sedang dibaca lewat aria-current. */
function initToc(): void {
    const links = Array.from(document.querySelectorAll<HTMLAnchorElement>('[data-toc-link]'));
    const sections = links
        .map((link) => document.getElementById(link.hash.slice(1)))
        .filter((section): section is HTMLElement => section !== null);
    if (sections.length === 0) return;

    let frame = 0;
    const update = (): void => {
        frame = 0;
        const atBottom = window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 4;
        let current = 0;
        sections.forEach((section, index) => {
            if (section.getBoundingClientRect().top <= 140) current = index;
        });
        if (atBottom) current = sections.length - 1;
        links.forEach((link, index) => {
            if (index === current) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        });
    };

    window.addEventListener(
        'scroll',
        () => {
            if (frame === 0) frame = window.requestAnimationFrame(update);
        },
        { passive: true },
    );
    update();
}

/**
 * Tooltip "i" (komponen info-tip): ketuk membuka atau menutup (hover dan fokus ditangani CSS), Esc menutup
 * (WCAG 1.4.13), dan ketukan di luar menutup. Tanpa JS, hover dan fokus keyboard tetap bekerja.
 */
function initInfoTips(): void {
    const tips = Array.from(document.querySelectorAll<HTMLElement>('[data-info-tip]'));
    if (tips.length === 0) return;

    const reset = (tip: HTMLElement): void => {
        tip.removeAttribute('data-open');
        tip.removeAttribute('data-dismissed');
    };

    tips.forEach((tip) => {
        const button = tip.querySelector('button');
        button?.addEventListener('click', () => {
            tip.removeAttribute('data-dismissed');
            if (tip.hasAttribute('data-open')) tip.removeAttribute('data-open');
            else tip.setAttribute('data-open', '');
        });
        tip.addEventListener('mouseleave', () => tip.removeAttribute('data-dismissed'));
        tip.addEventListener('focusout', (event) => {
            if (!tip.contains(event.relatedTarget as Node | null)) reset(tip);
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        tips.forEach((tip) => {
            if (tip.hasAttribute('data-open') || tip.matches(':hover, :focus-within')) {
                tip.removeAttribute('data-open');
                tip.setAttribute('data-dismissed', '');
            }
        });
    });

    document.addEventListener('click', (event) => {
        tips.forEach((tip) => {
            if (!tip.contains(event.target as Node)) reset(tip);
        });
    });
}

/** "Muat lebih banyak" di /artikel: ambil halaman berikutnya lalu tambahkan barisnya. Gagal = buka tautannya biasa. */
function initLoadMore(): void {
    const button = document.querySelector<HTMLAnchorElement>('[data-load-more]');
    const list = document.querySelector('[data-article-list]');
    if (!button || !list) return;

    button.addEventListener('click', async (event) => {
        event.preventDefault();
        if (button.hasAttribute('aria-busy')) return;
        button.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(button.href);
            if (!response.ok) throw new Error(String(response.status));
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const items = Array.from(page.querySelectorAll('[data-article-list] > li'));
            list.append(...items);
            items[0]?.querySelector('a')?.focus({ preventScroll: true });

            const next = page.querySelector<HTMLAnchorElement>('[data-load-more]');
            if (next) button.href = next.href;
            else button.parentElement?.remove();
            button.removeAttribute('aria-busy');
        } catch {
            window.location.href = button.href;
        }
    });
}

/** Garis kemajuan baca di detail artikel: penuh saat akhir isi terlihat. */
function initReadProgress(): void {
    const bar = document.querySelector<HTMLElement>('[data-read-progress]');
    const target = document.querySelector<HTMLElement>('[data-read-target]');
    if (!bar || !target) return;

    let frame = 0;
    const update = (): void => {
        frame = 0;
        const end = target.getBoundingClientRect().bottom + window.scrollY - window.innerHeight;
        bar.style.scale = `${end <= 0 ? 1 : Math.min(1, window.scrollY / end)} 1`;
    };
    const schedule = (): void => {
        if (frame === 0) frame = window.requestAnimationFrame(update);
    };

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    update();
}

/** Menu HP (details): tutup dengan Esc atau ketukan di luar. */
function initMobileMenu(): void {
    const menu = document.querySelector<HTMLDetailsElement>('[data-mobile-menu]');
    if (!menu) return;

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !menu.open) return;
        menu.open = false;
        menu.querySelector('summary')?.focus();
    });
    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target as Node)) menu.open = false;
    });
}

initLoadMore();

initReadProgress();

initMobileMenu();

initToc();

initInfoTips();

initMediaViewer();

initLandingVideo();

initMotion();
