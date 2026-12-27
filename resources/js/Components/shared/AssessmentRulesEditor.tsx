import { useState } from 'react';
import ConfirmRemoveDialog from '@/Components/shared/ConfirmRemoveDialog';
import FormField from '@/Components/shared/FormField';
import SwitchField from '@/Components/shared/SwitchField';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import {
  analyzeCoverage,
  EMPTY_RULE,
  SEVERITY_LABELS,
  toNumberOrEmpty,
  withoutIndex,
  type FormErrors,
  type RuleRow,
} from '@/lib/adminAssessment';
import { SOFT_PILL } from '@/lib/adminTable';
import { cn } from '@/lib/utils';

type AssessmentRulesEditorProps = {
  rules: RuleRow[];
  subScales: string[];
  ranges: Record<string, { min: number; max: number } | null>;
  severityLevels: string[];
  maxRules: number;
  errors: FormErrors;
  onChange: (rules: RuleRow[]) => void;
};

const SEGMENT_TONES = ['bg-soft-mint', 'bg-soft-sky', 'bg-soft-lavender', 'bg-primary'];

/** Aturan skor dikelompokkan per subskala, dengan batang cakupan dan baris yang bisa dibuka. */
export default function AssessmentRulesEditor({
  rules,
  subScales,
  ranges,
  severityLevels,
  maxRules,
  errors,
  onChange,
}: AssessmentRulesEditorProps) {
  const [pending, setPending] = useState<number | null>(null);
  const [open, setOpen] = useState(() => new Set(rules.flatMap((rule, i) => (rule.interpretation === '' ? [i] : []))));

  const hasError = (index: number) => Object.keys(errors).some((key) => key.startsWith(`rules.${index}.`));
  const allOpen = rules.length > 0 && rules.every((_, i) => open.has(i));

  const toggle = (index: number) => {
    const next = new Set(open);
    if (!next.delete(index)) {
      next.add(index);
    }
    setOpen(next);
  };

  const update = (index: number, patch: Partial<RuleRow>) => {
    onChange(rules.map((rule, i) => (i === index ? { ...rule, ...patch } : rule)));
  };

  const removeAt = (index: number) => {
    setOpen(withoutIndex(open, index));
    onChange(rules.filter((_, i) => i !== index));
  };

  /** Aturan kosong langsung dihapus; yang sudah berisi minta konfirmasi dulu. */
  const requestRemove = (index: number) => {
    const rule = rules[index];
    const empty =
      rule.interpretation.trim() === '' &&
      rule.static_recommendation.trim() === '' &&
      rule.pfa_question.trim() === '' &&
      rule.min_score === '' &&
      rule.max_score === '';
    if (empty) {
      removeAt(index);
    } else {
      setPending(index);
    }
  };

  const add = () => {
    setOpen(new Set([...open, rules.length]));
    onChange([...rules, { ...EMPTY_RULE, sub_scale: subScales.length === 1 ? subScales[0] : '' }]);
  };

  const rows = rules.map((rule, index) => ({ rule, index }));
  const groups = [
    ...subScales.map((name) => ({ name, items: rows.filter(({ rule }) => rule.sub_scale === name) })),
    { name: '', items: rows.filter(({ rule }) => !subScales.includes(rule.sub_scale)) },
  ].filter((group) => group.name !== '' || group.items.length > 0);

  const renderRow = ({ rule, index }: { rule: RuleRow; index: number }) => {
    const expanded = open.has(index) || hasError(index);
    const panel = `rule-panel-${index}`;
    const choices = rule.sub_scale !== '' && !subScales.includes(rule.sub_scale) ? [...subScales, rule.sub_scale] : subScales;

    return (
      <li key={index}>
        <button
          type="button"
          aria-expanded={expanded}
          aria-controls={panel}
          onClick={() => toggle(index)}
          className={cn('flex min-h-11 w-full items-center gap-4 px-3 text-left text-sm', expanded && 'bg-surface-alt')}
        >
          <span className="w-16 shrink-0 font-bold tabular-nums">
            {rule.min_score === '' ? '?' : rule.min_score} – {rule.max_score === '' ? '?' : rule.max_score}
          </span>
          <span className="min-w-0 flex-1 truncate">{rule.interpretation.trim() || 'Aturan belum diisi'}</span>
          <span className="text-xs text-text-secondary">{expanded ? 'Tutup' : 'Ubah'}</span>
        </button>

        {expanded ? (
          <div id={panel} className="space-y-4 p-3">
            <div className="grid gap-4 sm:grid-cols-3">
                  <FormField id={`rule-subscale-${index}`} label="Subskala" error={errors[`rules.${index}.sub_scale`]}>
                    {(control) => (
                      <NativeSelect
                        {...control}
                        value={rule.sub_scale}
                        onChange={(event) => update(index, { sub_scale: event.target.value })}
                      >
                        <option value="">Pilih subskala</option>
                        {choices.map((name) => (
                          <option key={name} value={name}>
                            {name}
                          </option>
                        ))}
                      </NativeSelect>
                    )}
                  </FormField>

                  <FormField id={`rule-min-${index}`} label="Skor minimum" error={errors[`rules.${index}.min_score`]}>
                    {(control) => (
                      <Input
                        {...control}
                        type="number"
                        inputMode="numeric"
                        min={0}
                        value={rule.min_score}
                        onChange={(event) => update(index, { min_score: toNumberOrEmpty(event.target.value) })}
                      />
                    )}
                  </FormField>

                  <FormField id={`rule-max-${index}`} label="Skor maksimum" error={errors[`rules.${index}.max_score`]}>
                    {(control) => (
                      <Input
                        {...control}
                        type="number"
                        inputMode="numeric"
                        min={0}
                        value={rule.max_score}
                        onChange={(event) => update(index, { max_score: toNumberOrEmpty(event.target.value) })}
                      />
                    )}
                  </FormField>
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                  <FormField id={`rule-interpretation-${index}`} label="Label tingkat" error={errors[`rules.${index}.interpretation`]}>
                    {(control) => (
                      <Input
                        {...control}
                        maxLength={100}
                        value={rule.interpretation}
                        onChange={(event) => update(index, { interpretation: event.target.value })}
                      />
                    )}
                  </FormField>

                  <FormField id={`rule-severity-${index}`} label="Tingkat keparahan" error={errors[`rules.${index}.severity_level`]}>
                    {(control) => (
                      <NativeSelect
                        {...control}
                        value={rule.severity_level}
                        onChange={(event) => update(index, { severity_level: event.target.value })}
                      >
                        {severityLevels.map((level) => (
                          <option key={level} value={level}>
                            {SEVERITY_LABELS[level] ?? level}
                          </option>
                        ))}
                      </NativeSelect>
                    )}
                  </FormField>
                </div>

                <SwitchField
                  id={`rule-pfa-${index}`}
                  label="Munculkan pertanyaan konteks (PFA) untuk rentang ini"
                  checked={rule.trigger_pfa}
                  onChange={(checked) => update(index, { trigger_pfa: checked })}
                  error={errors[`rules.${index}.trigger_pfa`]}
                  className="[&>div]:rounded-lg"
                />

                {rule.trigger_pfa ? (
                  <FormField id={`rule-pfa-question-${index}`} label="Pertanyaan PFA" error={errors[`rules.${index}.pfa_question`]}>
                    {(control) => (
                      <Textarea
                        {...control}
                        className="min-h-20"
                        maxLength={500}
                        value={rule.pfa_question}
                        onChange={(event) => update(index, { pfa_question: event.target.value })}
                      />
                    )}
                  </FormField>
                ) : null}

                <FormField
                  id={`rule-recommendation-${index}`}
                  label="Saran tindak lanjut"
                  hint="Dipakai bila Rekomendasi AI tidak tersedia atau pengguna belum memberi consent."
                  error={errors[`rules.${index}.static_recommendation`]}
                >
                  {(control) => (
                    <Textarea
                      {...control}
                      maxLength={2000}
                      value={rule.static_recommendation}
                      onChange={(event) => update(index, { static_recommendation: event.target.value })}
                    />
                  )}
                </FormField>

            <div className="flex justify-end">
              <Button
                type="button"
                variant="ghost"
                className="min-h-11 px-3 text-xs text-destructive md:min-h-9"
                aria-label={`Hapus aturan ${index + 1}`}
                disabled={rules.length <= 1}
                onClick={() => requestRemove(index)}
              >
                Hapus aturan
              </Button>
            </div>
          </div>
        ) : null}
      </li>
    );
  };

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap justify-end gap-2">
        {rules.length > 1 ? (
          <Button type="button" variant="outline" className={SOFT_PILL} onClick={() => setOpen(allOpen ? new Set() : new Set(rules.map((_, i) => i)))}>
            {allOpen ? 'Tutup semua' : 'Buka semua'}
          </Button>
        ) : null}
        <Button type="button" variant="outline" className={SOFT_PILL} disabled={rules.length >= maxRules} onClick={add}>
          Tambah aturan
        </Button>
      </div>

      {errors.rules ? <p className="text-sm text-destructive">{errors.rules}</p> : null}

      {groups.length === 0 ? (
        <p className="rounded-xl border border-border bg-surface-alt p-6 text-center text-sm text-text-secondary">
          Belum ada aturan skor. Isi subskala pada butir, lalu tambahkan aturan untuk tiap rentang nilai.
        </p>
      ) : null}

      {groups.map((group) => {
        const range = group.name === '' ? null : ranges[group.name];
        const coverage = range ? analyzeCoverage(group.items.map(({ rule }) => rule), range) : null;
        let tone = 0;

        return (
          <div key={group.name} className="space-y-2">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
              <h3 className="text-sm font-bold">
                {group.name === '' ? 'Belum punya subskala' : `Subskala: ${group.name}`}
                {range ? ` (rentang ${range.min} – ${range.max})` : ''}
              </h3>
              {coverage ? (
                <p className={cn('text-xs font-medium', coverage.complete ? 'text-success' : 'text-destructive')}>
                  {coverage.complete
                    ? 'Rentang lengkap'
                    : coverage.gaps.length > 0
                      ? `Ada celah pada skor ${coverage.gaps.map((gap) => (gap.from === gap.to ? gap.from : `${gap.from} – ${gap.to}`)).join(', ')}`
                      : 'Rentang tumpang tindih'}
                </p>
              ) : null}
            </div>

            {range && coverage ? (
              <div aria-hidden="true">
                <div className="flex h-2 overflow-hidden rounded-full bg-surface-alt">
                  {coverage.segments.map((segment) => (
                    <span
                      key={segment.from}
                      className={segment.gap ? 'bg-soft-peach' : SEGMENT_TONES[tone++ % SEGMENT_TONES.length]}
                      style={{ width: `${((segment.to - segment.from + 1) / (range.max - range.min + 1)) * 100}%` }}
                    />
                  ))}
                </div>
                <div className="mt-1 flex justify-between text-xs text-text-secondary tabular-nums">
                  <span>{range.min}</span>
                  <span>{range.max}</span>
                </div>
              </div>
            ) : null}

            {group.items.length > 0 ? (
              <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border">{group.items.map(renderRow)}</ol>
            ) : null}
          </div>
        );
      })}

      <ConfirmRemoveDialog
        open={pending !== null}
        title={`Hapus aturan ${pending !== null ? pending + 1 : ''}?`}
        description="Aturan ini dan isinya dihapus dari formulir. Perubahan baru tersimpan setelah kamu menekan simpan."
        confirmLabel="Hapus aturan"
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
