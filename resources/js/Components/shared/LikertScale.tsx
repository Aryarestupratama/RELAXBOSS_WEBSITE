import { Check } from 'lucide-react';
import { RadioGroup, RadioGroupItem } from '@/Components/ui/radio-group';
import { cn } from '@/lib/utils';

export type LikertOption = {
  value: number;
  label: string;
};

type LikertScaleProps = {
  /** Dipakai untuk id unik tiap pilihan dan name grup. */
  name: string;
  /** Teks butir; menjadi nama grup untuk pembaca layar. */
  legend: string;
  options: LikertOption[];
  value: number | null;
  onChange: (value: number) => void;
  disabled?: boolean;
};

/**
 * CMP-003. Satu butir per layar; pilihan dari `assessments.options`; keyboard lewat tombol panah.
 * Kartu radio gaya shadcn: radio asli disembunyikan secara visual (tetap fokus dan terbaca pembaca layar).
 * Terpilih: garis `--primary`, latar `--soft-lavender`, teks tebal, dan centang di kanan (tidak hanya warna).
 * Teks selalu `--text` (RULE-052).
 */
export default function LikertScale({ name, legend, options, value, onChange, disabled = false }: LikertScaleProps) {
  return (
    <RadioGroup
      className="gap-3!"
      name={name}
      aria-label={legend}
      value={value === null ? '' : String(value)}
      onValueChange={(next) => onChange(Number(next))}
      disabled={disabled}
    >
      {options.map((option) => {
        const id = `${name}-${option.value}`;
        const selected = value === option.value;
        return (
          <label
            key={option.value}
            htmlFor={id}
            className={cn(
              'flex min-h-16 cursor-pointer items-center gap-3 rounded-2xl border px-5 py-3 text-base text-text transition-colors has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ring md:px-6',
              selected ? 'border-primary bg-soft-lavender font-semibold ring-1 ring-primary' : 'border-border bg-card hover:bg-soft-lavender/40',
              disabled && 'cursor-not-allowed opacity-60',
            )}
          >
            <RadioGroupItem id={id} value={String(option.value)} className="sr-only" />
            <span className="flex-1">{option.label}</span>
            {selected ? (
              <span aria-hidden="true" className="anim-pop grid size-6 shrink-0 place-items-center rounded-full bg-primary text-on-primary">
                <Check className="size-3.5" strokeWidth={3} />
              </span>
            ) : null}
          </label>
        );
      })}
    </RadioGroup>
  );
}
