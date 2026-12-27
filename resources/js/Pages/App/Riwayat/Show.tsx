import { useEffect, useState, type FormEvent } from 'react';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import AppShell from '@/Layouts/AppShell';
import AiRecommendationCard from '@/Components/shared/AiRecommendationCard';
import ConsentDialog from '@/Components/shared/ConsentDialog';
import CrisisBanner from '@/Components/shared/CrisisBanner';
import FormField from '@/Components/shared/FormField';
import ResultMeter from '@/Components/shared/ResultMeter';
import { Alert, AlertDescription } from '@/Components/ui/alert';
import { Button } from '@/Components/ui/button';
import { Textarea } from '@/Components/ui/textarea';
import { severityOf, type SeverityLevel } from '@/lib/assessment';
import { needsConsent, type SharedConsentProps } from '@/lib/consent';
import { CRISIS_DUMMY_LABEL, telHref, type CrisisContact } from '@/lib/crisis';
import { useAiRecommendation } from '@/lib/useAiRecommendation';

type SubScale = {
  name: string;
  score: number;
  max_score: number;
  interpretation: string;
  severity_level: string;
  trigger_pfa: boolean;
  pfa_question: string | null;
  recommendation: string | null;
};

type ShowProps = {
  attempt: {
    id: number;
    assessment_name: string;
    completed_at: string;
    sub_scales: SubScale[];
    /** null = belum memutuskan; objek (boleh kosong) = sudah menjawab atau melewati. */
    context: Record<string, string> | null;
    /** Jawaban PFA terindikasi krisis (dihitung ulang server setiap halaman dibuka). */
    crisis: boolean;
    ai_recommendation: string | null;
    ai_summary: string | null;
  };
  max_answer_chars: number;
};

const LEVELS: SeverityLevel[] = ['normal', 'mild', 'moderate', 'severe'];

/** Sapaan mengikuti tingkat tertinggi di antara semua subskala. */
const OPENING: Record<SeverityLevel, [title: string, text: string]> = {
  normal: ['Sejauh ini kelihatannya cukup baik.', 'Tetap jaga dirimu, ya. Kamu bisa cek lagi kapan saja.'],
  mild: ['Sepertinya ada sedikit yang mengganjal.', 'Nggak apa-apa. Kasih dirimu ruang buat istirahat.'],
  moderate: [
    'Kedengarannya akhir-akhir ini cukup berat.',
    'Cerita ke orang yang kamu percaya atau profesional bisa membantu.',
  ],
  severe: [
    'Kedengarannya akhir-akhir ini berat banget.',
    'Kamu nggak harus hadapi ini sendirian. Ngobrol dengan profesional bisa sangat membantu.',
  ],
};

const SECTION = 'border-t border-border py-8 md:py-10';
const HEADING = 'text-xl font-bold text-text md:text-[1.375rem]';
const TEXT_LINK = 'inline-flex min-h-11 items-center font-semibold text-text underline underline-offset-4 hover:text-nav-hover';
const pillButton = 'rounded-full! px-5 text-sm';

/** Kontak pertama yang bernomor telepon, dari config `crisis_contacts`. */
function HelpBox() {
  const { crisisContacts = [] } = usePage<{ crisisContacts?: CrisisContact[] }>().props;
  const contact = crisisContacts.find((item) => item.phone);

  return (
    <section data-load aria-label="Bantuan profesional" className="mb-8 rounded-3xl bg-soft-peach p-6 md:mb-12 md:flex md:items-center md:justify-between md:gap-4 md:p-8">
      <div className="min-w-0">
        {contact ? (
          <>
            <p className="text-xs font-semibold text-text-secondary">Bisa dihubungi sekarang</p>
            <p className="mt-1 text-xl font-bold text-text md:text-[1.375rem]">
              {contact.name.replace(/\s*\(.*\)$/, '')} · {contact.phone}
            </p>
            {contact.dummy ? <p className="mt-1 text-xs text-text-secondary">{CRISIS_DUMMY_LABEL}</p> : null}
          </>
        ) : (
          <p className="font-bold text-text">Bicara dengan profesional</p>
        )}
      </div>
      <div className="mt-4 flex shrink-0 flex-wrap items-center gap-5 md:mt-0">
        {contact?.phone ? (
          <a href={telHref(contact.phone)} className="inline-flex min-h-11 items-center rounded-full bg-primary px-7 text-sm font-semibold text-on-primary hover:bg-nav-hover">
            Telepon
          </a>
        ) : null}
        {/* <a> biasa: Konsultasi adalah halaman Blade */}
        <a href="/konsultasi" className={`${TEXT_LINK} text-sm`}>
          {contact ? 'Lihat kontak lain' : 'Lihat halaman Konsultasi'}
        </a>
      </div>
    </section>
  );
}

/** SCR-014. `key` memastikan state Rekomendasi AI tidak terbawa antar hasil. */
export default function Show(props: ShowProps) {
  return <ShowContent key={props.attempt.id} {...props} />;
}

