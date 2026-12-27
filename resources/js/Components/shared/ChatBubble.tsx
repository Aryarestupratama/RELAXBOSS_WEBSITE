import type { ReactNode } from 'react';
import RelaxMateAvatar from '@/Components/shared/RelaxMateAvatar';
import TypewriterText from '@/Components/shared/TypewriterText';
import type { ChatMessage } from '@/lib/relaxmate';

type ChatBubbleProps = {
  message: Pick<ChatMessage, 'role' | 'content' | 'pending'>;
  /** Masuk dengan gerak halus (balasan baru). Dimatikan otomatis bila pengguna meminta gerak dikurangi. */
  animate?: boolean;
  /** Teks tampil bertahap seperti diketik (balasan baru). */
  typewriter?: boolean;
  onTypingTick?: () => void;
  onTypingDone?: () => void;
  /** Balasan RelaxMate: tampilkan avatar (balasan beruntun hanya yang pertama; lainnya memakai ruang kosong selebar avatar). */
  showAvatar?: boolean;
  /** Saran tindakan (CMP-019) yang tampil tepat di bawah balasan. */
  children?: ReactNode;
};

/**
 * CMP-007 (bagian pesan). Pesan pengguna rata kanan dalam gelembung ungu muda; balasan RelaxMate rata kiri tanpa gelembung,
 * di samping avatar. Teks biasa: React meng-escape isi, `whitespace-pre-wrap` menjaga baris baru; tanpa HTML atau Markdown
 * (Architecture 6.3).
 */
export default function ChatBubble({
  message,
  animate = false,
  typewriter = false,
  onTypingTick,
  onTypingDone,
  showAvatar = false,
  children,
}: ChatBubbleProps) {
  const mine = message.role === 'user';

  return (
    <li
      className={`flex flex-col gap-3 ${
        animate ? 'motion-safe:animate-in motion-safe:fade-in motion-safe:slide-in-from-bottom-2 motion-safe:duration-300' : ''
      }`}
    >
      <div className={`flex w-full items-start gap-3 ${mine ? 'justify-end' : ''}`}>
        {mine ? null : showAvatar ? (
          <RelaxMateAvatar className="size-10! border border-border bg-card!" />
        ) : (
          <span aria-hidden="true" className="size-10 shrink-0" />
        )}
        <div
          className={`min-w-0 text-text ${
            mine
              ? 'max-w-[85%] rounded-3xl rounded-br-lg bg-soft-lavender px-4 py-3 leading-relaxed md:max-w-[78%] md:px-5 md:py-4'
              : 'max-w-[36rem] flex-1 text-[1.0625rem] leading-relaxed md:text-lg'
          } ${message.pending ? 'opacity-70' : ''}`}
        >
          <span className="sr-only">{mine ? 'Kamu' : 'RelaxMate'}: </span>
          <p className="whitespace-pre-wrap break-words">
            {typewriter ? (
              <TypewriterText text={message.content} onTick={onTypingTick} onDone={onTypingDone} />
            ) : (
              message.content
            )}
          </p>
        </div>
      </div>
      {children ? <div className="w-full pl-13">{children}</div> : null}
    </li>
  );
}
