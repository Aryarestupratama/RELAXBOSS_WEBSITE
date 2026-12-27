import AdminShell from '@/Layouts/AdminShell';
import MonitoringMeta from '@/Components/shared/MonitoringMeta';
import { Badge } from '@/Components/ui/badge';
import { Table, TableBody, TableCaption, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table';
import { formatDate, type SubScaleResult } from '@/lib/adminMonitoring';
import { cn } from '@/lib/utils';

type AsesmenShowProps = {
  attempt: {
    pseudo_id: string;
    date: string;
    assessment: string;
    sub_scales: SubScaleResult[];
    recommendation: string | null;
  };
};

const HEAD = 'h-8 px-4 text-xs font-bold tracking-normal text-text';

/**
 * SCR-022, detail hasil Asesmen: hasil per subskala dan Rekomendasi AI. Tanpa jawaban per butir dan tanpa
 * jawaban PFA (RULE-042). Membuka halaman ini sudah tercatat di server.
 */
export default function AsesmenShow({ attempt }: AsesmenShowProps) {
  return (
    <AdminShell title={`Hasil ${attempt.pseudo_id}`} staggered>
      <div className="mx-auto w-full max-w-[44.5rem] space-y-6">
        <MonitoringMeta
          backHref="/admin/monitoring/asesmen"
          title={
            <>
              Hasil <span className="font-mono">{attempt.pseudo_id}</span>
            </>
          }
        >
          {attempt.assessment} · {formatDate(attempt.date)}
        </MonitoringMeta>

        <p data-load className="rounded-xl border border-border bg-surface-alt px-4 py-2 text-xs text-text-secondary">
          Jawaban per butir dan jawaban PFA tidak ditampilkan untuk admin.
        </p>

        <section data-load aria-labelledby="hasil-subskala">
          <h2 id="hasil-subskala" className="mb-2 text-h3 leading-snug font-bold tracking-tight">
            Hasil per subskala
          </h2>
          <div className="overflow-hidden rounded-xl border border-border">
            <Table>
              <TableCaption className="sr-only">Hasil per subskala</TableCaption>
              <TableHeader>
                <TableRow className="bg-surface-alt hover:bg-surface-alt">
                  <TableHead className={HEAD}>Subskala</TableHead>
                  <TableHead className={HEAD}>Skor</TableHead>
                  <TableHead className={HEAD}>Tingkat</TableHead>
                  <TableHead className={HEAD}>Interpretasi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {attempt.sub_scales.map((scale) => (
                  <TableRow key={scale.name}>
                    <TableHead scope="row" className="h-auto px-4 py-3 text-sm font-medium whitespace-normal text-text">
                      {scale.name}
                    </TableHead>
                    <TableCell className="px-4 tabular-nums">{scale.score}</TableCell>
                    <TableCell className="px-4">
                      <Badge variant="outline" className={cn(['Sedang', 'Berat'].includes(scale.severity) && 'text-warning')}>
                        {scale.severity}
                      </Badge>
                    </TableCell>
                    <TableCell className="px-4 whitespace-normal text-text-secondary">{scale.interpretation}</TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </div>
        </section>

        <section data-load aria-labelledby="rekomendasi-ai">
          <h2 id="rekomendasi-ai" className="mb-2 text-h3 leading-snug font-bold tracking-tight">
            Rekomendasi AI
          </h2>
          <p className="border-y border-border bg-surface-alt/60 p-4 text-sm break-words whitespace-pre-wrap">
            {attempt.recommendation ?? 'Belum ada Rekomendasi AI untuk hasil ini.'}
          </p>
        </section>
      </div>
    </AdminShell>
  );
}