function ShowContent({ attempt, max_answer_chars }: ShowProps) {
  const consent = usePage<SharedConsentProps>().props.consent ?? null;
  const [consentOpen, setConsentOpen] = useState(false);

  const pfaItems = attempt.sub_scales.filter((item) => item.trigger_pfa && item.pfa_question);
  const answerUrl = `/app/riwayat/${attempt.id}/konteks`;

  const form = useForm<{ answers: Record<string, string> }>({
    answers: Object.fromEntries(pfaItems.map((item) => [item.name, ''])),
  });
  const errors = form.errors as Partial<Record<string, string>>;
  const hasErrors = Object.keys(form.errors).length > 0;

  useEffect(() => {
    if (hasErrors) {
      document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
    }
  }, [hasErrors]);

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    form.post(answerUrl, { preserveScroll: true });
  };

  const skip = () => {
    router.post(
      answerUrl,
      { answers: Object.fromEntries(pfaItems.map((item) => [item.name, ''])) },
      { preserveScroll: true },
    );
  };

  const savedAnswers = Object.entries(attempt.context ?? {}).filter(([, text]) => text);
  const highest = attempt.sub_scales.reduce(
    (max, item) => Math.max(max, LEVELS.indexOf(severityOf(item.severity_level))),
    0,
  );
  const level: SeverityLevel = attempt.crisis ? 'severe' : LEVELS[highest];
  const [openingTitle, openingText] = OPENING[level];
  const multiple = attempt.sub_scales.length > 1;
  const showForm = pfaItems.length > 0 && attempt.context === null;
  const recommendations = attempt.sub_scales.filter((item) => item.recommendation);

  // Rekomendasi AI (FR-010): hanya bila tidak terindikasi krisis, consent lengkap, dan langkah PFA sudah diputuskan.
  const consentDone = consent?.complete ?? false;
  const pfaPending = pfaItems.length > 0 && attempt.context === null;
  const saved = attempt.ai_recommendation
    ? { recommendation: attempt.ai_recommendation, summary: attempt.ai_summary }
    : null;
  const { state: ai, retry } = useAiRecommendation(
    attempt.id,
    attempt.crisis ? null : saved,
    !attempt.crisis && consentDone && !pfaPending,
  );

  // Kotak Rekomendasi AI selalu di tempat yang sama selama AI relevan; hanya isinya yang berganti (TASK-056).
  const aiPhase = attempt.crisis
    ? null
    : ai.status === 'ready'
      ? 'ready'
      : !consentDone
        ? consent !== null
          ? 'consent'
          : null
        : pfaPending
          ? 'context'
          : ai.status === 'error'
            ? 'error'
            : 'loading';
  // Rekomendasi statis tetap muncul sebagai cadangan bila AI tidak tampil, tapi tidak selagi AI menyusun atau sudah siap
  // (kartu AI sudah menjadi tempat rekomendasi), dan selalu di bawah kotak AI sehingga kotak itu tidak bergeser.
  const showStatic = recommendations.length > 0 && aiPhase !== 'loading' && aiPhase !== 'ready';

  return (
    <AppShell title="Hasil asesmen" staggered>
      <div className="mx-auto w-full max-w-[39.5rem] min-w-0 md:pt-10">
        <header data-load className="mb-8 md:mb-12">
          <p className="text-xs text-text-secondary md:text-sm">
            {attempt.assessment_name} · {attempt.completed_at.split(',')[0]}
          </p>
          <h1 className="mt-4 text-[2rem] leading-tight font-extrabold tracking-tight text-text md:text-[2.875rem] md:leading-[1.2]">
            {openingTitle}
          </h1>
          <p className="mt-4 leading-relaxed text-text-secondary md:text-xl">{openingText}</p>
        </header>

        {attempt.crisis ? (
          <div data-load className="mb-8 md:mb-12">
            <CrisisBanner />
          </div>
        ) : level === 'severe' ? (
          <HelpBox />
        ) : null}

        <div className="min-w-0">
          <section data-load aria-labelledby="hasil-title" className={SECTION}>
            <h2 id="hasil-title" className={HEADING}>Hasilmu</h2>
            <ul className="mt-4 space-y-6">
              {attempt.sub_scales.map((item) => (
                <li key={item.name}>
                  {multiple ? <p className="text-sm text-text-secondary">{item.name}</p> : null}
                  <div className="mb-3 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                    <h3 className="text-base font-bold text-text md:text-lg">{item.interpretation}</h3>
                    <p className="text-sm text-text" aria-hidden="true">
                      Skor {item.score} dari {item.max_score}
                    </p>
                  </div>
                  <ResultMeter
                    subScale={item.name}
                    score={item.score}
                    maxScore={item.max_score}
                    interpretation={item.interpretation}
                  />
                </li>
              ))}
            </ul>
            <p className="mt-4 text-sm text-text-secondary">Ini gambaran awal, bukan diagnosis.</p>
          </section>

          {showForm ? (
            <section data-load aria-labelledby="pfa-title" className={SECTION}>
              <h2 id="pfa-title" className={HEADING}>Mau cerita sedikit tentang konteksnya?</h2>
              <p className="mt-2 mb-5 text-sm text-text-secondary">
                Boleh dijawab, boleh dilewati. Jawabanmu membantu saran terasa lebih sesuai.
              </p>

              <form onSubmit={submit} noValidate className="flex flex-col gap-5">
                {errors.answers ? (
                  <Alert variant="destructive">
                    <AlertDescription>{errors.answers}</AlertDescription>
                  </Alert>
                ) : null}

                <div className="space-y-4">
                  {pfaItems.map((item, index) => {
                    const key = `answers.${item.name}`;
                    const value = form.data.answers[item.name] ?? '';
                    return (
                      <FormField
                        key={item.name}
                        id={`pfa-${index}`}
                        label={`${item.name}: ${item.pfa_question}`}
                        error={errors[key]}
                        hint={`${value.length}/${max_answer_chars} karakter`}
                        compact
                      >
                        {(control) => (
                          <Textarea
                            {...control}
                            name={key}
                            maxLength={max_answer_chars}
                            value={value}
                            className="min-h-20! rounded-xl! text-sm"
                            onChange={(event) =>
                              form.setData('answers', { ...form.data.answers, [item.name]: event.target.value })
                            }
                          />
                        )}
                      </FormField>
                    );
                  })}
                </div>

                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                  <Button type="button" variant="outline" className={pillButton} onClick={skip} disabled={form.processing}>
                    Lewati
                  </Button>
                  <Button type="submit" className={pillButton} disabled={form.processing}>
                    {form.processing ? 'Memproses...' : 'Simpan jawaban'}
                  </Button>
                </div>
              </form>
            </section>
          ) : null}

          {savedAnswers.length > 0 ? (
            <section data-load aria-labelledby="saved-title" className={SECTION}>
              <h2 id="saved-title" className={HEADING}>Yang kamu ceritakan</h2>
              {savedAnswers.map(([name, text]) => (
                <div key={name} className="mt-3">
                  {multiple ? <p className="text-sm text-text-secondary">{name}</p> : null}
                  <p className="leading-relaxed break-words whitespace-pre-wrap text-text md:text-lg">{text}</p>
                </div>
              ))}
            </section>
          ) : null}

          {aiPhase === 'ready' && ai.status === 'ready' ? (
            <div data-load className={SECTION}>
              <AiRecommendationCard
                phase="ready"
                recommendation={ai.recommendation}
                summary={ai.summary}
                animate={ai.fresh}
              />
            </div>
          ) : aiPhase === 'error' && ai.status === 'error' ? (
            <div data-load className={SECTION}>
              <AiRecommendationCard phase="error" message={ai.message} retryable={ai.retryable} onRetry={() => void retry()} />
            </div>
          ) : aiPhase === 'consent' ? (
            <div data-load className={SECTION}>
              <AiRecommendationCard phase="consent" onEnable={() => setConsentOpen(true)} />
            </div>
          ) : aiPhase === 'context' ? (
            <div data-load className={SECTION}>
              <AiRecommendationCard phase="context" />
            </div>
          ) : aiPhase === 'loading' ? (
            <div data-load className={SECTION}>
              <AiRecommendationCard phase="loading" />
            </div>
          ) : null}

          {showStatic ? (
            <section data-load aria-labelledby="rec-title" className={SECTION}>
              <h2 id="rec-title" className={HEADING}>{aiPhase === null ? 'Saran untukmu' : 'Saran umum'}</h2>
              <ul className="mt-4 space-y-4">
                {recommendations.map((item) => (
                  <li key={item.name}>
                    {multiple ? <p className="text-sm font-semibold text-text">{item.name}</p> : null}
                    <p className="leading-relaxed text-text-secondary">{item.recommendation}</p>
                  </li>
                ))}
              </ul>
            </section>
          ) : null}

          <nav data-load aria-label="Langkah berikutnya" className="flex flex-wrap gap-x-8 gap-y-2 border-t border-border pt-6 text-sm md:pt-8 md:text-base">
            <Link href="/dashboard" className={TEXT_LINK}>Kembali ke beranda</Link>
            <Link href="/app/riwayat" className={TEXT_LINK}>Riwayat asesmen</Link>
            {level !== 'severe' ? <a href="/konsultasi" className={TEXT_LINK}>Bicara dengan profesional</a> : null}
          </nav>
        </div>
      </div>

      <ConsentDialog
        open={consentOpen && needsConsent(consent)}
        onDecline={() => setConsentOpen(false)}
        onComplete={() => setConsentOpen(false)}
      />
    </AppShell>
  );
}
