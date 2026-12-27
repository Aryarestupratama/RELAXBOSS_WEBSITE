import AdminShell from '@/Layouts/AdminShell';
import MonitoringFilter from '@/Components/shared/MonitoringFilter';
import MonitoringHeader from '@/Components/shared/MonitoringHeader';
import MonitoringList from '@/Components/shared/MonitoringList';
import { Badge } from '@/Components/ui/badge';
import { formatDate, type ChatFilter, type ConversationRow } from '@/lib/adminMonitoring';

type ChatIndexProps = {
  filter: ChatFilter;
  rows: ConversationRow[];
  prev_page_url: string | null;
  next_page_url: string | null;
};

const FILTERS: { key: ChatFilter; label: string }[] = [
  { key: 'krisis', label: 'Krisis' },
  { key: 'rendah', label: 'Keyakinan rendah' },
  { key: 'acak', label: 'Sampel acak' },
];

const EMPTY: Record<ChatFilter, { title: string; hint: string }> = {
  krisis: { title: 'Belum ada percakapan bertanda krisis', hint: 'Percakapan krisis akan muncul di sini.' },
  rendah: { title: 'Belum ada balasan berkeyakinan rendah', hint: 'Percakapan dengan keyakinan rendah akan muncul di sini.' },
  acak: { title: 'Belum ada percakapan untuk ditinjau', hint: 'Sampel percakapan akan muncul di sini saat tersedia.' },
};

function Flags({ row }: { row: ConversationRow }) {
  return (
    <span className="flex flex-wrap gap-1.5">
      {row.has_crisis ? <Badge variant="crisis">Krisis</Badge> : null}
      {row.low_confidence && row.lowest_confidence !== null ? (
        <Badge variant="outline" className="text-warning">
          Keyakinan terendah {row.lowest_confidence}%
        </Badge>
      ) : null}
    </span>
  );
}

/** SCR-022, tab Chat: daftar Percakapan tanpa isi dan tanpa pemilik. Isi dibuka lewat halaman detail (tercatat). */
export default function ChatIndex({ filter, rows, prev_page_url, next_page_url }: ChatIndexProps) {
  return (
    <AdminShell title="Monitoring Chat" staggered>
      <MonitoringHeader current="chat" />

      <section data-load aria-labelledby="daftar-judul">
        <div className="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
          <div>
            <h2 id="daftar-judul" className="text-h3 leading-snug font-bold tracking-tight">
              Percakapan untuk ditinjau
            </h2>
            {filter === 'acak' ? <p className="text-xs text-text-secondary">Sampel berganti setiap halaman dimuat ulang.</p> : null}
          </div>
          <MonitoringFilter label="Saringan Percakapan" basePath="/admin/monitoring/chat" options={FILTERS} current={filter} />
        </div>

        <MonitoringList
          caption="Daftar Percakapan untuk ditinjau"
          headers={['ID semu', 'Tanggal', 'Giliran', 'Intent awal', 'Penanda']}
          rows={rows.map((row) => ({
            key: row.id,
            href: `/admin/monitoring/chat/${row.id}`,
            pseudoId: row.pseudo_id,
            date: formatDate(row.date),
            cells: [row.total_turns, row.initial_intent ?? '-', row.has_crisis || row.low_confidence ? <Flags row={row} /> : '-'],
            badge: <Flags row={row} />,
            summary: row.initial_intent ?? '-',
            meta: `${formatDate(row.date)} · ${row.total_turns} giliran`,
            crisis: row.has_crisis,
          }))}
          empty={EMPTY[filter]}
          pagerLabel="Halaman Percakapan"
          prevUrl={prev_page_url}
          nextUrl={next_page_url}
        />
      </section>
    </AdminShell>
  );
}
