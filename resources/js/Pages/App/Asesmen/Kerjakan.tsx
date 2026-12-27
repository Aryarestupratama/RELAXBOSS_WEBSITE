import { useEffect, useRef, useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import ConfirmLeaveDialog from '@/Components/shared/ConfirmLeaveDialog';
import LikertScale, { type LikertOption } from '@/Components/shared/LikertScale';
import Toaster from '@/Components/shared/Toaster';
import { Alert, AlertDescription } from '@/Components/ui/alert';

type Question = {
  id: number;
  text: string;
};

type KerjakanProps = {
  assessment: {
    slug: string;
    name: string;
    instructions: string | null;
    options: LikertOption[];
    questions: Question[];
  };
};

type PendingVisit = {
  url: string;
  method: 'get' | 'post' | 'put' | 'patch' | 'delete';
};

/** SCR-013. Jawaban hanya di state lokal sampai "Lihat hasil"; skor dihitung di server (FR-007). */
export default function Kerjakan({ assessment }: KerjakanProps) {
  const { questions, options } = assessment;
  const total = questions.length;

  const form = useForm<{ answers: Record<number, number> }>({ answers: {} });
  const errors = form.errors as Partial<Record<string, string>>;

  const [index, setIndex] = useState(0);
  const [back, setBack] = useState(false); // arah geser pertanyaan
  const [pending, setPending] = useState<PendingVisit | null>(null);
  const headingRef = useRef<HTMLHeadingElement>(null);
  const allowLeave = useRef(false);
  const mounted = useRef(false);

  const question = questions[index];
  const answeredCount = Object.keys(form.data.answers).length;
  const current = form.data.answers[question.id] ?? null;
  const isLast = index === total - 1;
  const hasProgress = answeredCount > 0 && !allowLeave.current;

  // Pindah butir: fokus ke teks butir agar keyboard dan pembaca layar mengikuti.
  useEffect(() => {
    if (mounted.current) {
      headingRef.current?.focus();
    } else {
      mounted.current = true;
    }
  }, [index]);

  // Peringatan sebelum keluar lewat navigasi di dalam aplikasi.
  useEffect(() => {
    return router.on('before', (event) => {
      if (allowLeave.current || answeredCount === 0) {
        return;
      }
      const visit = event.detail.visit;
      setPending({ url: visit.url.href, method: visit.method });
      return false;
    });
  }, [answeredCount]);

  // Peringatan bawaan browser saat tab ditutup atau dimuat ulang.
  useEffect(() => {
    if (!hasProgress) {
      return;
    }
    const handler = (event: BeforeUnloadEvent) => {
      event.preventDefault();
    };
    window.addEventListener('beforeunload', handler);
    return () => window.removeEventListener('beforeunload', handler);
  }, [hasProgress]);

  const choose = (value: number) => {
    form.setData('answers', { ...form.data.answers, [question.id]: value });
  };

  const submit = () => {
    allowLeave.current = true;
    form.post(`/app/asesmen/${assessment.slug}/hasil`, {
      onError: () => {
        allowLeave.current = false;
      },
    });
  };

  const leave = () => {
    if (!pending) {
      return;
    }
    allowLeave.current = true;
    const target = pending;
    setPending(null);
    router.visit(target.url, { method: target.method });
  };

  const PILL =
    'inline-flex min-h-12 items-center justify-center rounded-full bg-primary px-8 font-semibold text-on-primary transition-colors hover:bg-nav-hover disabled:opacity-50';
  const TOP_LINK = 'inline-flex min-h-11 items-center text-sm font-medium text-text-secondary hover:text-nav-hover';

  return (
    <>
      <Head title={`${assessment.name} | RelaxBoss`} />
      <Toaster />
      <div className="flex min-h-dvh flex-col overflow-x-clip bg-background px-5">
        {/* Layar fokus: tanpa navigasi utama, hanya Keluar, kemajuan, dan Bantuan. */}
        <header className="mx-auto flex w-full max-w-[66rem] flex-wrap items-center justify-between gap-x-4 pt-1 md:flex-nowrap md:pt-3">
          <Link href={`/app/asesmen/${assessment.slug}`} className={TOP_LINK}>
            Keluar
          </Link>
          <p className="text-xs text-text-secondary md:order-3 md:hidden" aria-hidden="true">
            {index + 1} dari {total}
          </p>
          <div className="order-last flex w-full items-center gap-3 md:order-none md:w-auto">
            <div
              role="progressbar"
              aria-label="Kemajuan pengerjaan"
              aria-valuemin={1}
              aria-valuemax={total}
              aria-valuenow={index + 1}
              aria-valuetext={`Pertanyaan ${index + 1} dari ${total}`}
              className="h-1.5 w-full overflow-hidden rounded-full bg-surface-alt md:w-[24.5rem]"
            >
              <div className="h-full rounded-full bg-primary transition-[width] duration-450" style={{ width: `${((index + 1) / total) * 100}%` }} />
            </div>
            <p className="hidden shrink-0 text-xs text-text-secondary md:block" aria-hidden="true">
              {index + 1} dari {total}
            </p>
          </div>
          <a href="/konsultasi" className={TOP_LINK}>
            Bantuan
          </a>
        </header>

        <main id="konten" className="mx-auto flex w-full max-w-[37rem] flex-1 flex-col pt-7 pb-6 md:justify-center md:py-12">
          {errors.answers ? (
            <Alert variant="destructive" className="mb-4">
              <AlertDescription>{errors.answers}</AlertDescription>
            </Alert>
          ) : null}

          {assessment.instructions ? (
            <p className="text-sm leading-relaxed text-text-secondary md:text-base">{assessment.instructions}</p>
          ) : null}
          <h1
            key={question.id}
            ref={headingRef}
            tabIndex={-1}
            className={`mt-3 text-h1 leading-tight font-extrabold tracking-tight outline-none md:mt-4 ${back ? 'anim-prev' : 'anim-next'}`}
          >
            {question.text}
          </h1>

          <div key={`opsi-${question.id}`} className={`mt-8 md:mt-10 ${back ? 'anim-prev' : 'anim-next'}`}>
            <LikertScale
              key={question.id}
              name={`butir-${question.id}`}
              legend={question.text}
              options={options}
              value={current}
              onChange={choose}
              disabled={form.processing}
            />
          </div>

          <div className="mt-auto flex flex-col-reverse gap-2 pt-8 md:mt-0 md:flex-row md:items-center md:justify-between md:pt-10">
            {index > 0 ? (
              <button
                type="button"
                className="inline-flex min-h-11 items-center justify-center font-semibold text-text underline underline-offset-4 hover:text-nav-hover disabled:opacity-50"
                onClick={() => {
                  setBack(true);
                  setIndex(index - 1);
                }}
                disabled={form.processing}
              >
                Sebelumnya
              </button>
            ) : (
              <span className="hidden md:block" />
            )}
            <button
              type="button"
              className={PILL}
              onClick={
                isLast
                  ? submit
                  : () => {
                      setBack(false);
                      setIndex(index + 1);
                    }
              }
              disabled={current === null || form.processing}
            >
              {isLast ? (form.processing ? 'Memproses...' : 'Lihat hasil') : 'Lanjut'}
            </button>
          </div>
        </main>
      </div>

      <ConfirmLeaveDialog
        open={pending !== null}
        title="Keluar dari asesmen?"
        description="Jawabanmu belum tersimpan. Yakin ingin keluar?"
        stayLabel="Lanjut mengerjakan"
        leaveLabel="Keluar"
        onStay={() => setPending(null)}
        onLeave={leave}
      />
    </>
  );
}
