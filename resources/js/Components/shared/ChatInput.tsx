import { useEffect, useRef, type KeyboardEvent, type Ref } from 'react';
import { ArrowRight } from 'lucide-react';

type ChatInputProps = {
  value: string;
  onChange: (value: string) => void;
  onSend: () => void;
  /** Tanpa batas di halaman awal; dicek lagi saat dikirim di Percakapan. */
  maxChars?: number;
  disabled?: boolean;
  textareaRef?: Ref<HTMLTextAreaElement>;
};

const MAX_ROWS_PX = 128; // sekitar 4 baris

/**
 * CMP-007 (bagian input). Wadah membulat dengan cincin fokus di wadah (kolom teks tanpa outline sendiri); tumbuh hingga 4 baris;
 * Enter kirim, Shift+Enter baris baru.
 * Enter saat komposisi IME tidak mengirim.
 */
export default function ChatInput({ value, onChange, onSend, maxChars, disabled = false, textareaRef }: ChatInputProps) {
  const innerRef = useRef<HTMLTextAreaElement | null>(null);
  const tooLong = maxChars !== undefined && value.length > maxChars;
  // Penghitung baru muncul saat mendekati batas.
  const showCounter = maxChars !== undefined && value.length > maxChars * 0.8;

  useEffect(() => {
    const el = innerRef.current;
    if (!el) {
      return;
    }
    el.style.height = 'auto';
    el.style.height = `${Math.min(el.scrollHeight, MAX_ROWS_PX)}px`;
  }, [value]);

  const onKeyDown = (event: KeyboardEvent<HTMLTextAreaElement>) => {
    if (event.key === 'Enter' && !event.shiftKey && !event.nativeEvent.isComposing) {
      event.preventDefault();
      if (!disabled) {
        onSend();
      }
    }
  };

  const setRefs = (node: HTMLTextAreaElement | null) => {
    innerRef.current = node;
    if (typeof textareaRef === 'function') {
      textareaRef(node);
    } else if (textareaRef) {
      (textareaRef as { current: HTMLTextAreaElement | null }).current = node;
    }
  };

  return (
    <div>
      <label htmlFor="chat-input" className="sr-only">
        Pesanmu
      </label>
      <div
        className={`flex items-end gap-2 rounded-[2rem] border bg-card py-2 pr-2.5 pl-5 shadow-card focus-within:ring-2 focus-within:ring-ring md:pl-6 ${
          tooLong ? 'border-destructive' : 'border-border'
        } ${disabled ? 'opacity-60' : ''}`}
      >
        <textarea
          id="chat-input"
          ref={setRefs}
          rows={1}
          value={value}
          disabled={disabled}
          aria-invalid={tooLong}
          aria-describedby={showCounter ? 'chat-counter' : undefined}
          placeholder="Tulis di sini..."
          onChange={(event) => onChange(event.target.value)}
          onKeyDown={onKeyDown}
          className="min-h-11 min-w-0 flex-1 resize-none bg-transparent py-2.5 text-base text-foreground outline-none placeholder:text-text-muted disabled:cursor-not-allowed"
        />
        <button
          type="button"
          onClick={onSend}
          disabled={disabled || tooLong}
          aria-label="Kirim pesan"
          className="grid size-11 shrink-0 place-items-center rounded-full bg-primary text-on-primary hover:bg-nav-hover disabled:opacity-50"
        >
          <ArrowRight className="size-4" aria-hidden="true" />
        </button>
      </div>
      {showCounter ? (
        <p id="chat-counter" className={`mt-1 text-right text-xs ${tooLong ? 'text-destructive' : 'text-text-muted'}`}>
          {value.length}/{maxChars} karakter
        </p>
      ) : null}
    </div>
  );
}
