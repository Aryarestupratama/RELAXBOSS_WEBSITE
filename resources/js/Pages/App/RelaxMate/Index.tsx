import { useRef, useState, type FormEvent } from 'react';
import { router, usePage } from '@inertiajs/react';
import AppShell from '@/Layouts/AppShell';
import ChatInput from '@/Components/shared/ChatInput';
import ConsentDialog from '@/Components/shared/ConsentDialog';
import ConversationPanel, { type ConversationItem } from '@/Components/shared/ConversationPanel';
import { needsConsent, type SharedConsentProps } from '@/lib/consent';
import { CHAT_DRAFT_KEY, CHAT_SEND_KEY, RELAXMATE_NOTE } from '@/lib/relaxmate';
import { useStartConversation } from '@/lib/useStartConversation';

type IndexProps = {
  conversations: ConversationItem[];
  prev_page_url: string | null;
  next_page_url: string | null;
};

const TOPICS = ['Soal kuliah', 'Susah tidur', 'Cuma pengen cerita'];

/** SCR-017 (awal). Maskot setengah badan, satu kolom cerita, dan riwayat di laci kiri. */
export default function Index({ conversations, prev_page_url, next_page_url }: IndexProps) {
  const consent = usePage<SharedConsentProps>().props.consent ?? null;
  const [consentOpen, setConsentOpen] = useState(needsConsent(consent));
  const { starting, start } = useStartConversation(consent, () => setConsentOpen(true));
  const [draft, setDraft] = useState('');
  const inputRef = useRef<HTMLTextAreaElement>(null);

  /** Cerita dibawa ke Percakapan baru dan dikirim di sana. */
  const begin = () => {
    if (draft.trim() === '') {
      inputRef.current?.focus();
      return;
    }
    if (!needsConsent(consent)) {
      sessionStorage.setItem(CHAT_DRAFT_KEY, draft.trim());
      sessionStorage.setItem(CHAT_SEND_KEY, '1');
    }
    start();
  };

  return (
    <AppShell title="RelaxMate" staggered fill>
      <div className="self-start">
        <ConversationPanel
          conversations={conversations}
          prevUrl={prev_page_url}
          nextUrl={next_page_url}
          starting={starting}
          onStart={start}
        />
      </div>

      <div className="flex min-h-0 flex-1 flex-col overflow-y-auto">
        <div data-load className="m-auto w-full max-w-[45rem] py-4 text-center">
          <div aria-hidden="true" className="relative mx-auto size-35 overflow-hidden rounded-full border-10 border-soft-lavender md:size-50 md:border-12">
            <img
              src="/images/relaxmate/relaxmate-half.webp"
              width={476}
              height={660}
              alt=""
              className="absolute bottom-0 left-1/2 h-[92%] w-auto max-w-none -translate-x-1/2"
            />
          </div>
          <h1 className="mt-6 text-[2.125rem] leading-tight font-extrabold tracking-tight text-text md:mt-8 md:text-[2.625rem]">
            Mau cerita apa hari ini?
          </h1>
          <p className="mt-3 text-text-secondary">Nggak harus rapi. Mulai dari mana aja.</p>

          <div className="mt-6 text-left md:mt-9">
            <ChatInput value={draft} onChange={setDraft} onSend={begin} disabled={starting} textareaRef={inputRef} />
          </div>
          <div className="mt-4 flex flex-wrap justify-center gap-2.5 md:mt-5">
            {TOPICS.map((topic) => (
              <button
                key={topic}
                type="button"
                onClick={() => {
                  setDraft(topic);
                  inputRef.current?.focus();
                }}
                className="min-h-10 rounded-full border border-border bg-card px-4 text-sm text-text hover:bg-surface-alt"
              >
                {topic}
              </button>
            ))}
          </div>
        </div>
      </div>

      <p className="shrink-0 text-center text-xs text-text-secondary">
        {RELAXMATE_NOTE}{' '}
        {/* <a> biasa: Konsultasi adalah halaman Blade */}
        <a href="/konsultasi" className="font-semibold text-text underline underline-offset-2">
          Butuh bantuan sekarang?
        </a>
      </p>

      <ConsentDialog
        open={consentOpen}
        onDecline={() => router.visit('/dashboard')}
        onComplete={() => setConsentOpen(false)}
      />
    </AppShell>
  );
}
