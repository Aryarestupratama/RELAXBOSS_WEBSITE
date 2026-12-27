import type { MoodValue } from '@/lib/mood';
import { cn } from '@/lib/utils';

const FILL: Record<MoodValue, string> = {
  1: 'fill-mood-1',
  2: 'fill-mood-2',
  3: 'fill-mood-3',
  4: 'fill-mood-4',
  5: 'fill-mood-5',
};

const MOUTH: Record<MoodValue, string> = {
  1: 'M26 45q6-5 12 0',
  2: 'M27 45q5-4 10 0',
  3: 'M26 44h12',
  4: 'M26 42q6 6 12 0',
  5: 'M24 41q8 10 16 0',
};

/** Wajah mood datar. Selalu dekoratif: nama mood ditulis atau diberi label oleh pemakainya. */
export default function MoodGhost({ level, className }: { level: MoodValue; className?: string }) {
  return (
    <svg viewBox="0 0 64 74" className={cn('shrink-0', className)} aria-hidden="true" focusable="false">
      <path
        className={FILL[level]}
        d="M32 0C13 0 1 14 1 36c0 17 2 30 10 35 3 2 7-1 11-1s6 3 10 3 6-3 10-3 8 3 11 1c8-5 10-18 10-35C63 14 51 0 32 0Z"
      />
      <circle cx="23" cy="32" r="3.2" className="fill-text" />
      <circle cx="41" cy="32" r="3.2" className="fill-text" />
      <path d={MOUTH[level]} fill="none" className="stroke-text" strokeWidth="2.8" strokeLinecap="round" />
    </svg>
  );
}
