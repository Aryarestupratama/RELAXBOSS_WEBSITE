import { useCallback, useEffect, useId, useMemo, useRef, useState, type FormEvent } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import { ChevronLeft, CircleAlert, Moon } from 'lucide-react';
import AppShell from '@/Layouts/AppShell';
import WritingPaper from '@/Components/shared/WritingPaper';
import QuietRoom from '@/Components/shared/QuietRoom';
import ConfirmLeaveDialog from '@/Components/shared/ConfirmLeaveDialog';
import { Button } from '@/Components/ui/button';
import { AROUSAL_LABELS, MOOD_CHOICE_LABELS, moodImage } from '@/lib/mood';
import type { ArousalValue, JournalEntryData, MoodValue } from '@/lib/mood';
import { writingStamp } from '@/lib/writing';
import { cn } from '@/lib/utils';

type WriteProps = {
  limit: number;
  remaining: number;
  note_max_chars: number;
  initial_mood: MoodValue | null;
  initial_arousal: ArousalValue | null;
  /** Catatan yang diubah (mode ubah, TASK-053); `null` berarti menulis catatan baru. */
  editing: JournalEntryData | null;
};

type FormData = {
  mood: MoodValue | null;
  arousal_input: ArousalValue | null;
  note: string;
};

type PendingVisit = {
  url: string;
  method: 'get' | 'post' | 'put' | 'patch' | 'delete';
};

const PLACEHOLDER = 'Hari ini aku...';
const MOODS: MoodValue[] = [1, 2, 3, 4, 5];
const AROUSALS: ArousalValue[] = ['energized', 'tired'];
const TOP_LINK = 'inline-flex min-h-11 items-center gap-2 text-sm font-medium text-text hover:text-nav-hover';
const CHIP =
  'flex min-h-9 cursor-pointer items-center gap-2 rounded-xl border px-3.5 text-[0.8125rem] text-text md:text-sm has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ring';

