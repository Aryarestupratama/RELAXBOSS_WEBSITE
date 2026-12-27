import { useState, type ReactNode } from 'react';
import { ClipboardList, Info, Users } from 'lucide-react';
import AdminShell from '@/Layouts/AdminShell';
import { Badge } from '@/Components/ui/badge';
import { Table, TableBody, TableCaption, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table';
import { cn } from '@/lib/utils';

type AiRow = {
  feature: string;
  requests: number;
  rate_limited: number;
  errors: number;
  tokens: number;
};

type Kpi = {
  code: string;
  title: string;
  description: string;
  target: string;
  value: string | null;
  cohort: string;
};

type Stats = {
  users: { registered: string; verified: string; empty: boolean };
  usage: {
    assessments_total: string;
    assessments_by_type: { name: string; total: string }[];
    mood_entries: string;
    conversations: string;
  };
  crisis: { total: string; last_30_days: string; rule: string; pfa_rule: string };
  kpi: Kpi[];
  ai: { today: AiRow[]; last_30_days: AiRow[] };
};

type DashboardProps = {
  stats: Stats;
  min_group_size: number;
};

const numberFormat = new Intl.NumberFormat('id-ID');

/** Sel judul baris: `th scope="row"` dengan tampilan sel biasa. */
const ROW_HEAD = 'h-auto px-4 py-2.5 text-sm font-normal tracking-normal whitespace-normal text-text';
const COL_HEAD = 'h-9 px-4 tracking-normal text-primary';
const NUM = 'px-4 py-2.5 text-right tabular-nums';
const PANEL = 'overflow-hidden rounded-xl border border-border bg-card';

function Heading({ id, children }: { id: string; children: ReactNode }) {
  return (
    <h2 id={id} className="text-h3 leading-snug font-bold tracking-tight text-primary">
      {children}
    </h2>
  );
}

/** Persen dari teks server ("5%", "≥ 40%") untuk lebar batang dan garis target. */
function toPercent(text: string): number {
  return Math.min(100, Math.max(0, Number.parseFloat(text.replace(/[^\d.,]/g, '').replace(',', '.')) || 0));
}

function KpiCard({ item, minGroup }: { item: Kpi; minGroup: number }) {
  const [open, setOpen] = useState(false);
  const panel = `kpi-${item.code}`;

  return (
    <li className={cn(PANEL, 'p-4')}>
      <div className="flex items-center gap-2">
        <Badge variant="lavender">{item.code}</Badge>
        <h3 className="flex-1 text-sm font-bold text-primary">{item.title}</h3>
        <button
          type="button"
          aria-expanded={open}
          aria-controls={panel}
          aria-label={`Penjelasan ${item.title}`}
          onClick={() => setOpen(!open)}
          className="-m-2 grid size-10 place-items-center rounded-full text-text-secondary hover:bg-surface-alt hover:text-primary"
        >
          <Info className="size-4" aria-hidden="true" />
        </button>
      </div>
      {item.value === null ? (
        <p className="mt-3 text-lg leading-8 font-bold text-text-secondary">Belum cukup data</p>
      ) : (
        <p className="mt-3 text-h2 leading-8 font-bold text-primary tabular-nums">{item.value}</p>
      )}
      <div className="relative mt-2 h-2 rounded-full bg-surface-alt" aria-hidden="true">
        {item.value === null ? null : (
          <>
            <div className="h-full rounded-full bg-primary" style={{ width: `${toPercent(item.value)}%` }} />
            <span className="absolute inset-y-0 w-0.5 bg-text-muted" style={{ left: `${toPercent(item.target)}%` }} />
          </>
        )}
      </div>
      <p className="mt-2 flex justify-between gap-3 text-xs text-text-secondary">
        <span>Target {item.target}</span>
        <span>Kohort {item.cohort}</span>
      </p>
      <p id={panel} hidden={!open} className="mt-2 rounded-lg border border-border bg-surface-alt p-2.5 text-xs leading-relaxed text-text-secondary">
        {item.description}
        {item.value === null ? ` Persentase tampil bila kohort minimal ${minGroup} orang.` : ''}
      </p>
    </li>
  );
}

const PERIODS = [
  { key: 'today', label: 'Hari ini' },
  { key: 'last_30_days', label: '30 hari terakhir' },
] as const;

function AiUsage({ ai }: { ai: Stats['ai'] }) {
  const [period, setPeriod] = useState<keyof Stats['ai']>('today');
  const label = PERIODS.find((item) => item.key === period)?.label ?? '';

  return (
    <section aria-labelledby="ai" data-load className="flex flex-col gap-4">
      <div className="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
        <Heading id="ai">Pemakaian AI</Heading>
        <div role="group" aria-label="Rentang waktu" className="flex gap-1 rounded-full border border-border bg-surface-alt p-1">
          {PERIODS.map((item) => (
            <button
              key={item.key}
              type="button"
              aria-pressed={period === item.key}
              onClick={() => setPeriod(item.key)}
              className="min-h-9 rounded-full px-4 text-sm font-medium text-text-secondary transition-colors hover:text-primary aria-pressed:bg-card aria-pressed:font-bold aria-pressed:text-primary aria-pressed:shadow-card"
            >
              {item.label}
            </button>
          ))}
        </div>
      </div>
      <div className={PANEL}>
        <Table className="min-w-[32rem]">
          <TableCaption className="sr-only">Pemakaian AI, {label}</TableCaption>
          <TableHeader className="bg-surface-alt">
            <TableRow className="hover:bg-transparent">
              <TableHead className={COL_HEAD}>Fitur</TableHead>
              {['Request', 'Dibatasi (429)', 'Galat', 'Token'].map((title) => (
                <TableHead key={title} className={cn(COL_HEAD, 'text-right')}>
                  {title}
                </TableHead>
              ))}
            </TableRow>
          </TableHeader>
          <TableBody>
            {ai[period].map((row) => (
              <TableRow key={row.feature}>
                <TableHead scope="row" className={ROW_HEAD}>
                  {row.feature}
                </TableHead>
                <TableCell className={cn(NUM, 'font-bold text-primary')}>{numberFormat.format(row.requests)}</TableCell>
                <TableCell className={cn(NUM, 'text-text-secondary')}>{numberFormat.format(row.rate_limited)}</TableCell>
                <TableCell className={cn(NUM, 'text-text-secondary')}>{numberFormat.format(row.errors)}</TableCell>
                <TableCell className={cn(NUM, 'font-bold text-primary')}>{numberFormat.format(row.tokens)}</TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </div>
      <p className="-mt-2 text-xs text-text-secondary">Hari dihitung dalam UTC. Token adalah jumlah token prompt dan jawaban.</p>
    </section>
  );
}

/** SCR-019 */
export default function Dashboard({ stats, min_group_size }: DashboardProps) {
  const { users, usage, crisis, kpi, ai } = stats;

  const totals = [
    { label: 'Akun terdaftar', value: users.registered },
    { label: 'Akun terverifikasi', value: users.verified },
    { label: 'Asesmen selesai', value: usage.assessments_total },
    { label: 'Mood Entry dibuat', value: usage.mood_entries },
    { label: 'Percakapan dimulai', value: usage.conversations },
  ];
  const crisisTotals = [
    { label: 'Total', value: crisis.total },
    { label: '30 hari terakhir', value: crisis.last_30_days },
    { label: 'Dari chat', value: crisis.rule },
    { label: 'Dari jawaban PFA', value: crisis.pfa_rule },
  ];

  return (
    <AdminShell title="Ringkasan" staggered>
      <header data-load>
        <h1 className="text-h1 leading-tight font-bold tracking-tight text-primary">Ringkasan</h1>
        <p className="mt-1 text-sm text-text-secondary">Angka agregat tanpa identitas.</p>
        <p role="note" className="mt-2 w-fit rounded-lg border border-border bg-surface-alt px-4 py-2 text-xs text-text-secondary">
          Angka di bawah {min_group_size} tampil sebagai &quot;&lt;{min_group_size}&quot; demi privasi, dan akun admin tidak dihitung.
        </p>
      </header>

      <div className="mt-8 flex flex-col gap-8">
        {users.empty ? (
          <div data-load className={cn(PANEL, 'flex flex-col items-center gap-3 px-6 py-8 text-center')}>
            <Users className="size-6 text-primary" aria-hidden="true" />
            <p className="max-w-sm text-sm text-text">Belum ada pengguna. Angka akan muncul setelah ada yang mendaftar.</p>
          </div>
        ) : null}

        <dl data-load className="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-border bg-border lg:grid-cols-5">
          {totals.map((item) => (
            <div key={item.label} className="bg-card p-4 last:col-span-2 lg:last:col-span-1">
              <dt className="text-sm text-text-secondary">{item.label}</dt>
              <dd className="mt-1 text-h2 leading-tight font-bold text-primary tabular-nums">{item.value}</dd>
            </div>
          ))}
        </dl>

        <section aria-labelledby="kpi" data-load className="flex flex-col gap-4">
          <Heading id="kpi">Indikator keberhasilan</Heading>
          <ul className="grid grid-cols-1 items-start gap-4 md:grid-cols-3">
            {kpi.map((item) => (
              <KpiCard key={item.code} item={item} minGroup={min_group_size} />
            ))}
          </ul>
        </section>

        <div className="grid grid-cols-1 items-start gap-8 lg:grid-cols-2 lg:gap-4">
          <section aria-labelledby="jenis" data-load className="flex min-w-0 flex-col gap-4">
            <Heading id="jenis">Asesmen selesai per jenis</Heading>
            {usage.assessments_by_type.length === 0 ? (
              <div className={cn(PANEL, 'flex flex-col items-center gap-2 px-6 py-8 text-center')}>
                <ClipboardList className="size-8 text-text-muted" aria-hidden="true" />
                <p className="text-sm text-text-secondary">Belum ada Asesmen yang selesai.</p>
              </div>
            ) : (
              <div className={PANEL}>
                <Table>
                  <TableCaption className="sr-only">Asesmen selesai per jenis</TableCaption>
                  <TableHeader className="bg-surface-alt">
                    <TableRow className="hover:bg-transparent">
                      <TableHead className={COL_HEAD}>Jenis asesmen</TableHead>
                      <TableHead className={cn(COL_HEAD, 'text-right')}>Selesai</TableHead>
                    </TableRow>
                  </TableHeader>
                  <TableBody>
                    {usage.assessments_by_type.map((row) => (
                      <TableRow key={row.name}>
                        <TableHead scope="row" className={ROW_HEAD}>
                          {row.name}
                        </TableHead>
                        <TableCell className={cn(NUM, 'font-bold text-primary')}>{row.total}</TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>
              </div>
            )}
          </section>

          <section aria-labelledby="krisis" data-load className="flex min-w-0 flex-col gap-4">
            <Heading id="krisis">Crisis Response terpicu</Heading>
            <div>
              <dl className="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-l-2 border-border border-l-destructive bg-border sm:grid-cols-4">
                {crisisTotals.map((item) => (
                  <div key={item.label} className="bg-card p-4">
                    <dt className="text-xs text-text-secondary">{item.label}</dt>
                    <dd className="mt-1 text-h2 leading-tight font-bold text-primary tabular-nums">{item.value}</dd>
                  </div>
                ))}
              </dl>
              <p className="mt-2 text-xs text-text-secondary">Hanya hitungan, tanpa isi pesan dan tanpa identitas.</p>
            </div>
          </section>
        </div>

        <AiUsage ai={ai} />
      </div>
    </AdminShell>
  );
}
