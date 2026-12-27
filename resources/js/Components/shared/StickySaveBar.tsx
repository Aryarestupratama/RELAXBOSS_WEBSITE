import { Link } from '@inertiajs/react';
import { Button } from '@/Components/ui/button';
import { SOFT_PILL } from '@/lib/adminTable';
import { cn } from '@/lib/utils';

type StickySaveBarProps = {
  statusText: string;
  hasErrors: boolean;
  isDirty: boolean;
  processing: boolean;
  cancelHref: string;
  submitLabel: string;
};

/** Bar simpan selebar layar yang menempel di bawah; harus di dalam `<form>`. */
export default function StickySaveBar({ statusText, hasErrors, isDirty, processing, cancelHref, submitLabel }: StickySaveBarProps) {
  return (
    // border-image melebarkan latar bar selebar layar tanpa gulir samping.
    <div className="sticky bottom-0 z-30 flex flex-wrap items-center justify-between gap-3 py-3 [border-image:linear-gradient(var(--border)_1px,var(--card)_1px)_fill_0//0_100vmax]">
      <p aria-live="polite" className={cn('flex items-center gap-2 text-sm', hasErrors ? 'text-destructive' : 'text-text-secondary')}>
        {isDirty && !hasErrors ? <span className="size-1.5 rounded-full bg-warning" aria-hidden="true" /> : null}
        {statusText}
      </p>
      <div className="ml-auto flex gap-2">
        <Button asChild variant="outline" className={SOFT_PILL}>
          <Link href={cancelHref}>Batal</Link>
        </Button>
        <Button type="submit" disabled={processing} className="min-h-11 rounded-full! px-5 py-1.5 text-sm md:min-h-9">
          {submitLabel}
        </Button>
      </div>
    </div>
  );
}
