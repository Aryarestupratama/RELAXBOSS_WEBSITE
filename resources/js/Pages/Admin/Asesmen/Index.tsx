import { Link } from '@inertiajs/react';
import AdminShell from '@/Layouts/AdminShell';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Table, TableBody, TableCaption, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table';
import { SOFT_PILL } from '@/lib/adminTable';

type AssessmentRow = {
  id: number;
  slug: string;
  name: string;
  is_active: boolean;
  is_demo: boolean;
  is_validated: boolean;
  question_count: number;
  rule_count: number;
  attempts: string;
  sort_order: number;
};

type IndexProps = {
  assessments: AssessmentRow[];
};

const HEAD = 'h-8 px-4 text-xs font-bold tracking-normal text-text';

function StatusBadges({ assessment }: { assessment: AssessmentRow }) {
  return (
    <span className="flex flex-wrap gap-1.5">
      <Badge variant={assessment.is_active ? 'mint' : 'secondary'}>{assessment.is_active ? 'Aktif' : 'Nonaktif'}</Badge>
      {assessment.is_demo ? <Badge variant="lavender">Contoh</Badge> : null}
      {assessment.is_validated ? <Badge variant="sky">Tervalidasi</Badge> : null}
    </span>
  );
}

function Name({ assessment }: { assessment: AssessmentRow }) {
  return (
    <span className="min-w-0">
      <span className="block text-sm font-semibold">{assessment.name}</span>
      <span className="block text-xs font-normal text-text-secondary">{assessment.slug}</span>
    </span>
  );
}

function EditButton({ assessment }: { assessment: AssessmentRow }) {
  return (
    <Button asChild variant="outline" className={SOFT_PILL}>
      <Link href={`/admin/asesmen/${assessment.id}/ubah`} aria-label={`Ubah ${assessment.name}`}>
        Ubah
      </Link>
    </Button>
  );
}

/** SCR-020: daftar Instrumen. Hanya definisi; tidak ada jawaban atau hasil pengguna. */
export default function Index({ assessments }: IndexProps) {
  const total = assessments.length;
  const active = assessments.filter((assessment) => assessment.is_active).length;

  return (
    <AdminShell title="Asesmen" staggered>
      <header data-load className="flex flex-col items-start gap-3 md:flex-row md:justify-between">
        <div>
          <h1 className="text-h1 leading-tight font-bold tracking-tight">Asesmen</h1>
          <p className="mt-1 text-sm text-text-secondary">Kelola Instrumen, butir, pilihan jawaban, pengali, dan aturan skor.</p>
        </div>
        <Button asChild className="rounded-full! px-5 text-sm">
          <Link href="/admin/asesmen/baru">Asesmen baru</Link>
        </Button>
      </header>

      <p data-load className="mt-4 text-sm text-text-secondary tabular-nums">
        Total Instrumen {total} · Aktif {active} · Nonaktif {total - active}
      </p>

      <section data-load aria-labelledby="daftar-judul" className="mt-8">
        <h2 id="daftar-judul" className="mb-3 text-h3 leading-snug font-bold tracking-tight">
          Daftar Instrumen
        </h2>

        {total === 0 ? (
          <p className="rounded-xl border border-border p-8 text-center text-sm">Belum ada Asesmen. Buat yang pertama, ya.</p>
        ) : (
          <>
            <div className="hidden overflow-hidden rounded-xl border border-border md:block">
              <Table>
                <TableCaption className="sr-only">Daftar Instrumen Asesmen</TableCaption>
                <TableHeader>
                  <TableRow className="bg-surface-alt hover:bg-surface-alt">
                    <TableHead className={HEAD}>Asesmen</TableHead>
                    <TableHead className={HEAD}>Status</TableHead>
                    <TableHead className={`${HEAD} text-right`}>Butir</TableHead>
                    <TableHead className={`${HEAD} text-right`}>Aturan</TableHead>
                    <TableHead className={`${HEAD} text-right`}>Dikerjakan</TableHead>
                    <TableHead className={`${HEAD} text-right`}>Aksi</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {assessments.map((assessment) => (
                    <TableRow key={assessment.id}>
                      <TableHead scope="row" className="h-auto px-4 py-3 whitespace-normal text-text">
                        <Name assessment={assessment} />
                      </TableHead>
                      <TableCell className="px-4">
                        <StatusBadges assessment={assessment} />
                      </TableCell>
                      <TableCell className="px-4 text-right font-semibold tabular-nums">{assessment.question_count}</TableCell>
                      <TableCell className="px-4 text-right font-semibold tabular-nums">{assessment.rule_count}</TableCell>
                      <TableCell className="px-4 text-right font-semibold tabular-nums">{assessment.attempts}</TableCell>
                      <TableCell className="px-4 text-right">
                        <EditButton assessment={assessment} />
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>

            <ul className="space-y-3 md:hidden">
              {assessments.map((assessment) => (
                <li key={assessment.id} className="rounded-xl border border-border p-4">
                  <div className="flex items-start justify-between gap-3">
                    <Name assessment={assessment} />
                    <StatusBadges assessment={assessment} />
                  </div>
                  <dl className="mt-3 grid grid-cols-3 gap-3 border-t border-border pt-2">
                    {[
                      ['Butir', assessment.question_count],
                      ['Aturan', assessment.rule_count],
                      ['Dikerjakan', assessment.attempts],
                    ].map(([label, value]) => (
                      <div key={label}>
                        <dt className="text-xs text-text-secondary">{label}</dt>
                        <dd className="text-sm font-bold tabular-nums">{value}</dd>
                      </div>
                    ))}
                  </dl>
                  <div className="mt-3 flex justify-end">
                    <EditButton assessment={assessment} />
                  </div>
                </li>
              ))}
            </ul>
          </>
        )}

        <p className="mt-2 text-xs text-text-secondary">
          Instrumen tidak dihapus, hanya dinonaktifkan, dan jumlah pengerjaan di bawah 5 tampil sebagai &quot;&lt;5&quot;.
        </p>
      </section>
    </AdminShell>
  );
}
