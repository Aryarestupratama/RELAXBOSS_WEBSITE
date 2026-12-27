import type { ReactNode } from 'react';
import { Link, router } from '@inertiajs/react';
import TablePager from '@/Components/shared/TablePager';
import { cn } from '@/lib/utils';

export type MonitoringRow = {
  key: string | number;
  href: string;
  pseudoId: string;
  date: string;
  /** Sel tabel di antara ID semu (dan tanggal) dan ujung kanan. */
  cells: ReactNode[];
  /** Isi kartu HP: penanda di kanan ID, baris utama, dan baris keterangan. */
  badge: ReactNode;
  summary: ReactNode;
  meta: ReactNode;
  /** Garis merah di kiri (Percakapan krisis; selalu disertai penanda teks). */
  crisis?: boolean;
};

type MonitoringListProps = {
  caption: string;
  headers: string[];
  rows: MonitoringRow[];
  empty: { title: string; hint: string };
  pagerLabel: string;
  prevUrl: string | null;
  nextUrl: string | null;
};

const TH = 'bg-surface-alt px-4 py-2 text-left text-xs font-bold first:rounded-tl-[11px] last:rounded-tr-[11px]';
const TD = 'border-t border-border px-4 py-3';
const CRISIS = 'shadow-[inset_4px_0_0_var(--destructive)]';
const PSEUDO = 'font-mono font-semibold hover:underline';

/** Daftar tinjauan: tabel di desktop dan baris bertumpuk di HP. Seluruh baris membuka detailnya. */
export default function MonitoringList({ caption, headers, rows, empty, pagerLabel, prevUrl, nextUrl }: MonitoringListProps) {
  const emptyState = (
    <>
      <span className="block text-sm font-bold text-text">{empty.title}</span>
      <span className="mt-1 block text-xs text-text-secondary">{empty.hint}</span>
    </>
  );

  return (
    <>
      <div className="hidden overflow-hidden rounded-xl border border-border md:block">
        <table className="w-full border-separate border-spacing-0 text-sm">
          <caption className="sr-only">{caption}</caption>
          <thead>
            <tr>
              {headers.map((header) => (
                <th key={header} scope="col" className={TH}>
                  {header}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row.key} onClick={() => router.visit(row.href)} className="cursor-pointer hover:bg-surface-alt/60">
                <th scope="row" className={cn(TD, 'text-left font-normal', row.crisis && CRISIS)}>
                  <Link href={row.href} onClick={(event) => event.stopPropagation()} className={PSEUDO}>
                    {row.pseudoId}
                  </Link>
                </th>
                <td className={cn(TD, 'whitespace-nowrap text-text-secondary')}>{row.date}</td>
                {row.cells.map((cell, index) => (
                  <td key={index} className={TD}>
                    {cell}
                  </td>
                ))}
              </tr>
            ))}
            {rows.length === 0 ? (
              <tr>
                <td colSpan={headers.length} className="border-t border-border px-4 py-8 text-center">
                  {emptyState}
                </td>
              </tr>
            ) : null}
          </tbody>
        </table>
      </div>

      <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border md:hidden">
        {rows.map((row) => (
          <li key={row.key}>
            <Link href={row.href} className={cn('block space-y-1 p-4', row.crisis && CRISIS)}>
              <span className="flex items-center justify-between gap-3">
                <span className="font-mono text-sm font-bold">{row.pseudoId}</span>
                {row.badge}
              </span>
              <span className="block text-sm">{row.summary}</span>
              <span className="block text-xs text-text-secondary">{row.meta}</span>
            </Link>
          </li>
        ))}
        {rows.length === 0 ? <li className="px-4 py-8 text-center">{emptyState}</li> : null}
      </ul>

      {prevUrl || nextUrl ? (
        <div className="mt-3">
          <TablePager label={pagerLabel} prevUrl={prevUrl} nextUrl={nextUrl} />
        </div>
      ) : null}
    </>
  );
}
