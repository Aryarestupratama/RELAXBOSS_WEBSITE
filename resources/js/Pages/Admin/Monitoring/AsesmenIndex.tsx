import AdminShell from '@/Layouts/AdminShell';
import MonitoringFilter from '@/Components/shared/MonitoringFilter';
import MonitoringHeader from '@/Components/shared/MonitoringHeader';
import MonitoringList from '@/Components/shared/MonitoringList';
import { Badge } from '@/Components/ui/badge';
import { formatDate, type AttemptFilter, type AttemptRow } from '@/lib/adminMonitoring';

type AsesmenIndexProps = {
  filter: AttemptFilter;
  rows: AttemptRow[];
  prev_page_url: string | null;
  next_page_url: string | null;
};

const FILTERS: { key: AttemptFilter; label: string }[] = [
  { key: 'ai', label: 'Dengan rekomendasi AI' },
  { key: 'semua', label: 'Semua hasil' },
];

const EMPTY: Record<AttemptFilter, { title: string; hint: string }> = {
  ai: { title: 'Belum ada rekomendasi AI untuk ditinjau', hint: 'Hasil dengan rekomendasi AI akan muncul di sini.' },
  semua: { title: 'Belum ada hasil asesmen', hint: 'Hasil asesmen akan muncul di sini saat tersedia.' },
};

function AiBadge({ row }: { row: AttemptRow }) {
  return row.has_ai_recommendation ? <Badge variant="mint">Ada</Badge> : <Badge>Belum ada</Badge>;
}

/** SCR-022, tab Asesmen: daftar hasil tanpa isi dan tanpa pemilik. Isi dibuka lewat halaman detail (tercatat). */
export default function AsesmenIndex({ filter, rows, prev_page_url, next_page_url }: AsesmenIndexProps) {
  return (
    <AdminShell title="Monitoring Asesmen" staggered>
      <MonitoringHeader current="asesmen" />

      <section data-load aria-labelledby="daftar-judul">
        <div className="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
          <h2 id="daftar-judul" className="text-h3 leading-snug font-bold tracking-tight">
            Hasil untuk ditinjau
          </h2>
          <MonitoringFilter label="Saringan hasil Asesmen" basePath="/admin/monitoring/asesmen" options={FILTERS} current={filter} />
        </div>

        <MonitoringList
          caption="Daftar hasil Asesmen untuk ditinjau"
          headers={['ID semu', 'Tanggal', 'Asesmen', 'Rekomendasi AI']}
          rows={rows.map((row) => ({
            key: row.id,
            href: `/admin/monitoring/asesmen/${row.id}`,
            pseudoId: row.pseudo_id,
            date: formatDate(row.date),
            cells: [row.assessment, <AiBadge row={row} />],
            badge: <AiBadge row={row} />,
            summary: row.assessment,
            meta: formatDate(row.date),
          }))}
          empty={EMPTY[filter]}
          pagerLabel="Halaman hasil Asesmen"
          prevUrl={prev_page_url}
          nextUrl={next_page_url}
        />
      </section>
    </AdminShell>
  );
}
