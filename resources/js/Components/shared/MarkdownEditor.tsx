import { useRef } from 'react';
import { cn } from '@/lib/utils';

type MarkdownEditorProps = {
  id: string;
  value: string;
  error?: string;
  maxLength?: number;
  /** Matikan bila hitungan karakter ditampilkan di luar kotak. */
  showCount?: boolean;
  onChange: (value: string) => void;
};

type Tool = { label: string; className?: string } & ({ wrap: [string, string] } | { prefix: string });

const TOOLS: Tool[] = [
  { label: 'Subjudul', prefix: '## ' },
  { label: 'Tebal', className: 'font-bold', wrap: ['**', '**'] },
  { label: 'Miring', className: 'italic', wrap: ['*', '*'] },
  { label: 'Daftar', prefix: '- ' },
  { label: 'Tautan', wrap: ['[', '](https://)'] },
];

/** Kotak tulis Markdown dengan tombol sisip sederhana dan hitungan karakter. */
export default function MarkdownEditor({ id, value, error, maxLength, showCount = true, onChange }: MarkdownEditorProps) {
  const ref = useRef<HTMLTextAreaElement>(null);

  const apply = (tool: Tool) => {
    const area = ref.current;
    if (!area) {
      return;
    }
    let start = area.selectionStart;
    const end = area.selectionEnd;
    let inserted: string;
    let select: [number, number];

    if ('wrap' in tool) {
      const [before, after] = tool.wrap;
      const selected = value.slice(start, end);
      inserted = `${before}${selected}${after}`;
      select = [start + before.length, start + before.length + selected.length];
    } else {
      // Awalan dipasang di tiap baris yang tersentuh pilihan.
      start = value.slice(0, start).lastIndexOf('\n') + 1;
      inserted = value
        .slice(start, end)
        .split('\n')
        .map((line) => `${tool.prefix}${line}`)
        .join('\n');
      select = [start + inserted.length, start + inserted.length];
    }

    onChange(value.slice(0, start) + inserted + value.slice(end));
    requestAnimationFrame(() => {
      area.focus();
      area.setSelectionRange(...select);
    });
  };

  return (
    <div className={cn('overflow-hidden rounded-xl border-[1.5px] bg-card', error ? 'border-destructive' : 'border-input')}>
      <div className="flex flex-wrap items-center gap-x-1 border-b border-border bg-surface-alt px-2">
        {TOOLS.map((tool) => (
          <button
            key={tool.label}
            type="button"
            onClick={() => apply(tool)}
            className={cn('min-h-9 rounded-md px-2 text-xs font-medium hover:bg-soft-lavender/50', tool.className)}
          >
            {tool.label}
          </button>
        ))}
        {showCount ? (
          <span className="ml-auto pr-1 text-xs text-text-secondary tabular-nums">{value.length.toLocaleString('id-ID')} karakter</span>
        ) : null}
      </div>
      <textarea
        ref={ref}
        id={id}
        rows={16}
        maxLength={maxLength}
        aria-invalid={Boolean(error)}
        aria-describedby={error ? `${id}-error` : undefined}
        className="block min-h-80 w-full resize-y bg-card p-4 text-sm leading-6 text-foreground"
        value={value}
        onChange={(event) => onChange(event.target.value)}
      />
    </div>
  );
}
