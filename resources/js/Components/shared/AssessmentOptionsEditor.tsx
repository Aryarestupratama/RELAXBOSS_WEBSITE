import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { toNumberOrEmpty, type FormErrors, type OptionRow } from '@/lib/adminAssessment';
import { SOFT_PILL } from '@/lib/adminTable';

type AssessmentOptionsEditorProps = {
  options: OptionRow[];
  maxOptions: number;
  errors: FormErrors;
  onChange: (options: OptionRow[]) => void;
};

const GRID = 'grid grid-cols-[4rem_minmax(0,1fr)_auto] items-center gap-3 px-3 md:grid-cols-[6rem_minmax(0,1fr)_auto] md:gap-4';

/** Pilihan jawaban satu skala untuk semua butir (Schema ENT-002 `options`). */
export default function AssessmentOptionsEditor({ options, maxOptions, errors, onChange }: AssessmentOptionsEditorProps) {
  const update = (index: number, patch: Partial<OptionRow>) => {
    onChange(options.map((option, i) => (i === index ? { ...option, ...patch } : option)));
  };

  const nextValue = options.reduce<number>((highest, option) => (option.value === '' ? highest : Math.max(highest, option.value)), -1) + 1;

  const addButton = (
    <Button
      type="button"
      variant="outline"
      className={SOFT_PILL}
      disabled={options.length >= maxOptions}
      onClick={() => onChange([...options, { value: nextValue, label: '' }])}
    >
      Tambah pilihan
    </Button>
  );

  return (
    <div className="space-y-3">
      {errors.options ? <p className="text-sm text-destructive">{errors.options}</p> : null}

      {options.length === 0 ? (
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-surface-alt p-4">
          <p className="text-sm text-text-secondary">Belum ada pilihan jawaban.</p>
          {addButton}
        </div>
      ) : (
        <>
          <div className="overflow-hidden rounded-xl border border-border">
            <div className={`${GRID} bg-surface-alt py-2 text-xs font-bold text-text`} aria-hidden="true">
              <span>Nilai</span>
              <span>Label</span>
              <span className="w-14 text-right">Hapus</span>
            </div>
            <ul className="divide-y divide-border border-t border-border">
              {options.map((option, index) => {
                const valueError = errors[`options.${index}.value`];
                const labelError = errors[`options.${index}.label`];

                return (
                  <li key={index} className="py-2">
                    <div className={GRID}>
                      <Input
                        type="number"
                        inputMode="numeric"
                        min={0}
                        aria-label={`Nilai pilihan ${index + 1}`}
                        aria-invalid={Boolean(valueError)}
                        value={option.value}
                        onChange={(event) => update(index, { value: toNumberOrEmpty(event.target.value) })}
                      />
                      <Input
                        maxLength={100}
                        aria-label={`Label pilihan ${index + 1}`}
                        aria-invalid={Boolean(labelError)}
                        value={option.label}
                        onChange={(event) => update(index, { label: event.target.value })}
                      />
                      <Button
                        type="button"
                        variant="ghost"
                        className="min-h-11 w-14 justify-end px-0 text-xs text-text-secondary"
                        aria-label={`Hapus pilihan ${index + 1}`}
                        disabled={options.length <= 2}
                        onClick={() => onChange(options.filter((_, i) => i !== index))}
                      >
                        Hapus
                      </Button>
                    </div>
                    {valueError || labelError ? (
                      <p className="mt-1 px-3 text-sm text-destructive">{[valueError, labelError].filter(Boolean).join(' ')}</p>
                    ) : null}
                  </li>
                );
              })}
            </ul>
          </div>
          {addButton}
        </>
      )}
    </div>
  );
}
