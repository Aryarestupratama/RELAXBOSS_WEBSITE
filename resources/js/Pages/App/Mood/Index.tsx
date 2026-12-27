import { useEffect, useLayoutEffect, useRef, useState, type FormEvent } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import { ArrowRight, CircleAlert } from 'lucide-react';
import AppShell from '@/Layouts/AppShell';
import { AROUSAL_LABELS, MOOD_CHOICE_LABELS, moodImage, moodLevel, weekdayShort } from '@/lib/mood';
import type { ArousalValue, MoodDay, MoodEntryItem, MoodValue } from '@/lib/mood';
import { cn } from '@/lib/utils';

type IndexProps = {
  today: MoodEntryItem[];
  limit: number;
  remaining: number;
  days: MoodDay[];
};

type FormData = {
  mood: MoodValue | null;
  arousal_input: ArousalValue | null;
};

/** `tint` = latar panel setelah dipilih. */
const MOODS: { value: MoodValue; label: string; tint: string }[] = [
  { value: 1, label: MOOD_CHOICE_LABELS[1], tint: 'bg-mood-1/10' },
  { value: 2, label: MOOD_CHOICE_LABELS[2], tint: 'bg-mood-2/15' },
  { value: 3, label: MOOD_CHOICE_LABELS[3], tint: 'bg-mood-3/15' },
  { value: 4, label: MOOD_CHOICE_LABELS[4], tint: 'bg-mood-4/15' },
  { value: 5, label: MOOD_CHOICE_LABELS[5], tint: 'bg-mood-5/15' },
];

const AROUSALS: ArousalValue[] = ['energized', 'tired'];
const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const FOCUS = 'has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ring';

type Cell = { date: string; day?: MoodDay };

/** Indeks hari dengan Senin = 0. */
const weekIndex = (date: string): number => (new Date(`${date}T00:00:00Z`).getUTCDay() + 6) % 7;

const addDays = (date: string, amount: number): string => {
  const next = new Date(`${date}T00:00:00Z`);
  next.setUTCDate(next.getUTCDate() + amount);
  return next.toISOString().slice(0, 10);
};

/** Satu hari: wajah rata-rata, atau lingkaran putus-putus bila tidak ada catatan (termasuk hari yang belum tiba). */
function DayCell({ cell, compact, order }: { cell: Cell; compact: boolean; order: number }) {
  const { day, date } = cell;
  const level = day && day.average !== null ? moodLevel(day.average) : null;
  const name = day?.label ?? String(Number(date.slice(8)));
  const status = level ? `${MOODS[level - 1].label}, ${day?.entries.length} catatan` : day ? 'Tidak ada catatan' : 'Belum tiba';
  const size = compact ? 'size-7 md:size-8' : 'size-9 md:size-14';
  const circle = compact ? 'size-7 md:size-8' : 'size-9 md:size-14';

  return (
    <li
      style={{ animationDelay: `${Math.min(order, 12) * 30}ms` }}
      className={cn(
        'anim-rise flex flex-col items-center rounded-2xl text-xs text-text-secondary',
        compact ? 'gap-1 py-2' : 'gap-2 py-2 md:gap-4 md:py-3.5 md:text-sm',
        day?.is_today && 'bg-soft-lavender/60 font-bold text-text',
      )}
    >
      <span className={cn('grid place-items-center', circle)}>
        {level ? (
          <img src={moodImage(level)} width={360} height={360} alt="" className={cn('object-contain', size)} />
        ) : (
          <span className={cn('rounded-full border-2 border-dashed', circle, day?.is_today ? 'border-text-muted' : 'border-border')} />
        )}
      </span>
      <span aria-hidden="true">{compact ? Number(date.slice(8)) : day?.is_today ? 'Hari ini' : weekdayShort(date)}</span>
      <span className="sr-only">
        {name}
        {day?.is_today ? ' (hari ini)' : ''}: {status}
      </span>
    </li>
  );
}

