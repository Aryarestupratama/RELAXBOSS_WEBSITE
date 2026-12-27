import { Link } from '@inertiajs/react';
import { ChevronDown, ChevronLeft } from 'lucide-react';
import AppShell from '@/Layouts/AppShell';

type ShowProps = {
  assessment: {
    slug: string;
    name: string;
    headline: string | null;
    description: string;
    instructions: string | null;
    sub_scales: string[];
    options: string[];
    creator: string | null;
    validated_date: string | null;
    estimated_minutes: number;
    question_count: number;
    source: string | null;
    validated_by: string | null;
    is_demo: boolean;
  };
};

/** Detail Asesmen sebelum mengerjakan (setara SCR-002 untuk pengguna yang sudah masuk). */
export default function Show({ assessment }: ShowProps) {
  const { headline, name, question_count: count, estimated_minutes: minutes } = assessment;
  const validation = [assessment.validated_by, assessment.validated_date].filter(Boolean).join(' · ');
  // Hanya baris yang datanya terisi yang tampil; klaim sumber dan validasi mengikuti RULE-049.
  const rows = [
    ['Yang diukur', assessment.description],
    ['Aspek yang dinilai', assessment.sub_scales.join(', ')],
    ['Cara mengerjakan', assessment.instructions],
    ['Pilihan jawaban', assessment.options.join(', ')],
    ['Sumber dan izin', assessment.source],
    ['Pembuat', assessment.creator],
    ['Divalidasi oleh', validation],
    ['Catatan', 'Alat skrining, bukan alat diagnosis.'],
  ].filter((row): row is [string, string] => Boolean(row[1]));

  return (
    <AppShell title={name} wide staggered>
      <div className="mx-auto max-w-[39.5rem] md:pt-8">
        <Link href="/app/asesmen" data-load className="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-text-secondary hover:text-nav-hover">
          <ChevronLeft className="size-4" aria-hidden="true" />
          Semua asesmen
        </Link>

        <header data-load className="mt-4 md:mt-8">
          {headline ? <p className="mb-3 text-[0.8125rem] font-semibold text-text-secondary md:text-sm">{name}</p> : null}
          <h1 className="text-[2.125rem] leading-tight font-extrabold tracking-tight md:text-[3.125rem] md:leading-[1.2]">{headline ?? name}</h1>
          <p className="mt-4 text-base leading-relaxed text-text-secondary md:mt-5 md:text-xl">
            {count} pertanyaan{headline ? ' tentang dua minggu terakhirmu' : ''}. Sekitar {minutes} menit, dan nggak ada jawaban benar atau salah.
          </p>
          {assessment.is_demo ? (
            <p className="mt-3 text-sm text-text-secondary">Instrumen contoh untuk pengembangan, bukan asesmen yang sebenarnya.</p>
          ) : null}
          <Link
            href={`/app/asesmen/${assessment.slug}/kerjakan`}
            className="mt-8 flex min-h-13 items-center justify-center rounded-full bg-primary px-10 text-base font-semibold text-on-primary shadow-lift transition-colors hover:bg-nav-hover md:mt-10 md:inline-flex md:min-h-14 md:text-lg"
          >
            Mulai
          </Link>
          <p className="mt-4 text-sm text-text-secondary md:mt-6">Hasilnya gambaran awal, bukan diagnosis.</p>
        </header>

        <details data-load className="group mt-10 border-t border-border md:mt-14">
          <summary className="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 text-lg font-bold text-text [&::-webkit-details-marker]:hidden">
            Tentang instrumen ini
            <ChevronDown className="size-4 shrink-0 transition-transform group-open:rotate-180" aria-hidden="true" />
          </summary>
          <dl>
            {rows.map(([term, value]) => (
              <div key={term} className="border-t border-border py-4 md:grid md:grid-cols-[12.75rem_minmax(0,1fr)]">
                <dt className="text-sm text-text-secondary">{term}</dt>
                <dd className="mt-1 leading-relaxed break-words text-text md:mt-0">{value}</dd>
              </div>
            ))}
          </dl>
        </details>
      </div>
    </AppShell>
  );
}
