import { useState } from 'react';
import { Link } from '@inertiajs/react';
import AdminShell from '@/Layouts/AdminShell';
import TablePager from '@/Components/shared/TablePager';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Table, TableBody, TableCaption, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table';
import { STATE_LABEL } from '@/lib/adminArticle';
import { SOFT_PILL } from '@/lib/adminTable';

type ArticleState = 'draft' | 'scheduled' | 'live';

type ArticleRow = {
  id: number;
  slug: string;
  title: string;
  category_label: string;
  state: ArticleState;
  is_demo: boolean;
  published_label: string | null;
  updated_label: string;
  public_url: string | null;
};

type IndexProps = {
  articles: ArticleRow[];
  prev_page_url: string | null;
  next_page_url: string | null;
};

const STATE_VARIANT = { live: 'mint', scheduled: 'sky', draft: 'secondary' } as const;

const FILTERS = [
  { value: 'all', label: 'Semua' },
  { value: 'live', label: 'Terbit' },
  { value: 'draft', label: 'Draf' },
] as const;

const HEAD = 'h-8 px-4 text-xs font-bold tracking-normal text-text';

function StateBadges({ article }: { article: ArticleRow }) {
  return (
    <span className="flex flex-wrap gap-1.5">
      <Badge variant={STATE_VARIANT[article.state]}>{STATE_LABEL[article.state]}</Badge>
      {article.is_demo ? <Badge variant="peach">Contoh</Badge> : null}
    </span>
  );
}

function Title({ article }: { article: ArticleRow }) {
  return (
    <span className="min-w-0">
      <span className="block text-sm font-semibold">{article.title}</span>
      <span className="mt-0.5 block text-xs font-normal break-all text-text-secondary">
        {article.category_label} · {article.slug}
      </span>
    </span>
  );
}

function Actions({ article }: { article: ArticleRow }) {
  return (
    <span className="flex justify-end gap-1">
      {article.public_url ? (
        <Button asChild variant="outline" className={SOFT_PILL}>
          <a href={article.public_url} target="_blank" rel="noopener" aria-label={`Lihat ${article.title} di halaman Publik (tab baru)`}>
            Lihat
          </a>
        </Button>
      ) : null}
      <Button asChild variant="outline" className={SOFT_PILL}>
        <Link href={`/admin/artikel/${article.id}/ubah`} aria-label={`Ubah ${article.title}`}>
          Ubah
        </Link>
      </Button>
    </span>
  );
}

function NewButton() {
  return (
    <Button asChild className="rounded-full! px-5 text-sm">
      <Link href="/admin/artikel/baru">Artikel baru</Link>
    </Button>
  );
}

