import AdminShell from '@/Layouts/AdminShell';
import MonitoringMeta from '@/Components/shared/MonitoringMeta';
import { Badge } from '@/Components/ui/badge';
import { formatDate, type MonitoringMessage } from '@/lib/adminMonitoring';
import { cn } from '@/lib/utils';

type ChatShowProps = {
  conversation: {
    pseudo_id: string;
    date: string;
    total_turns: number;
    has_crisis: boolean;
    initial_intent: string | null;
  };
  messages: MonitoringMessage[];
};

/** SCR-022, detail Percakapan: isi tanpa identitas, tanpa jam. Membuka halaman ini sudah tercatat di server. */
export default function ChatShow({ conversation, messages }: ChatShowProps) {
  return (
    <AdminShell title={`Percakapan ${conversation.pseudo_id}`} staggered>
      <div className="mx-auto w-full max-w-[44.5rem]">
        <MonitoringMeta
          backHref="/admin/monitoring/chat"
          title={
            <>
              Percakapan <span className="font-mono">{conversation.pseudo_id}</span>
            </>
          }
        >
          Tanggal {formatDate(conversation.date)} · Giliran {conversation.total_turns} · Intent awal {conversation.initial_intent ?? '-'} ·
          Krisis <span className={cn(conversation.has_crisis && 'font-bold text-crisis-text')}>{conversation.has_crisis ? 'Ya' : 'Tidak'}</span>
        </MonitoringMeta>

        <ol data-load aria-label="Isi Percakapan" className="mt-6 divide-y divide-border border-y border-border">
          {messages.map((message) => {
            const fromUser = message.role === 'user';
            const crisisIntent = message.is_crisis || Boolean(message.intent?.startsWith('Krisis'));

            return (
              <li
                key={message.id}
                className={cn(
                  'space-y-1.5 p-4',
                  fromUser && 'bg-surface-alt',
                  fromUser && message.is_crisis && 'shadow-[inset_4px_0_0_var(--destructive)]',
                )}
              >
                <div className="flex items-center justify-between gap-2">
                  <h2 className="text-xs font-bold">{fromUser ? 'Pengguna' : 'RelaxMate'}</h2>
                  {message.is_crisis ? <Badge variant="crisis">{fromUser ? 'Pemicu krisis' : 'Krisis'}</Badge> : null}
                </div>
                <p className="text-sm break-words whitespace-pre-wrap">{message.content}</p>
                {message.intent || message.confidence !== null || message.suggestion ? (
                  <div className="flex flex-wrap gap-1.5">
                    {message.intent ? <Badge variant={crisisIntent ? 'crisis' : 'secondary'}>{message.intent}</Badge> : null}
                    {message.confidence !== null ? (
                      <Badge variant={message.low_confidence ? 'peach' : 'secondary'}>
                        Keyakinan {message.confidence}%{message.low_confidence ? ' (rendah)' : ''}
                      </Badge>
                    ) : null}
                    {message.suggestion ? <Badge>{message.suggestion}</Badge> : null}
                  </div>
                ) : null}
              </li>
            );
          })}
        </ol>
      </div>
    </AdminShell>
  );
}
