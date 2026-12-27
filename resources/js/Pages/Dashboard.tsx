import { useState, type CSSProperties, type FormEvent } from 'react';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import AppShell from '@/Layouts/AppShell';
import ConsentDialog from '@/Components/shared/ConsentDialog';
import { needsConsent, type SharedConsentProps } from '@/lib/consent';
import { moodImage, type MoodValue } from '@/lib/mood';
import { CHAT_DRAFT_KEY } from '@/lib/relaxmate';
import { useStartConversation } from '@/lib/useStartConversation';

type DashboardProps = {
  first_name: string;
  week: { day: string; level: number | null; is_today: boolean }[];
  last_attempt: { completed_at: string } | null;
  article: { slug: string; title: string } | null;
};

const MOODS: { value: MoodValue; label: string; selected: string }[] = [
  { value: 1, label: 'Berat banget', selected: 'has-checked:bg-mood-1/15' },
  { value: 2, label: 'Lagi sedih', selected: 'has-checked:bg-mood-2/20' },
  { value: 3, label: 'Biasa aja', selected: 'has-checked:bg-mood-3/20' },
  { value: 4, label: 'Cukup baik', selected: 'has-checked:bg-mood-4/20' },
  { value: 5, label: 'Senang', selected: 'has-checked:bg-mood-5/25' },
];

const PILL = 'inline-flex min-h-12 items-center justify-center rounded-full bg-primary px-8 font-semibold text-on-primary transition-colors hover:bg-nav-hover disabled:opacity-50';
const TEXT_LINK = 'inline-flex min-h-11 items-center font-semibold text-text underline underline-offset-4 hover:text-nav-hover';
const HEADING = 'text-h2 font-extrabold tracking-tight';

