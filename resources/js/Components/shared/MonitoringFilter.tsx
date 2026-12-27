import { Link } from '@inertiajs/react';

type MonitoringFilterProps<K extends string> = {
  /** Nama bagian untuk pembaca layar. */
  label: string;
  basePath: string;
  options: { key: K; label: string }[];
  current: K;
};

/** Saringan pil berupa tautan (`?saring=`). */
export default function MonitoringFilter<K extends string>({ label, basePath, options, current }: MonitoringFilterProps<K>) {
  return (
    <nav aria-label={label} className="flex max-w-full gap-1 overflow-x-auto">
      {options.map((option) => (
        <Link
          key={option.key}
          href={`${basePath}?saring=${option.key}`}
          aria-current={option.key === current ? 'true' : undefined}
          className="inline-flex min-h-11 shrink-0 items-center rounded-full border border-border px-4 text-sm font-medium text-text-secondary hover:text-nav-hover aria-[current=true]:border-transparent aria-[current=true]:bg-soft-lavender aria-[current=true]:font-bold aria-[current=true]:text-text md:min-h-8"
        >
          {option.label}
        </Link>
      ))}
    </nav>
  );
}
