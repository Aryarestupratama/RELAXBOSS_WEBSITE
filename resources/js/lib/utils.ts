import { createCn } from 'cn/config';

/** `cn` yang mengenal token ukuran di app.css; tanpa ini `text-h1` dianggap warna dan terbuang saat digabung. */
export const cn = createCn({ extend: { classGroups: { 'font-size': [{ text: ['hero', 'h1', 'h2', 'h3'] }] } } });
