import { Link } from '@inertiajs/react';
import { ChevronRight, ClipboardList } from 'lucide-react';
import AppShell from '@/Layouts/AppShell';
import EmptyState from '@/Components/shared/EmptyState';
import { Button } from '@/Components/ui/button';

type SummaryItem = {
  id: number;
  assessment_name: string;
  completed_at: string;
};

type IndexProps = {
  attempts: SummaryItem[];
  prev_page_url: string | null;
  next_page_url: string | null;
};

const pillButton = 'rounded-full! px-5 text-sm';

/** "24 November 2026, 14.11 WIB" -> "November 2026". */
const monthOf = (completedAt: string): string => completedAt.split(',')[0].split(' ').slice(1).join(' ');

/** SCR-015 */
export default function Index({ attempts, prev_page_url, next_page_url }: IndexProps) {
  // Server sudah mengurutkan dari yang terbaru, jadi urutan bulan ikut terjaga.
  const months = new Map<string, SummaryItem[]>();
  attempts.forEach((attempt) => {
    const month = monthOf(attempt.completed_at);
    months.set(month, [...(months.get(month) ?? []), attempt]);
  });

  return (
    <AppShell title="Riwayat asesmen" staggered>
      <div className="mx-auto w-full max-w-[39.5rem] md:pt-10">
        <header data-load>
          <h1 className="text-[2.125rem] leading-tight font-extrabold tracking-tight text-text md:text-[3.125rem] md:leading-[1.2]">
            Riwayat asesmen
          </h1>
          <p className="mt-3 text-base leading-relaxed text-text-secondary md:mt-4 md:text-xl">
            Cuma kamu yang perlu baca ini pelan-pelan.
          </p>
        </header>

        {attempts.length === 0 ? (
          <div data-load className="mt-8 border-t border-border py-8 md:mt-12">
            <EmptyState
              icon={ClipboardList}
              title="Belum ada riwayat"
              message="Belum ada hasil. Mulai Asesmen pertamamu untuk mengenali kondisimu."
              action={
                <Button asChild className={pillButton}>
                  <Link href="/app/asesmen">Mulai asesmen</Link>
                </Button>
              }
            />
          </div>
        ) : (
          <>
            {Array.from(months, ([month, items]) => (
              <section key={month} data-load className="mt-8 md:mt-12">
                <h2 className="border-b border-border pb-3 text-sm font-bold text-text-secondary">{month}</h2>
                <ul>
                  {items.map((attempt) => (
                    <li key={attempt.id}>
                      <Link
                        href={`/app/riwayat/${attempt.id}`}
                        className="-mx-4 flex items-center justify-between gap-4 rounded-3xl border-b border-border px-4 py-6 transition-colors hover:bg-surface-alt"
                      >
                        <span className="min-w-0">
                          <span className="block text-base font-bold text-text md:text-lg">{attempt.assessment_name}</span>
                          <span className="mt-1 block text-sm text-text-secondary">{attempt.completed_at}</span>
                        </span>
                        <ChevronRight className="size-4 shrink-0 text-text-secondary" aria-hidden="true" />
                      </Link>
                    </li>
                  ))}
                </ul>
              </section>
            ))}

          {prev_page_url || next_page_url ? (
            <nav aria-label="Halaman riwayat" className="mt-8 flex justify-between gap-3">
              {prev_page_url ? (
                <Button asChild variant="outline" className={pillButton}>
                  <Link href={prev_page_url}>Sebelumnya</Link>
                </Button>
              ) : (
                <span />
              )}
              {next_page_url ? (
                <Button asChild variant="outline" className={pillButton}>
                  <Link href={next_page_url}>Berikutnya</Link>
                </Button>
              ) : null}
            </nav>
          ) : null}
          </>
        )}
      </div>
    </AppShell>
  );
}
