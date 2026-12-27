import type { ReactNode } from 'react';
import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Badge } from '@/Components/ui/badge';

type MonitoringMetaProps = {
  backHref: string;
  /** Judul halaman (h1), mis. "Percakapan" beserta ID semu. */
  title: ReactNode;
  /** Baris ringkasan di bawah garis. */
  children: ReactNode;
};

/** Kepala halaman detail Monitoring: tautan kembali, judul, penanda hanya baca, dan ringkasan. */
export default function MonitoringMeta({ backHref, title, children }: MonitoringMetaProps) {
  return (
    <header data-load>
      <Link href={backHref} className="inline-flex min-h-9 items-center gap-1.5 text-sm font-medium hover:text-nav-hover">
        <ArrowLeft className="size-3.5" aria-hidden="true" />
        Kembali ke daftar
      </Link>
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="text-h1 leading-tight font-bold tracking-tight break-all">{title}</h1>
        <Badge>Hanya baca</Badge>
      </div>
      <p className="mt-2 border-b border-border pb-2 text-xs text-text-secondary">Pembukaan ini sudah dicatat.</p>
      <p className="mt-2 text-sm text-text-secondary">{children}</p>
    </header>
  );
}
