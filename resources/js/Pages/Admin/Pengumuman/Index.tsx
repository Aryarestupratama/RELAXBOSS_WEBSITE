import { Link } from '@inertiajs/react';
import AdminShell from '@/Layouts/AdminShell';
import TablePager from '@/Components/shared/TablePager';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Table, TableBody, TableCaption, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table';
import { STATE_LABEL } from '@/lib/adminArticle';
import { SOFT_PILL } from '@/lib/adminTable';

type AnnouncementState = 'draft' | 'scheduled' | 'live';

type AnnouncementRow = {
  id: number;
  title: string;
  state: AnnouncementState;
  published_label: string | null;
  updated_label: string;
};

type IndexProps = {
  announcements: AnnouncementRow[];
  prev_page_url: string | null;
  next_page_url: string | null;
};

const STATE_VARIANT = { live: 'mint', scheduled: 'sky', draft: 'secondary' } as const;

const HEAD = 'h-8 px-4 text-xs font-bold tracking-normal text-text';

function StateBadge({ state }: { state: AnnouncementState }) {
  return <Badge variant={STATE_VARIANT[state]}>{STATE_LABEL[state]}</Badge>;
}

function EditButton({ announcement }: { announcement: AnnouncementRow }) {
  return (
    <Button asChild variant="outline" className={SOFT_PILL}>
      <Link href={`/admin/pengumuman/${announcement.id}/ubah`} aria-label={`Ubah ${announcement.title}`}>
        Ubah
      </Link>
    </Button>
  );
}

function NewButton() {
  return (
    <Button asChild className="rounded-full! px-5 text-sm">
      <Link href="/admin/pengumuman/baru">Pengumuman baru</Link>
    </Button>
  );
}

/** SCR-028: daftar pengumuman. Konten global; tidak ada data pengguna. */
export default function Index({ announcements, prev_page_url, next_page_url }: IndexProps) {
  return (
    <AdminShell title="Pengumuman" staggered>
      <header data-load className="flex flex-col items-start gap-3 md:flex-row md:justify-between">
        <div>
          <h1 className="text-h1 leading-tight font-bold tracking-tight">Pengumuman</h1>
          <p className="mt-1 text-sm text-text-secondary">Tulis kabar pembaruan website yang dibaca pengguna di lonceng.</p>
        </div>
        <NewButton />
      </header>

      <div data-load className="mt-8">
        {announcements.length === 0 ? (
          <div className="flex flex-col items-center gap-3 rounded-xl border border-border px-6 py-16 text-center">
            <h2 className="text-h3 font-bold">Belum ada pengumuman</h2>
            <p className="max-w-md text-sm text-text-secondary">
              Tulis kabar pembaruan pertama agar pengguna dapat membacanya di lonceng notifikasi.
            </p>
            <NewButton />
          </div>
        ) : (
          <>
            <div className="hidden overflow-hidden rounded-xl border border-border md:block">
              <Table>
                <TableCaption className="sr-only">Daftar pengumuman</TableCaption>
                <TableHeader>
                  <TableRow className="bg-surface-alt hover:bg-surface-alt">
                    <TableHead className={HEAD}>Pengumuman</TableHead>
                    <TableHead className={HEAD}>Status</TableHead>
                    <TableHead className={HEAD}>Terbit (WIB)</TableHead>
                    <TableHead className={HEAD}>Diubah (WIB)</TableHead>
                    <TableHead className={`${HEAD} text-right`}>Aksi</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {announcements.map((announcement) => (
                    <TableRow key={announcement.id}>
                      <TableHead scope="row" className="h-auto px-4 py-3 text-sm font-semibold whitespace-normal text-text">
                        {announcement.title}
                      </TableHead>
                      <TableCell className="px-4">
                        <StateBadge state={announcement.state} />
                      </TableCell>
                      <TableCell className="px-4 whitespace-nowrap text-text-secondary">{announcement.published_label ?? '-'}</TableCell>
                      <TableCell className="px-4 whitespace-nowrap text-text-secondary">{announcement.updated_label}</TableCell>
                      <TableCell className="px-4 text-right">
                        <EditButton announcement={announcement} />
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>

            <ul className="space-y-3 md:hidden">
              {announcements.map((announcement) => (
                <li key={announcement.id} className="rounded-xl border border-border p-4">
                  <div className="flex items-start justify-between gap-3">
                    <p className="min-w-0 text-sm font-semibold break-words">{announcement.title}</p>
                    <StateBadge state={announcement.state} />
                  </div>
                  <dl className="mt-3 grid grid-cols-2 gap-3 border-t border-border pt-2 text-sm">
                    <div>
                      <dt className="text-xs text-text-secondary">Terbit (WIB)</dt>
                      <dd>{announcement.published_label ?? '-'}</dd>
                    </div>
                    <div>
                      <dt className="text-xs text-text-secondary">Diubah (WIB)</dt>
                      <dd>{announcement.updated_label}</dd>
                    </div>
                  </dl>
                  <div className="mt-3 flex justify-end">
                    <EditButton announcement={announcement} />
                  </div>
                </li>
              ))}
            </ul>
          </>
        )}

        {prev_page_url || next_page_url ? (
          <div className="mt-3">
            <TablePager label="Halaman pengumuman" prevUrl={prev_page_url} nextUrl={next_page_url} />
          </div>
        ) : null}

        <p className="mt-2 text-xs text-text-secondary">Pengumuman tidak dihapus (kembalikan ke draf).</p>
      </div>
    </AdminShell>
  );
}
