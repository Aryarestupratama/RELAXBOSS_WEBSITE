import { useState } from 'react';
import ConfirmRemoveDialog from '@/Components/shared/ConfirmRemoveDialog';
import FormField from '@/Components/shared/FormField';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { EMPTY_QUESTION, withoutIndex, type FormErrors, type QuestionRow } from '@/lib/adminAssessment';
import { SOFT_PILL } from '@/lib/adminTable';
import { cn } from '@/lib/utils';

type AssessmentQuestionsEditorProps = {
  questions: QuestionRow[];
  subScales: string[];
  maxQuestions: number;
  errors: FormErrors;
  onChange: (questions: QuestionRow[]) => void;
};

const ROW_ACTION = 'min-h-11 px-2 text-xs text-text-secondary md:min-h-9';

/** Butir pertanyaan: baris ringkas yang bisa dibuka. Urutan di daftar = urutan tampil. */
export default function AssessmentQuestionsEditor({
  questions,
  subScales,
  maxQuestions,
  errors,
  onChange,
}: AssessmentQuestionsEditorProps) {
  const [pending, setPending] = useState<number | null>(null);
  const [open, setOpen] = useState(() => new Set(questions.flatMap((question, i) => (question.text === '' ? [i] : []))));

  const hasError = (index: number) => Object.keys(errors).some((key) => key.startsWith(`questions.${index}.`));
  const allOpen = questions.length > 0 && questions.every((_, i) => open.has(i));

  const toggle = (index: number) => {
    const next = new Set(open);
    if (!next.delete(index)) {
      next.add(index);
    }
    setOpen(next);
  };

  const update = (index: number, patch: Partial<QuestionRow>) => {
    onChange(questions.map((question, i) => (i === index ? { ...question, ...patch } : question)));
  };

  const move = (index: number, direction: -1 | 1) => {
    const target = index + direction;
    if (target < 0 || target >= questions.length) {
      return;
    }
    const next = [...questions];
    [next[index], next[target]] = [next[target], next[index]];
    setOpen(new Set([...open].map((i) => (i === index ? target : i === target ? index : i))));
    onChange(next);
  };

  const removeAt = (index: number) => {
    setOpen(withoutIndex(open, index));
    onChange(questions.filter((_, i) => i !== index));
  };

  /** Butir kosong langsung dihapus; yang sudah berisi minta konfirmasi dulu. */
  const requestRemove = (index: number) => {
    const question = questions[index];
    if (question.text.trim() === '' && question.sub_scale.trim() === '') {
      removeAt(index);
    } else {
      setPending(index);
    }
  };

  const add = () => {
    setOpen(new Set([...open, questions.length]));
    onChange([...questions, { ...EMPTY_QUESTION }]);
  };

  const actions = (index: number) => (
    <>
      <Button type="button" variant="ghost" className={ROW_ACTION} aria-label={`Naikkan butir ${index + 1}`} disabled={index === 0} onClick={() => move(index, -1)}>
        Naik
      </Button>
      <Button type="button" variant="ghost" className={ROW_ACTION} aria-label={`Turunkan butir ${index + 1}`} disabled={index === questions.length - 1} onClick={() => move(index, 1)}>
        Turun
      </Button>
      <Button type="button" variant="ghost" className={ROW_ACTION} aria-label={`Hapus butir ${index + 1}`} disabled={questions.length <= 1} onClick={() => requestRemove(index)}>
        Hapus
      </Button>
    </>
  );

  return (
    <div className="space-y-3">
      <datalist id="subscale-suggestions">
        {subScales.map((name) => (
          <option key={name} value={name} />
        ))}
      </datalist>

      <div className="flex flex-wrap justify-end gap-2">
        {questions.length > 1 ? (
          <Button type="button" variant="outline" className={SOFT_PILL} onClick={() => setOpen(allOpen ? new Set() : new Set(questions.map((_, i) => i)))}>
            {allOpen ? 'Tutup semua' : 'Buka semua'}
          </Button>
        ) : null}
        <Button type="button" variant="outline" className={SOFT_PILL} disabled={questions.length >= maxQuestions} onClick={add}>
          Tambah butir
        </Button>
      </div>

      {errors.questions ? <p className="text-sm text-destructive">{errors.questions}</p> : null}

      {questions.length === 0 ? (
        <p className="rounded-xl border border-border bg-surface-alt p-6 text-center text-sm text-text-secondary">
          Belum ada butir pertanyaan. Tambahkan butir pertama untuk mulai menyusun asesmen.
        </p>
      ) : (
        <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border">
          {questions.map((question, index) => {
            const expanded = open.has(index) || hasError(index);
            const panel = `question-panel-${index}`;

            return (
              <li key={index}>
                <div className={cn('flex items-center gap-2 px-3', expanded && 'bg-surface-alt')}>
                  <button
                    type="button"
                    aria-expanded={expanded}
                    aria-controls={panel}
                    onClick={() => toggle(index)}
                    className="flex min-h-11 min-w-0 flex-1 items-center gap-3 text-left text-sm"
                  >
                    <span className="text-xs font-bold tabular-nums">{String(index + 1).padStart(2, '0')}</span>
                    <span className="min-w-0 truncate">{question.text.trim() || 'Butir belum diisi'}</span>
                    {question.sub_scale.trim() !== '' ? (
                      <Badge className="hidden max-w-32 truncate sm:inline-flex">{question.sub_scale.trim()}</Badge>
                    ) : null}
                    {question.is_reversed ? <Badge variant="lavender">terbalik</Badge> : null}
                  </button>
                  <div className="hidden md:flex">{actions(index)}</div>
                </div>

                {expanded ? (
                  <div id={panel} className="space-y-4 p-3">
                    <FormField id={`question-text-${index}`} label="Teks pernyataan" error={errors[`questions.${index}.text`]}>
                      {(control) => (
                        <Textarea
                          {...control}
                          className="min-h-11!"
                          maxLength={500}
                          value={question.text}
                          onChange={(event) => update(index, { text: event.target.value })}
                        />
                      )}
                    </FormField>

                    <div className="grid gap-4 sm:grid-cols-2 sm:items-start">
                      <FormField id={`question-subscale-${index}`} label="Subskala" error={errors[`questions.${index}.sub_scale`]}>
                        {(control) => (
                          <Input
                            {...control}
                            list="subscale-suggestions"
                            maxLength={50}
                            value={question.sub_scale}
                            onChange={(event) => update(index, { sub_scale: event.target.value })}
                          />
                        )}
                      </FormField>

                      <label className="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm sm:mt-7">
                        <input
                          type="checkbox"
                          className="size-4 accent-primary"
                          checked={question.is_reversed}
                          onChange={(event) => update(index, { is_reversed: event.target.checked })}
                        />
                        Skor terbalik (nilai pilihan dibalik)
                      </label>
                    </div>

                    {errors[`questions.${index}.is_reversed`] || errors[`questions.${index}.id`] ? (
                      <p className="text-sm text-destructive">{errors[`questions.${index}.is_reversed`] ?? errors[`questions.${index}.id`]}</p>
                    ) : null}

                    <div className="flex justify-end md:hidden">{actions(index)}</div>
                  </div>
                ) : null}
              </li>
            );
          })}
        </ol>
      )}

      <ConfirmRemoveDialog
        open={pending !== null}
        title={`Hapus butir ${pending !== null ? pending + 1 : ''}?`}
        description="Butir ini dan isinya dihapus dari formulir. Perubahan baru tersimpan setelah kamu menekan simpan."
        confirmLabel="Hapus butir"
        onCancel={() => setPending(null)}
        onConfirm={() => {
          if (pending !== null) {
            removeAt(pending);
          }
          setPending(null);
        }}
      />
    </div>
  );
}
