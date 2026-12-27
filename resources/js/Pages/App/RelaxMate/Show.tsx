import { useEffect, useRef, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import AppShell from '@/Layouts/AppShell';
import ChatBubble from '@/Components/shared/ChatBubble';
import ChatInput from '@/Components/shared/ChatInput';
import ConsentDialog from '@/Components/shared/ConsentDialog';
import ConversationPanel, { type ConversationItem } from '@/Components/shared/ConversationPanel';
import CrisisCard from '@/Components/shared/CrisisCard';
import RelaxMateAvatar from '@/Components/shared/RelaxMateAvatar';
import SuggestionCard from '@/Components/shared/SuggestionCard';
import { Alert, AlertDescription } from '@/Components/ui/alert';
import { Button } from '@/Components/ui/button';
import { needsConsent, type SharedConsentProps } from '@/lib/consent';
import { postJson } from '@/lib/http';
import {
  CHAT_DRAFT_KEY,
  CHAT_SEND_KEY,
  RELAXMATE_CONSENT_NEEDED,
  RELAXMATE_DAILY_LIMIT,
  RELAXMATE_GREETING,
  RELAXMATE_NEW,
  RELAXMATE_NOTE,
  RELAXMATE_THINK_MS,
  RELAXMATE_TYPING,
  RELAXMATE_UNANSWERED,
  type ChatMessage,
  type SendResponse,
} from '@/lib/relaxmate';
import { useStartConversation } from '@/lib/useStartConversation';

type ShowProps = {
  conversations: ConversationItem[];
  prev_page_url: string | null;
  next_page_url: string | null;
  conversation: { id: string; label: string; has_crisis: boolean };
  messages: ChatMessage[];
  unanswered: boolean;
  limits: { message_max_chars: number; per_day: number; remaining_today: number };
};

/**
 * SCR-017 (Percakapan). Satu kolom obrolan di tengah; daftar Percakapan ada di laci kiri. Pesan dikirim lewat fetch JSON (API-015); riwayat dari server.
 * Selama balasan ditunggu tampil tiga titik berdenyut.
 */
export default function Show({
  conversations,
  prev_page_url,
  next_page_url,
  conversation,
  messages: initialMessages,
  unanswered: initialUnanswered,
  limits,
}: ShowProps) {
  const consent = usePage<SharedConsentProps>().props.consent ?? null;

  const [messages, setMessages] = useState<ChatMessage[]>(initialMessages);
  const [hasCrisis, setHasCrisis] = useState(conversation.has_crisis);
  const [remaining, setRemaining] = useState(limits.remaining_today);
  const [unanswered, setUnanswered] = useState(initialUnanswered);
  const [draft, setDraft] = useState(() => {
    const carried = sessionStorage.getItem(CHAT_DRAFT_KEY) ?? '';
    sessionStorage.removeItem(CHAT_DRAFT_KEY);
    return carried;
  });
  const [sending, setSending] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [consentOpen, setConsentOpen] = useState(needsConsent(consent));
  // Balasan yang sedang diketik bertahap; saran tindakan menunggu sampai selesai.
  const [speakingId, setSpeakingId] = useState<number | string | null>(null);

  const scrollRef = useRef<HTMLDivElement>(null);
  const inputRef = useRef<HTMLTextAreaElement>(null);
  const firstScroll = useRef(true);
  // Pesan yang sudah ada saat halaman dibuka tidak dianimasikan; hanya balasan baru.
  const initialIds = useRef(new Set<number | string>(initialMessages.map((m) => m.id)));

  const { starting, start } = useStartConversation(consent, () => setConsentOpen(true));

  // Sinkron ulang bila server mengirim data baru (mis. setelah muat ulang).
  useEffect(() => {
    setMessages(initialMessages);
    setUnanswered(initialUnanswered);
    setHasCrisis(conversation.has_crisis);
    setRemaining(limits.remaining_today);
  }, [initialMessages, initialUnanswered, conversation.has_crisis, limits.remaining_today]);

  // Gulir kotak pesan (bukan halaman) ke bawah. Pertama kali langsung, selanjutnya halus.
  useEffect(() => {
    const el = scrollRef.current;
    if (!el) {
      return;
    }
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    el.scrollTo({ top: el.scrollHeight, behavior: reduce || firstScroll.current ? 'auto' : 'smooth' });
    firstScroll.current = false;
  }, [messages.length, sending]);

  const consentDone = consent?.complete ?? false;
  const limitReached = remaining <= 0;
  const canType = consentDone && !limitReached;
  // Kartu bantuan menggantikan Crisis Response; bila krisis terdeteksi tanpa pesan itu, kartu tampil di akhir obrolan.
  const hasCrisisMessage = messages.some((m) => m.role === 'assistant' && m.is_crisis);
  const lastAssistantIndex = messages.map((m) => m.role).lastIndexOf('assistant');

  const scrollToEnd = () => {
    const el = scrollRef.current;
    if (el) {
      el.scrollTop = el.scrollHeight;
    }
  };

  const send = async (retry: boolean) => {
    if (sending) {
      return;
    }

    const content = draft.trim();
    if (!retry) {
      if (content === '') {
        setError('Tulis pesanmu dulu.');
        return;
      }
      if (content.length > limits.message_max_chars) {
        setError(`Pesan terlalu panjang. Maksimal ${limits.message_max_chars} karakter.`);
        return;
      }
    }

    setSending(true);
    setError(null);
    setSpeakingId(null);
    const startedAt = Date.now();

    const tmpId = `tmp-${Date.now()}`;
    if (!retry) {
      setMessages((prev) => [
        ...prev,
        { id: tmpId, role: 'user', content, time: '', is_crisis: false, suggestion: null, pending: true },
      ]);
      setDraft('');
    }

    const result = await postJson<SendResponse>(
      `/app/relaxmate/${conversation.id}/pesan`,
      retry ? { retry: true } : { content },
    );

    // Jeda minimal supaya animasi berpikir terlihat walau balasan datang cepat.
    if (result.ok) {
      const wait = RELAXMATE_THINK_MS - (Date.now() - startedAt);
      if (wait > 0) {
        await new Promise((resolve) => setTimeout(resolve, wait));
      }
    }
    setSending(false);

    if (result.ok) {
      const { user_message, assistant_message, has_crisis, remaining_today } = result.data;
      setMessages((prev) => {
        // Buang pesan sementara (termasuk dari percobaan yang gagal), lalu pakai versi server.
        const kept = prev.filter((m) => typeof m.id === 'number');
        const hasUser = kept.some((m) => m.id === user_message.id);
        return [...(hasUser ? kept : [...kept, user_message]), assistant_message];
      });
      setUnanswered(false);
      setSpeakingId(assistant_message.id);
      setHasCrisis(has_crisis);
      setRemaining(remaining_today);
      inputRef.current?.focus();
      return;
    }

    if (result.code === 'ai_unavailable') {
      // Pesan sudah tersimpan di server: tetap tampil, tawarkan kirim ulang (FR-017).
      setMessages((prev) => prev.map((m) => (m.id === tmpId ? { ...m, pending: false } : m)));
      setUnanswered(true);
      setError(result.message);
      if (!retry) {
        setRemaining((r) => Math.max(0, r - 1));
      }
      return;
    }

    // Selain itu pesan tidak diproses: kembalikan teks ke kolom agar tidak hilang.
    if (!retry) {
      setMessages((prev) => prev.filter((m) => m.id !== tmpId));
      setDraft(content);
    }

    if (result.code === 'consent_required') {
      setConsentOpen(true);
      return;
    }
    if (result.code === 'daily_limit') {
      setRemaining(0);
    }
    if (result.code === 'nothing_to_retry') {
      router.reload();
    }
    setError(result.message);
    inputRef.current?.focus();
  };

  // Cerita dari halaman awal langsung dikirim, sekali.
  useEffect(() => {
    const auto = sessionStorage.getItem(CHAT_SEND_KEY);
    sessionStorage.removeItem(CHAT_SEND_KEY);
    if (auto && canType && draft.trim() !== '') {
      void send(false);
    }
    // Hanya saat halaman dibuka.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  return (
    <AppShell title="RelaxMate" staggered fill tint hideBottomNav>
      <div className="mx-auto grid w-full max-w-[42rem] shrink-0 grid-cols-[1fr_auto_1fr] items-center gap-2 md:pt-2">
        <div className="justify-self-start">
          <ConversationPanel
            conversations={conversations}
            activeId={conversation.id}
            prevUrl={prev_page_url}
            nextUrl={next_page_url}
            starting={starting}
            onStart={start}
          />
        </div>
        <h1 className="flex items-center gap-2.5 text-sm font-bold text-text">
          <RelaxMateAvatar className="size-10! border border-border bg-card!" />
          RelaxMate
        </h1>
        <button
          type="button"
          onClick={start}
          disabled={starting}
          className="inline-flex min-h-11 items-center gap-2 justify-self-end text-left text-sm font-medium text-text hover:text-nav-hover disabled:opacity-60 md:text-sm"
        >
          <Plus className="size-4 shrink-0" aria-hidden="true" />
          {starting ? 'Memproses...' : 'Percakapan baru'}
        </button>
      </div>

      {/* Tinggi dari AppShell `fill`: yang digulir hanya riwayat pesan. */}
      <div data-load className="mx-auto flex min-h-0 w-full max-w-[45rem] flex-1 flex-col">
            <div
              ref={scrollRef}
              tabIndex={0}
              aria-label="Riwayat pesan"
              className="flex flex-1 flex-col overflow-y-auto py-4 md:px-6"
            >
              <p className="mb-6 text-center text-xs text-text-secondary md:mb-8">{conversation.label.split(',')[0]}</p>

              {messages.length === 0 && !sending ? (
                <div className="m-auto flex flex-col items-center text-center">
                  <RelaxMateAvatar size="lg" />
                  <p className="mt-3 max-w-xs text-base font-semibold text-text">{RELAXMATE_GREETING}</p>
                  <p className="mt-1 max-w-xs text-sm text-text-secondary">{RELAXMATE_NEW}</p>
                </div>
              ) : null}

              <ol data-chat role="log" aria-live="polite" aria-label="Percakapan" className="flex flex-col gap-7">
                {messages.map((message, index) => {
                  if (message.role === 'assistant' && message.is_crisis) {
                    return (
                      <li key={message.id}>
                        <CrisisCard />
                      </li>
                    );
                  }

                  const suggestion = message.suggestion;
                  const speaking = message.id === speakingId;
                  const visible =
                    suggestion !== null &&
                    suggestion.type !== 'escalate_crisis' &&
                    !speaking &&
                    index === lastAssistantIndex;

                  return (
                    <ChatBubble
                      key={message.id}
                      message={message}
                      animate={message.role === 'assistant' && !initialIds.current.has(message.id)}
                      typewriter={speaking}
                      showAvatar={message.role === 'assistant' && messages[index - 1]?.role !== 'assistant'}
                      onTypingTick={scrollToEnd}
                      onTypingDone={() => setSpeakingId((current) => (current === message.id ? null : current))}
                    >
                      {visible && suggestion ? <SuggestionCard suggestion={suggestion} /> : null}
                    </ChatBubble>
                  );
                })}

                {hasCrisis && !hasCrisisMessage && speakingId === null && !sending ? (
                  <li>
                    <CrisisCard />
                  </li>
                ) : null}

                {sending ? (
                  <li className="flex items-center gap-3 motion-safe:animate-in motion-safe:fade-in motion-safe:duration-300">
                    <RelaxMateAvatar className="size-10! border border-border bg-card!" />
                    <p role="status" className="flex items-center gap-3 text-sm text-text-secondary">
                      <span className="flex items-center gap-1.5" aria-hidden="true">
                        <span className="size-2 rounded-full bg-brand anim-dot" />
                        <span className="size-2 rounded-full bg-brand anim-dot [animation-delay:200ms]" />
                        <span className="size-2 rounded-full bg-brand anim-dot [animation-delay:400ms]" />
                      </span>
                      {RELAXMATE_TYPING}
                    </p>
                  </li>
                ) : null}
              </ol>
            </div>

            <div className="-mx-4 grid shrink-0 grid-cols-[minmax(0,1fr)] gap-2.5 border-t border-border px-4 pt-4 md:mx-0 md:border-0 md:px-0 md:pt-2">
              {(error || unanswered) && !sending ? (
                <Alert variant="destructive">
                  <AlertDescription>
                    <p>{error ?? RELAXMATE_UNANSWERED}</p>
                    {unanswered ? (
                      <div className="mt-2">
                        <Button variant="outline" className="rounded-full! px-5 text-sm" onClick={() => send(true)}>
                          Coba kirim ulang
                        </Button>
                      </div>
                    ) : null}
                  </AlertDescription>
                </Alert>
              ) : null}

              {!consentDone ? (
                <Alert>
                  <AlertDescription>
                    <p>{RELAXMATE_CONSENT_NEEDED}</p>
                    <div className="mt-2">
                      <Button className="rounded-full! px-5 text-sm" onClick={() => setConsentOpen(true)}>
                        Buka persetujuan
                      </Button>
                    </div>
                  </AlertDescription>
                </Alert>
              ) : null}

              {consentDone && limitReached ? (
                <Alert>
                  <AlertDescription>
                    <p>{RELAXMATE_DAILY_LIMIT}</p>
                    <a
                      href="/konsultasi"
                      className="mt-1 inline-flex min-h-11 items-center font-medium text-primary underline underline-offset-2"
                    >
                      Konsultasi Profesional
                    </a>
                  </AlertDescription>
                </Alert>
              ) : null}

              <ChatInput
                value={draft}
                onChange={setDraft}
                onSend={() => send(false)}
                maxChars={limits.message_max_chars}
                disabled={!canType || sending}
                textareaRef={inputRef}
              />

              <p className="text-center text-xs text-text-secondary">
                {RELAXMATE_NOTE}{' '}
                <a href="/konsultasi" className="font-semibold text-text underline underline-offset-2">
                  Butuh bantuan sekarang?
                </a>
              </p>
            </div>
      </div>

      <ConsentDialog
        open={consentOpen}
        onDecline={() => router.visit('/dashboard')}
        onComplete={() => setConsentOpen(false)}
      />
    </AppShell>
  );
}
