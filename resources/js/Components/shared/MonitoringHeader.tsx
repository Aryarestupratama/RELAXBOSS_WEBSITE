import { Link } from '@inertiajs/react';

type MonitoringHeaderProps = {
  current: 'chat' | 'asesmen' | 'ekspor';
};

const TABS = [
  { key: 'chat', label: 'Chat', href: '/admin/monitoring/chat' },
  { key: 'asesmen', label: 'Asesmen', href: '/admin/monitoring/asesmen' },
  { key: 'ekspor', label: 'Ekspor', href: '/admin/monitoring/ekspor' },
] as const;

/** Judul, pengantar, catatan tanpa identitas, dan tab halaman daftar Monitoring (SCR-022). Satu-satunya `h1` halaman. */
export default function MonitoringHeader({ current }: MonitoringHeaderProps) {
  return (
    <div data-load className="mb-6">
      <h1 className="text-h1 leading-tight font-bold tracking-tight">Monitoring</h1>
      <p className="mt-1 max-w-[46rem] text-sm text-text-secondary">
        Tinjauan kualitas, hanya baca. Daftar hanya memuat ID semu, tanggal, dan penanda. Isi baru terlihat setelah kamu membukanya, dan
        setiap pembukaan dicatat.
      </p>
      <p className="mt-4 rounded-lg border border-border bg-surface-alt px-4 py-2 text-xs text-text-secondary">
        Isi ditampilkan tanpa identitas, jadi jangan mencoba mengenali pemiliknya.
      </p>
      <nav aria-label="Jenis tinjauan" className="mt-4 border-b border-border">
        <ul className="flex gap-6">
          {TABS.map(({ key, label, href }) => (
            <li key={key}>
              <Link
                href={href}
                aria-current={key === current ? 'page' : undefined}
                className="-mb-px inline-flex min-h-11 items-center border-b-2 border-transparent text-sm font-medium text-text-secondary hover:text-nav-hover aria-[current=page]:border-primary aria-[current=page]:font-bold aria-[current=page]:text-text"
              >
                {label}
              </Link>
            </li>
          ))}
        </ul>
      </nav>
    </div>
  );
}