/** SCR-026: daftar artikel. Konten publik; tidak ada data pengguna. */
export default function Index({ articles, prev_page_url, next_page_url }: IndexProps) {
  const [filter, setFilter] = useState<(typeof FILTERS)[number]['value']>('all');
  const [query, setQuery] = useState('');

  // Saringan hanya berlaku pada baris di halaman ini.
  const needle = query.trim().toLowerCase();
  const rows = articles.filter(
    (article) =>
      (filter === 'all' || article.state === filter) &&
      (needle === '' || article.title.toLowerCase().includes(needle) || article.slug.includes(needle)),
  );

  return (
    <AdminShell title="Artikel" staggered>
      <header data-load className="flex flex-col items-start gap-3 md:flex-row md:justify-between">
        <div>
          <h1 className="text-h1 leading-tight font-bold tracking-tight">Artikel</h1>
          <p className="mt-1 text-sm text-text-secondary">Tulis dan terbitkan artikel edukasi untuk halaman Publik.</p>
        </div>
        <NewButton />
      </header>

      <div data-load className="mt-6 flex flex-col gap-2 md:flex-row md:items-center md:justify-between md:border-b md:border-border md:pb-4">
        <div role="group" aria-label="Saring status" className="flex gap-1">
          {FILTERS.map(({ value, label }) => (
            <button
              key={value}
              type="button"
              aria-pressed={filter === value}
              onClick={() => setFilter(value)}
              className="min-h-9 rounded-full px-4 text-sm font-medium text-text-secondary aria-pressed:bg-soft-lavender aria-pressed:font-bold aria-pressed:text-text"
            >
              {label}
            </button>
          ))}
        </div>
        <Input
          type="search"
          aria-label="Cari judul atau slug"
          placeholder="Cari judul atau slug..."
          className="text-sm md:max-w-72"
          value={query}
          onChange={(event) => setQuery(event.target.value)}
        />
      </div>

      <div data-load className="mt-8">
        {rows.length === 0 ? (
          <div className="flex flex-col items-center gap-3 rounded-xl border border-border px-6 py-16 text-center">
            <h2 className="text-h3 font-bold">{articles.length === 0 ? 'Belum ada artikel' : 'Tidak ada artikel yang cocok'}</h2>
            <p className="max-w-md text-sm text-text-secondary">
              {articles.length === 0
                ? 'Mulai tulis artikel edukasi pertama untuk ditampilkan di halaman Publik.'
                : 'Ubah saringan atau kata kunci untuk melihat artikel di halaman ini.'}
            </p>
            {articles.length === 0 ? <NewButton /> : null}
          </div>
        ) : (
          <>
            <div className="hidden overflow-hidden rounded-xl border border-border md:block">
              <Table>
                <TableCaption className="sr-only">Daftar artikel</TableCaption>
                <TableHeader>
                  <TableRow className="bg-surface-alt hover:bg-surface-alt">
                    <TableHead className={HEAD}>Artikel</TableHead>
                    <TableHead className={HEAD}>Status</TableHead>
                    <TableHead className={HEAD}>Terbit (WIB)</TableHead>
                    <TableHead className={HEAD}>Diubah (WIB)</TableHead>
                    <TableHead className={`${HEAD} text-right`}>Aksi</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {rows.map((article) => (
                    <TableRow key={article.id}>
                      <TableHead scope="row" className="h-auto px-4 py-3 whitespace-normal text-text">
                        <Title article={article} />
                      </TableHead>
                      <TableCell className="px-4">
                        <StateBadges article={article} />
                      </TableCell>
                      <TableCell className="px-4 whitespace-nowrap text-text-secondary">{article.published_label ?? '-'}</TableCell>
                      <TableCell className="px-4 whitespace-nowrap text-text-secondary">{article.updated_label}</TableCell>
                      <TableCell className="px-4 text-right">
                        <Actions article={article} />
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>

            <ul className="divide-y divide-border rounded-xl border border-border md:hidden">
              {rows.map((article) => (
                <li key={article.id} className="p-4">
                  <div className="flex items-start justify-between gap-3">
                    <Title article={article} />
                    <StateBadges article={article} />
                  </div>
                  <dl className="mt-3 grid grid-cols-2 gap-3 border-t border-border pt-2 text-sm">
                    <div>
                      <dt className="text-xs text-text-secondary">Terbit (WIB)</dt>
                      <dd>{article.published_label ?? '-'}</dd>
                    </div>
                    <div>
                      <dt className="text-xs text-text-secondary">Diubah (WIB)</dt>
                      <dd>{article.updated_label}</dd>
                    </div>
                  </dl>
                  <div className="mt-3">
                    <Actions article={article} />
                  </div>
                </li>
              ))}
            </ul>
          </>
        )}

        {prev_page_url || next_page_url ? (
          <div className="mt-3">
            <TablePager label="Halaman artikel" prevUrl={prev_page_url} nextUrl={next_page_url} />
          </div>
        ) : null}

        <p className="mt-2 text-xs text-text-secondary">
          Artikel tidak dihapus (kembalikan ke draf), dan sebelum terbit pastikan tidak ada klaim diagnosis, UMB, atau validasi psikolog
          yang belum terkonfirmasi.
        </p>
      </div>
    </AdminShell>
  );
}