/** SCR-029. Ruang tulis: kertas bergaris yang menulis seperti mesin tik, dengan mode Ruang sunyi. */
export default function Write({ limit, remaining, note_max_chars, initial_mood, initial_arousal, editing }: WriteProps) {
  const form = useForm<FormData>({
    mood: editing?.mood ?? initial_mood,
    arousal_input: editing ? editing.arousal_input : initial_arousal,
    note: editing?.note ?? '',
  });
  const errors = form.errors as Partial<Record<string, string>>;

  const [quiet, setQuiet] = useState(false);
  const [pending, setPending] = useState<PendingVisit | null>(null);
  const allowLeave = useRef(false);
  const counterId = useId();
  const quietCounterId = `${counterId}-quiet`;
  const stamp = useMemo(() => writingStamp(editing ? new Date(editing.logged_at) : new Date()), [editing]);
  const backHref = editing ? '/app/mood/buku' : '/app/mood';

  const hasNote = form.data.note.trim().length > 0;
  const limitReached = remaining <= 0;
  const canSubmit = form.data.mood !== null && !form.processing;
  // Ada yang belum tersimpan: catatan baru yang sudah ditulis, atau catatan lama yang berubah.
  const dirty = editing ? form.data.note !== editing.note : hasNote;
  const hasProgress = dirty && !allowLeave.current;

  // Peringatan sebelum keluar lewat navigasi di dalam aplikasi.
  useEffect(() => {
    return router.on('before', (event) => {
      if (allowLeave.current || !dirty) {
        return;
      }
      const visit = event.detail.visit;
      setPending({ url: visit.url.href, method: visit.method });
      return false;
    });
  }, [dirty]);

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

  const submit = (event?: FormEvent) => {
    event?.preventDefault();
    if (!canSubmit) {
      return;
    }
    allowLeave.current = true;
    const options = {
      onError: () => {
        allowLeave.current = false;
        setQuiet(false);
      },
    };
    if (editing) {
      form.patch(`/app/mood/${editing.id}`, options);
    } else {
      form.post('/app/mood', options);
    }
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

  const closeQuiet = useCallback(() => setQuiet(false), []);

  const paper = (inQuietRoom: boolean) => (
    <WritingPaper
      value={form.data.note}
      onChange={(value) => form.setData('note', value)}
      maxLength={note_max_chars}
      ariaLabel="Catatan"
      placeholder={PLACEHOLDER}
      disabled={form.processing}
      autoFocus={inQuietRoom}
      invalid={Boolean(errors.note)}
      describedBy={inQuietRoom ? quietCounterId : counterId}
      quiet={inQuietRoom}
      onSubmitShortcut={submit}
      className={inQuietRoom ? 'min-h-0 flex-1' : 'h-[32.5rem]'}
    />
  );

  const counter = (inQuietRoom: boolean) => (
    <p id={inQuietRoom ? quietCounterId : counterId} className={inQuietRoom ? 'text-[0.8125rem] text-(--room-ink-soft)' : 'text-[0.8125rem] text-text-secondary'}>
      {form.data.note.length}/{note_max_chars}
    </p>
  );

  const saveLabel = form.processing ? 'Memproses...' : editing ? 'Simpan perubahan' : 'Simpan';
  // Catatan kosong disimpan lewat "Simpan tanpa catatan". Mengubah selalu butuh catatan terisi (mengosongkan = menghapus).
  const submitReady = canSubmit && hasNote;

  /** Di Ruang sunyi mood tidak bisa dipilih: bila belum ada, kembali ke halaman supaya bisa memilih. */
  const saveFromQuiet = () => {
    if (form.data.mood === null) {
      setQuiet(false);
      form.setError('mood', 'Pilih dulu rasanya, ya.');
      return;
    }
    submit();
  };

  const errorLine = (message: string | undefined, id?: string) =>
    message ? (
      <p id={id} role="alert" className="mt-2 flex items-center gap-1.5 text-sm text-destructive">
        <CircleAlert className="size-4 shrink-0" aria-hidden="true" />
        {message}
      </p>
    ) : null;

  return (
    <AppShell title={editing ? 'Ubah catatan' : 'Ruang tulis'} staggered hideBottomNav={!limitReached}>
      <div className="mx-auto w-full max-w-[44.5rem] md:pt-2">
        <div className="flex flex-wrap items-center gap-x-4">
          <Link href={backHref} className={TOP_LINK}>
            <ChevronLeft className="size-4" aria-hidden="true" />
            {editing ? 'Buku harian' : 'Mood Tracker'}
          </Link>
          <p className="order-last w-full text-xs text-text-secondary md:order-none md:w-auto md:text-sm">
            {stamp.date} · {stamp.time} WIB
          </p>
          {limitReached ? null : (
            <button type="button" onClick={() => setQuiet(true)} className={`${TOP_LINK} ml-auto`}>
              <Moon className="size-4" aria-hidden="true" />
              Ruang sunyi
            </button>
          )}
        </div>

        <h1 className="mt-4 text-[2.125rem] leading-tight font-extrabold tracking-tight text-text md:mt-6 md:text-[2.625rem]">
          {editing ? 'Ubah catatan' : 'Tulis aja, nggak usah rapi.'}
        </h1>

        {limitReached ? (
          <p className="mt-5 text-text-secondary">Kamu sudah mencatat {limit} kali hari ini. Besok kamu bisa mencatat lagi.</p>
        ) : (
          <form onSubmit={submit} noValidate>
            <fieldset disabled={form.processing} aria-describedby={errors.mood ? 'mood-error' : undefined} className="mt-5">
              <legend className="text-sm text-text-secondary">Rasanya gimana?</legend>
              <div className="mt-3 flex flex-wrap gap-2">
                {MOODS.map((value) => (
                  <label
                    key={value}
                    className={cn(CHIP, form.data.mood === value ? 'border-text bg-soft-lavender font-bold' : 'border-border bg-card hover:bg-surface-alt')}
                  >
                    <input
                      type="radio"
                      name="mood"
                      value={value}
                      checked={form.data.mood === value}
                      onChange={() => {
                        form.setData('mood', value);
                        form.clearErrors('mood');
                      }}
                      className="sr-only"
                    />
                    <img src={moodImage(value)} width={360} height={360} alt="" className="size-6 object-contain" />
                    {MOOD_CHOICE_LABELS[value]}
                  </label>
                ))}
              </div>
            </fieldset>
            {errorLine(errors.mood, 'mood-error')}

            {form.data.mood !== null ? (
              <div role="group" aria-label="Tenagamu" className="mt-4 flex flex-wrap items-center gap-2">
                <span className="mr-1 text-sm text-text-secondary">Tenagamu (boleh dilewati)</span>
                {AROUSALS.map((value) => {
                  const pressed = form.data.arousal_input === value;
                  return (
                    <button
                      key={value}
                      type="button"
                      aria-pressed={pressed}
                      disabled={form.processing}
                      onClick={() => form.setData('arousal_input', pressed ? null : value)}
                      className="min-h-9 rounded-full border border-border bg-card px-4 text-sm text-text aria-pressed:border-text aria-pressed:font-bold"
                    >
                      {AROUSAL_LABELS[value]}
                    </button>
                  );
                })}
              </div>
            ) : null}
            {errorLine(errors.arousal_input)}

            <div className="mt-5 md:mt-6">{quiet ? <div className="h-[32.5rem]" /> : paper(false)}</div>
            {errorLine(errors.note)}

            <div className="mt-4 flex items-start justify-between gap-3 pb-6 md:mt-6 md:pb-0">
              {counter(false)}
              <div className="flex flex-col items-end">
                <div className="fixed inset-x-0 bottom-0 z-40 flex items-center gap-3 border-t border-border bg-card px-5 py-3 md:static md:flex-col md:items-end md:gap-2 md:border-0 md:bg-transparent md:p-0">
                  {form.data.mood === null ? <p className="text-xs text-text-secondary md:order-2">Pilih dulu rasanya, ya.</p> : null}
                  <Button type="submit" className="ml-auto min-h-11 rounded-full! px-7 text-sm md:order-1 md:ml-0 md:min-h-12 md:px-8 md:text-base" disabled={!submitReady}>
                    {saveLabel}
                  </Button>
                </div>
                {!editing && !hasNote ? (
                  <button
                    type="submit"
                    disabled={!canSubmit}
                    className="text-xs text-text-secondary enabled:underline enabled:underline-offset-4 enabled:hover:text-nav-hover md:mt-1 md:min-h-9"
                  >
                    Simpan tanpa catatan
                  </button>
                ) : null}
              </div>
            </div>
          </form>
        )}
      </div>

      <QuietRoom
        open={quiet}
        onClose={closeQuiet}
        header={`${stamp.date} · ${stamp.time} WIB`}
        footer={
          <div className="flex items-center justify-between gap-3">
            {counter(true)}
            <Button
              type="button"
              className="quiet-button min-h-11 rounded-full! px-7 text-sm"
              disabled={form.processing || (editing !== null && !hasNote)}
              onClick={saveFromQuiet}
            >
              {saveLabel}
            </Button>
          </div>
        }
      >
        {paper(true)}
      </QuietRoom>

      <ConfirmLeaveDialog
        open={pending !== null}
        title={editing ? 'Keluar tanpa menyimpan?' : 'Keluar dari Ruang tulis?'}
        description={editing ? 'Perubahanmu belum tersimpan. Yakin ingin keluar?' : 'Catatanmu belum tersimpan. Yakin ingin keluar?'}
        stayLabel="Lanjut menulis"
        leaveLabel="Keluar"
        onStay={() => setPending(null)}
        onLeave={leave}
      />
    </AppShell>
  );
}