/** SCR-011 */
export default function Dashboard({ first_name, week, last_attempt, article }: DashboardProps) {
  const form = useForm<{ mood: MoodValue | null }>({ mood: null });
  const moodError = (form.errors as Partial<Record<string, string>>).mood;

  const consent = usePage<SharedConsentProps>().props.consent ?? null;
  const [consentOpen, setConsentOpen] = useState(false);
  const { starting, start } = useStartConversation(consent, () => setConsentOpen(true));
  const [story, setStory] = useState('');

  const saveMood = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    form.post('/app/mood', { preserveScroll: true });
  };

  const tell = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (!needsConsent(consent) && story.trim() !== '') {
      sessionStorage.setItem(CHAT_DRAFT_KEY, story.trim());
    }
    start();
  };

  return (
    <AppShell title="Dashboard" wide staggered>
      <div className="mx-auto max-w-[62rem]">
        <section data-load className="pt-4 text-center md:pt-12" aria-labelledby="judul-sapa">
          <h1 id="judul-sapa" className="text-hero leading-tight font-extrabold tracking-tight">
            Halo, {first_name}.
          </h1>
          <p id="tanya-mood" className="mt-2 text-h3 text-text-secondary">Hari ini rasanya gimana?</p>

          <form onSubmit={saveMood} noValidate>
            <div
              role="radiogroup"
              aria-labelledby="tanya-mood"
              data-slide="mood"
              style={{ '--tint': form.data.mood ? `color-mix(in srgb, var(--mood-${form.data.mood}) 18%, transparent)` : 'transparent' } as CSSProperties} className="mt-6 flex flex-wrap justify-center gap-3 md:mt-10 md:gap-7">
              {MOODS.map(({ value, label, selected }) => (
                <label
                  key={value}
                  className={`flex cursor-pointer flex-col items-center gap-2 rounded-2xl border-2 border-transparent px-2.5 py-3 text-xs text-text-secondary transition-colors has-checked:border-primary has-checked:font-semibold has-checked:text-text has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ring md:w-31 md:gap-4 md:py-4 md:text-sm ${selected}`}
                >
                  <input
                    type="radio"
                    name="mood"
                    value={value}
                    className="sr-only"
                    checked={form.data.mood === value}
                    onChange={() => form.setData('mood', value)}
                  />
                  <img src={moodImage(value)} width={360} height={360} alt="" className="size-12 object-contain md:size-20" />
                  {label}
                </label>
              ))}
            </div>
            {moodError ? <p role="alert" className="mt-3 text-sm text-destructive">{moodError}</p> : null}
            <div className="mt-5 flex items-center justify-center gap-5 md:mt-8 md:gap-6">
              <button type="submit" className={PILL} disabled={form.data.mood === null || form.processing}>
                {form.processing ? 'Memproses...' : 'Simpan'}
              </button>
              <Link href={form.data.mood === null ? '/app/mood/tulis' : `/app/mood/tulis?mood=${form.data.mood}`} className={TEXT_LINK}>
                Tambah cerita
              </Link>
            </div>
          </form>
        </section>

        <div className="mt-10 grid gap-5 md:mt-20 lg:grid-cols-[minmax(0,1fr)_25rem] lg:gap-6">
          <section data-load className="flex flex-col rounded-3xl bg-soft-lavender/70 p-6 md:p-8" aria-labelledby="judul-cerita">
            <h2 id="judul-cerita" className={HEADING}>Cerita ke RelaxMate</h2>
            <p className="mt-2 text-text-secondary text-base">Mau cerita sebentar?</p>
            <form onSubmit={tell} className="mt-auto pt-6">
              <div className="flex items-center gap-2 rounded-2xl bg-card py-1.5 pr-3 pl-4 focus-within:ring-2 focus-within:ring-ring">
                <label htmlFor="cerita" className="sr-only">Ceritamu</label>
                <input
                  id="cerita"
                  value={story}
                  onChange={(event) => setStory(event.target.value)}
                  placeholder="Tulis di sini..."
                  autoComplete="off"
                  className="min-h-11 min-w-0 flex-1 bg-transparent outline-none placeholder:text-text-muted"
                />
                <button type="submit" disabled={starting} aria-label="Mulai percakapan" className="grid size-9 shrink-0 place-items-center rounded-full bg-primary text-on-primary hover:bg-nav-hover disabled:opacity-50">
                  <ArrowRight className="size-4" aria-hidden="true" />
                </button>
              </div>
            </form>
          </section>

          <section data-load className="rounded-3xl border border-border bg-card p-6 md:p-8" aria-labelledby="judul-minggu">
            <div className="flex items-center justify-between gap-3">
              <h2 id="judul-minggu" className="text-h2 font-extrabold tracking-tight">Minggumu</h2>
              <Link href="/app/mood" className={`${TEXT_LINK} text-sm`}>Lihat pola</Link>
            </div>
            <ul className="mt-6 grid grid-cols-7 gap-1 text-center md:mt-12">
              {week.map(({ day, level, is_today }) => (
                <li key={day} className="flex flex-col items-center gap-2">
                  {level === null ? (
                    <span className="size-9 rounded-full border-2 border-dashed border-border" />
                  ) : (
                    <img src={moodImage(level)} width={360} height={360} alt="" className="size-9 object-contain" />
                  )}
                  <span className={`text-xs ${is_today ? 'font-semibold text-text' : 'text-text-secondary'}`}>{day}</span>
                  <span className="sr-only">{level === null ? 'Tidak ada catatan' : MOODS[level - 1]?.label}</span>
                </li>
              ))}
            </ul>
          </section>
        </div>

        <section data-load className="mt-5 flex flex-col items-start gap-4 rounded-3xl bg-mood-2/35 p-6 md:mt-6 md:flex-row md:items-center md:justify-between md:px-8" aria-labelledby="judul-kondisi">
          <div>
            <h2 id="judul-kondisi" className={HEADING}>Kenali kondisimu</h2>
            <p className="mt-1 text-text-secondary text-base">
              {last_attempt ? `Asesmen terakhir: ${last_attempt.completed_at.split(',')[0]}.` : 'Belum ada asesmen yang kamu kerjakan.'}
            </p>
          </div>
          <Link href="/app/asesmen" className={PILL}>Lihat asesmen</Link>
        </section>

        {article ? (
          <section data-load className="mt-12 flex items-center justify-between gap-4 border-t border-border pt-5 pb-6 md:mt-20" aria-label="Bacaan buat hari ini">
            <div className="min-w-0 md:flex md:items-center md:gap-4">
              <p className="shrink-0 text-xs text-text-secondary md:border-r md:border-border md:pr-4 md:text-sm">Bacaan buat hari ini</p>
              <p className="mt-2 font-bold text-text md:mt-0 text-base">{article.title}</p>
            </div>
            <a href={`/artikel/${article.slug}`} className={`${TEXT_LINK} text-sm`} aria-label={`Baca ${article.title}`}>Baca</a>
          </section>
        ) : null}
      </div>

      <ConsentDialog open={consentOpen} onDecline={() => setConsentOpen(false)} onComplete={() => setConsentOpen(false)} />
    </AppShell>
  );
}
