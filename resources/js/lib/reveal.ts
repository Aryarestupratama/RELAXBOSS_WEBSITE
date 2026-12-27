/**
 * Fade-in yang mengikuti scroll, satu mesin untuk semua halaman. Isi <main> dipecah menjadi blok (judul, teks,
 * kartu, butir daftar); tiap blok baru muncul saat masuk layar, sekali saja. Gayanya di motion.css ([data-rv]).
 */
const ATOMIC = 'h1,h2,h3,h4,p,a,button,img,label,input,select,textarea,table,[data-slide],[data-chat]';
const done = new WeakSet<Element>();
let observer: IntersectionObserver | null = null;

function show(entries: IntersectionObserverEntry[]): void {
  entries
    .filter((entry) => entry.isIntersecting)
    .forEach((entry, index) => {
      const el = entry.target as HTMLElement;
      observer?.unobserve(el);
      el.style.setProperty('--rv-delay', `${Math.min(index * 90, 450)}ms`);
      el.dataset.rv = 'in';
      const end = (event: AnimationEvent) => {
        if (event.target !== el) return;
        delete el.dataset.rv;
        el.removeEventListener('animationend', end);
      };
      el.addEventListener('animationend', end);
    });
}

function isCard(style: CSSStyleDeclaration): boolean {
  return parseFloat(style.borderTopLeftRadius) > 0 && (parseFloat(style.borderTopWidth) > 0 || style.backgroundColor !== 'rgba(0, 0, 0, 0)');
}

function walk(el: Element, depth: number): void {
  if (!(el instanceof HTMLElement) || el.matches('dialog,script,style,template,[data-no-motion]')) return;
  const style = getComputedStyle(el);
  if (style.position === 'absolute' || style.position === 'fixed') return;
  const contents = style.display === 'contents';
  if (!contents && el.offsetHeight === 0) return;

  const tall = el.offsetHeight > window.innerHeight * 0.6;
  const hasText = Array.from(el.childNodes).some((node) => node.nodeType === Node.TEXT_NODE && node.textContent?.trim());
  const scrolls = /auto|scroll/.test(style.overflowX + style.overflowY);
  const split =
    contents ||
    el.querySelector('[data-no-motion]') !== null ||
    (el.children.length > 0 && !hasText && !el.matches(ATOMIC) && !scrolls && (tall || (depth < 4 && !isCard(style))));

  if (split) {
    Array.from(el.children).forEach((child) => walk(child, depth + 1));
  } else if (!done.has(el)) {
    done.add(el);
    el.dataset.rv = 'wait';
    observer?.observe(el);
  }
}

export function initReveal(): void {
  const main = document.querySelector('main#konten');
  if (!main) return;
  observer ??= new IntersectionObserver(show, { rootMargin: '0px 0px -32px 0px' });
  Array.from(main.children).forEach((child) => walk(child, 0));
  main.removeAttribute('data-rv-wait');
}