function Pattern({ days }: { days: MoodDay[] }) {
  const [range, setRange] = useState<7 | 30>(7);
  const today = days.find((day) => day.is_today) ?? days[days.length - 1];
  // Tinggi kotak berubah halus saat rentang diganti.
  const box = useRef<HTMLDivElement>(null);
  const height = useRef(0);
  useLayoutEffect(() => {
    const el = box.current;
    if (!el || !height.current || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    el.animate(
      [{ height: `${height.current}px`, overflow: 'hidden' }, { height: `${el.offsetHeight}px`, overflow: 'hidden' }],
      { duration: 250, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
    );
  }, [range]);
  if (!today) {
    return null;
  }

  const byDate = new Map(days.map((day) => [day.date, day]));
  // 7 hari = minggu berjalan (Senin sampai Minggu). 30 hari = 30 hari terakhir, digenapkan sampai Minggu.
  const start = range === 7 ? addDays(today.date, -weekIndex(today.date)) : days[0].date;
  const offset = weekIndex(start);
  const length = range === 7 ? 7 : Math.ceil((offset + days.length) / 7) * 7 - offset;
  const cells: Cell[] = Array.from({ length }, (_, index) => {
    const date = addDays(start, index);
    return { date, day: byDate.get(date) };
  });

  return (
    <section data-reveal aria-labelledby="pola-title" className="mt-16 md:mt-24">
      <div className="flex items-center justify-between gap-3">
        <h2 id="pola-title" className="text-h2 font-extrabold text-text">
          Polamu
        </h2>
        <div role="group" aria-label="Rentang" data-slide="card" className="flex rounded-2xl bg-surface-alt p-1">
          {([7, 30] as const).map((value) => (
            <button
              key={value}
              type="button"
              aria-pressed={range === value}
              onClick={() => {
                height.current = box.current?.offsetHeight ?? 0;
                setRange(value);
              }}
              className="min-h-9 rounded-xl px-3 text-sm font-medium text-text-secondary aria-pressed:bg-card aria-pressed:font-bold aria-pressed:text-text aria-pressed:shadow-card md:px-4"
            >
              {value} hari
            </button>
          ))}
        </div>
      </div>

      <div ref={box} className="flow-root">
      <div key={range} className="anim-fade">
      {range === 30 ? (
        <div aria-hidden="true" className="mt-6 grid grid-cols-7 text-center text-xs text-text-secondary">
          {WEEKDAYS.map((weekday) => (
            <span key={weekday}>{weekday}</span>
          ))}
        </div>
      ) : null}

      <ul className={cn('grid grid-cols-7 gap-1 md:gap-4', range === 7 ? 'mt-6 md:mt-10' : 'mt-3')}>
        {range === 30 ? Array.from({ length: offset }, (_, index) => <li key={`kosong-${index}`} aria-hidden="true" />) : null}
        {cells.map((cell, index) => (
          <DayCell key={cell.date} cell={cell} compact={range === 30} order={index} />
        ))}
      </ul>
      </div>
      </div>

      <p className="mt-5 text-sm text-text-secondary md:mt-10">Polanya mulai kelihatan setelah beberapa hari.</p>
    </section>
  );
}

/** SCR-016 */
export default function Index({ limit, remaining, days }: IndexProps) {
  const form = useForm<FormData>({ mood: null, arousal_input: null });
  const errors = form.errors as Partial<Record<string, string>>;
  const limitReached = remaining <= 0;
  const selected = limitReached ? undefined : MOODS.find((item) => item.value === form.data.mood);

  const [saved, setSaved] = useState<MoodValue | null>(null);
  useEffect(() => {
    if (saved === null) return;
    const timer = window.setTimeout(() => setSaved(null), 1800);
    return () => window.clearTimeout(timer);
  }, [saved]);

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    form.post('/app/mood', { preserveScroll: true, onSuccess: () => {
      setSaved(form.data.mood);
      form.reset();
    } });
  };

  /** Membawa pilihan mood dan tenaga ke Ruang tulis supaya tidak perlu memilih lagi. */
  const openWritingRoom = () => {
    router.get('/app/mood/tulis', {
      mood: form.data.mood ?? undefined,
      arousal_input: form.data.arousal_input ?? undefined,
    });
  };

  return (
    <AppShell title="Mood Tracker" staggered>
      <div role="status" className="pointer-events-none fixed inset-x-0 bottom-24 z-50 flex justify-center">
        {saved ? (
          <p className="anim-rise flex items-center gap-3 rounded-full border border-border bg-card py-2 pr-5 pl-3 text-sm font-bold text-text shadow-popover">
            <img src={moodImage(saved)} width={360} height={360} alt="" className="anim-nod size-9 object-contain" />
            Tersimpan
          </p>
        ) : null}
      </div>
      <div className="mx-auto w-full max-w-[47rem] md:pt-10">
        <section
          data-load
          aria-labelledby="mood-title"
          className={cn('mood-panel rounded-3xl text-center', selected && cn(selected.tint, 'px-3 py-8 md:px-8 md:py-12'))}
        >
          <h1 id="mood-title" className="text-h1 leading-tight font-extrabold tracking-tight text-text md:leading-[1.2]">
            Hari ini rasanya gimana?
          </h1>

          {limitReached ? (
            <p className="mt-6 text-text-secondary">Kamu sudah mencatat {limit} kali hari ini. Besok kamu bisa mencatat lagi.</p>
          ) : (
            <form onSubmit={submit} noValidate>
              <fieldset disabled={form.processing} aria-describedby={errors.mood ? 'mood-error' : undefined} className="mt-6 md:mt-10">
                <legend className="sr-only">Perasaanmu sekarang</legend>
                <div data-slide="ring" className="flex flex-wrap justify-center gap-3 md:gap-4">
                  {MOODS.map(({ value, label }) => {
                    const checked = form.data.mood === value;
                    return (
                      <label
                        key={value}
                        className={cn(
                          'flex cursor-pointer flex-col items-center gap-3 rounded-2xl border-2 px-2 py-3 text-xs transition md:w-31 md:gap-6 md:py-5 md:text-sm',
                          FOCUS,
                          checked ? 'border-text bg-card font-bold text-text' : 'border-transparent text-text hover:bg-surface-alt/60',
                          selected && !checked && 'opacity-60',
                        )}
                      >
                        <input
                          type="radio"
                          name="mood"
                          value={value}
                          checked={checked}
                          onChange={() => form.setData('mood', value)}
                          className="sr-only"
                        />
                        <img src={moodImage(value)} width={360} height={360} alt="" className="size-14 object-contain md:size-24" />
                        <span>{label}</span>
                      </label>
                    );
                  })}
                </div>
              </fieldset>

              {[errors.mood, errors.arousal_input].map((error, index) =>
                error ? (
                  <p key={index} id={index === 0 ? 'mood-error' : undefined} role="alert" className="mt-4 flex items-center justify-center gap-1.5 text-sm text-destructive">
                    <CircleAlert className="size-4 shrink-0" aria-hidden="true" />
                    {error}
                  </p>
                ) : null,
              )}

              {selected ? (
                <div className="anim-open">
                  <div>
                  <fieldset disabled={form.processing} className="mt-8 md:mt-10">
                    <legend className="mx-auto text-text">Tenagamu gimana? (boleh dilewati)</legend>
                    <div className="mt-4 flex justify-center gap-3">
                      {AROUSALS.map((value) => {
                        const pressed = form.data.arousal_input === value;
                        return (
                          <button
                            key={value}
                            type="button"
                            aria-pressed={pressed}
                            onClick={() => form.setData('arousal_input', pressed ? null : value)}
                            className="min-h-11 rounded-full border border-border bg-card px-6 text-sm text-text-secondary aria-pressed:border-2 aria-pressed:border-text aria-pressed:font-bold aria-pressed:text-text"
                          >
                            {AROUSAL_LABELS[value]}
                          </button>
                        );
                      })}
                    </div>
                  </fieldset>
                  <div className="mt-8 flex flex-wrap items-center justify-center gap-6">
                    <button type="submit" disabled={form.processing} className="min-h-12 rounded-full bg-primary px-9 font-semibold text-on-primary hover:bg-nav-hover disabled:opacity-60">
                      {form.processing ? 'Menyimpan...' : 'Simpan'}
                    </button>
                    <button type="button" onClick={openWritingRoom} disabled={form.processing} className="min-h-11 font-medium text-text underline underline-offset-4 hover:text-nav-hover">
                      Tulis ceritanya
                    </button>
                  </div>
                  </div>
                </div>
              ) : null}

              <p className={cn('text-sm text-text-secondary', selected ? 'mt-6' : 'mt-8 md:mt-10')}>
                Boleh catat lagi kalau perasaanmu berubah. Sisa {remaining} kali hari ini.
              </p>
            </form>
          )}
        </section>

        <Pattern days={days} />

        <Link data-reveal href="/app/mood/buku" className="group mt-16 flex items-center justify-between gap-4 rounded-3xl bg-soft-lavender p-6 md:mt-24 md:p-8">
          <span>
            <span className="block text-h2 font-bold text-text">Buku harian</span>
            <span className="mt-1 block text-text-secondary">Baca lagi yang pernah kamu tulis.</span>
          </span>
          <span className="grid size-10 shrink-0 place-items-center rounded-full bg-card text-text" aria-hidden="true">
            <ArrowRight className="size-4 transition-transform group-hover:translate-x-0.5" />
          </span>
        </Link>
      </div>
    </AppShell>
  );
}
