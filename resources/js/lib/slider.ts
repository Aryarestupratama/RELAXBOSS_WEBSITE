/**
 * Penanda aktif yang bergeser. Wadah bertanda data-slide="pill|card|ring|line"; posisinya diukur dari item aktif
 * lalu digambar lewat ::before (motion.css). data-slide-name mengingat posisi antar halaman Inertia.
 */
const ACTIVE = '[aria-current="page"], [aria-pressed="true"], [data-state="active"], label:has(input:checked)';
// Di sessionStorage agar halaman Blade (muat ulang penuh) juga bergeser dari posisi sebelumnya.
const key = (name: string) => `slide:${name}`;
const recall = (name: string): Record<string, string> | null => {
  try {
    return JSON.parse(sessionStorage.getItem(key(name)) ?? 'null');
  } catch {
    return null;
  }
};
const remember = (name: string, vars: Record<string, string>) => {
  try {
    sessionStorage.setItem(key(name), JSON.stringify(vars));
  } catch {
    // Penyimpanan diblokir: penanda langsung di tempat barunya.
  }
};
let started = false;

function place(box: HTMLElement): void {
  const found = box.querySelector<HTMLElement>(ACTIVE);
  const item = found?.querySelector<HTMLElement>('[data-pill]') ?? found;
  box.querySelectorAll('[data-slide-active]').forEach((el) => el !== item && el.removeAttribute('data-slide-active'));
  if (!item || item.offsetWidth === 0) {
    delete box.dataset.slid;
    return;
  }
  const outer = box.getBoundingClientRect();
  const inner = item.getBoundingClientRect();
  if (!item.hasAttribute('data-slide-active')) {
    box.style.setProperty('--ir', getComputedStyle(item).borderRadius);
  }
  const next: Record<string, string> = {
    '--ix': `${inner.left - outer.left - box.clientLeft + box.scrollLeft}px`,
    '--iy': `${inner.top - outer.top - box.clientTop + box.scrollTop}px`,
    '--iw': `${item.offsetWidth}px`,
    '--ih': `${item.offsetHeight}px`,
  };
  const apply = (vars: Record<string, string>) => Object.entries(vars).forEach(([key, value]) => box.style.setProperty(key, value));
  const name = box.dataset.slideName;
  if (!box.dataset.slid) {
    apply((name && recall(name)) || next);
    box.dataset.slid = 'on';
    void box.offsetWidth;
    box.dataset.slid = 'ready';
  }
  apply(next);
  item.setAttribute('data-slide-active', '');
  if (name) remember(name, next);
}

let flush: () => void = () => {};

export function initSliders(): void {
  // Halaman Inertia baru: pasang sebelum layar digambar, bukan menunggu frame berikutnya.
  if (started) return flush();
  started = true;
  let frame = 0;
  const seen = new WeakSet<Element>();
  const resize = new ResizeObserver(() => schedule());
  const update = () => {
    frame = 0;
    document.querySelectorAll<HTMLElement>('[data-slide]').forEach((box) => {
      if (!seen.has(box)) {
        seen.add(box);
        resize.observe(box);
      }
      place(box);
    });
  };
  function schedule(): void {
    frame ||= requestAnimationFrame(update);
  }
  flush = update;
  update();
  new MutationObserver((records) => {
    schedule();
    // Pesan obrolan baru naik halus (hanya yang ditambahkan setelah daftar tampil).
    records.forEach((record) => {
      if (!(record.target instanceof Element) || !record.target.matches('[data-chat]')) return;
      record.addedNodes.forEach((node) => {
        if (node instanceof HTMLElement && !node.querySelector('[data-no-motion]')) node.classList.add('anim-rise');
      });
    });
  }).observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['class', 'aria-current', 'aria-pressed', 'data-state'] });
  document.addEventListener('change', schedule);
  document.addEventListener('transitionend', (event) => event.propertyName.startsWith('padding') && schedule());
  // Lebar tombol kirim dikunci selama memuat agar tidak berubah.
  document.addEventListener(
    'click',
    (event) => {
      const button = (event.target as Element).closest<HTMLButtonElement>('button[type="submit"]');
      if (!button) return;
      button.style.minWidth = button.style.maxWidth = `${button.offsetWidth}px`;
      const timer = window.setInterval(() => {
        if (button.isConnected && button.disabled) return;
        button.style.minWidth = button.style.maxWidth = '';
        window.clearInterval(timer);
      }, 400);
    },
    true,
  );
}
