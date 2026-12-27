import { useEffect, useRef, useState, type FormEvent } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { Ellipsis } from 'lucide-react';
import AdminShell from '@/Layouts/AdminShell';
import CreateAdminDialog from '@/Components/shared/CreateAdminDialog';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { SOFT_PILL } from '@/lib/adminTable';
import { SHEET_DIALOG, SHEET_HANDLE } from '@/lib/sheet';
import { toast } from '@/lib/toast';
import { cn } from '@/lib/utils';

type UserRow = {
  id: number;
  email: string;
  is_admin: boolean;
  is_active: boolean;
  is_verified: boolean;
  registered_on: string;
  is_self: boolean;
};

type IndexProps = {
  users: UserRow[];
  search: string;
  prev_page_url: string | null;
  next_page_url: string | null;
};

/** Tanggal WIB (Y-m-d) dari server menjadi "5 Okt 2026". Hanya tanggal, tanpa jam. */
function formatDate(value: string): string {
  const [year, month, day] = value.split('-').map(Number);
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  return `${day} ${months[month - 1] ?? ''} ${year}`;
}

const FILTERS = [
  { value: 'all', label: 'Semua', match: () => true },
  { value: 'active', label: 'Aktif', match: (user: UserRow) => user.is_active },
  { value: 'inactive', label: 'Nonaktif', match: (user: UserRow) => !user.is_active },
  { value: 'unverified', label: 'Belum verifikasi', match: (user: UserRow) => !user.is_verified },
] as const;

const TH = 'bg-surface-alt px-4 py-2 text-left text-xs font-bold first:rounded-tl-[11px] last:rounded-tr-[11px]';
const TD = 'border-t border-border px-4 py-1';

function Dot({ label, className }: { label: string; className: string }) {
  return (
    <span className={cn('inline-flex items-center gap-1 whitespace-nowrap', className)}>
      <span className="size-2 rounded-full bg-current opacity-60" aria-hidden="true" />
      {label}
    </span>
  );
}

function Verified({ user }: { user: UserRow }) {
  return user.is_verified ? <Dot label="Sudah" className="text-text-secondary" /> : <Dot label="Belum" className="text-warning" />;
}

function Active({ user }: { user: UserRow }) {
  return <Dot label={user.is_active ? 'Aktif' : 'Nonaktif'} className={user.is_active ? 'text-text-secondary' : 'font-medium text-text'} />;
}

function Email({ user }: { user: UserRow }) {
  return (
    <span className="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
      <span className="break-all">{user.email}</span>
      {user.is_admin ? <Badge variant="lavender">Admin</Badge> : null}
      {user.is_self ? <Badge variant="outline">Akun kamu</Badge> : null}
    </span>
  );
}

/** Menu titik tiga satu baris. Tertutup lewat Esc atau ketukan di luar. */
function RowMenu({ user, disabled, onSelect }: { user: UserRow; disabled: boolean; onSelect: () => void }) {
  const [open, setOpen] = useState(false);
  const ref = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!open) {
      return;
    }
    const close = (event: Event) => {
      if (event instanceof KeyboardEvent ? event.key === 'Escape' : !ref.current?.contains(event.target as Node)) {
        setOpen(false);
      }
    };
    document.addEventListener('keydown', close);
    document.addEventListener('click', close);
    return () => {
      document.removeEventListener('keydown', close);
      document.removeEventListener('click', close);
    };
  }, [open]);

  // Akun sendiri tidak bisa diubah.
  if (user.is_self) {
    return null;
  }

  return (
    <div ref={ref} className="relative inline-block text-left">
      <button
        type="button"
        aria-expanded={open}
        aria-label={`Aksi untuk ${user.email}`}
        disabled={disabled}
        onClick={() => setOpen(!open)}
        className="grid size-11 place-items-center rounded-full text-text-secondary hover:bg-surface-alt disabled:opacity-50 md:size-9"
      >
        <Ellipsis className="size-4" aria-hidden="true" />
      </button>
      {open ? (
        <div className="absolute top-full right-0 z-20 w-40 rounded-xl border border-border bg-card p-1 shadow-popover">
          <button
            type="button"
            onClick={() => {
              setOpen(false);
              onSelect();
            }}
            className={cn('flex min-h-10 w-full items-center rounded-lg px-3 text-sm hover:bg-surface-alt', user.is_active && 'text-destructive')}
          >
            {user.is_active ? 'Nonaktifkan' : 'Aktifkan'}
          </button>
        </div>
      ) : null}
    </div>
  );
}

type DeactivateDialogProps = {
  user: UserRow | null;
  busy: boolean;
  onCancel: () => void;
  onConfirm: () => void;
};

function DeactivateDialog({ user, busy, onCancel, onConfirm }: DeactivateDialogProps) {
  const ref = useRef<HTMLDialogElement>(null);
  const open = user !== null;

  useEffect(() => {
    const dialog = ref.current;
    if (open && dialog && !dialog.open) {
      dialog.showModal();
    }
    if (!open && dialog?.open) {
      dialog.close();
    }
  }, [open]);

  return (
    <Dialog
      ref={ref}
      className={SHEET_DIALOG}
      aria-labelledby="nonaktif-judul"
      aria-describedby="nonaktif-isi"
      onCancel={(event) => {
        event.preventDefault();
        if (!busy) {
          onCancel();
        }
      }}
    >
      <span className={SHEET_HANDLE} aria-hidden="true" />
      <DialogHeader>
        <DialogTitle id="nonaktif-judul">Nonaktifkan akun ini?</DialogTitle>
        <DialogDescription id="nonaktif-isi">
          Akun <strong className="font-semibold break-all text-text">{user?.email}</strong> tidak akan bisa masuk ke aplikasi dan sesi yang
          sedang aktif langsung diakhiri. Data akun tetap disimpan dan dapat diaktifkan kembali kapan saja.
        </DialogDescription>
      </DialogHeader>
      <DialogFooter>
        <Button type="button" autoFocus variant="outline" className={SOFT_PILL} disabled={busy} onClick={onCancel}>
          Batal
        </Button>
        <Button
          type="button"
          className="min-h-11 rounded-full! border-destructive bg-destructive px-5 py-1.5 text-sm hover:border-destructive hover:bg-destructive/90 md:min-h-9"
          disabled={busy}
          onClick={onConfirm}
        >
          {busy ? 'Memproses...' : 'Nonaktifkan'}
        </Button>
      </DialogFooter>
    </Dialog>
  );
}

function PageLink({ href, label }: { href: string | null; label: string }) {
  return href ? (
    <Button asChild variant="outline" className={SOFT_PILL}>
      <Link href={href}>{label}</Link>
    </Button>
  ) : (
    <Button type="button" variant="outline" className={SOFT_PILL} disabled>
      {label}
    </Button>
  );
}

/** SCR-021: daftar Pengguna terbatas (email, tanggal daftar, verifikasi, aktif) dan nonaktifkan akun. */
export default function Index({ users, search, prev_page_url, next_page_url }: IndexProps) {
  const { errors } = usePage().props as { errors: Partial<Record<string, string>> };
  const [query, setQuery] = useState(search);
  const [filter, setFilter] = useState<(typeof FILTERS)[number]['value']>('all');
  const [target, setTarget] = useState<UserRow | null>(null);
  const [busyId, setBusyId] = useState<number | null>(null);
  const [createOpen, setCreateOpen] = useState(false);

  // Saringan status hanya berlaku pada baris di halaman ini; pencarian email dilakukan server.
  const active = FILTERS.find((item) => item.value === filter) ?? FILTERS[0];
  const rows = users.filter(active.match);
  const emptyText =
    users.length > 0
      ? 'Tidak ada akun dengan status itu di halaman ini.'
      : search !== ''
        ? 'Tidak ada email yang cocok.'
        : 'Belum ada akun terdaftar.';

  const submitSearch = (event: FormEvent) => {
    event.preventDefault();
    router.get('/admin/pengguna', query.trim() === '' ? {} : { q: query.trim() }, { preserveScroll: true });
  };

  const setActive = (user: UserRow, isActive: boolean) => {
    setBusyId(user.id);
    router.patch(
      `/admin/pengguna/${user.id}/status`,
      { is_active: isActive },
      {
        preserveScroll: true,
        onSuccess: () => {
          if (!isActive) {
            toast.success('Akun dinonaktifkan.', {
              duration: 8000,
              action: { label: 'Urungkan', onClick: () => setActive(user, true) },
            });
          }
        },
        onFinish: () => {
          setBusyId(null);
          setTarget(null);
        },
      },
    );
  };

  const menu = (user: UserRow) => (
    <RowMenu user={user} disabled={busyId !== null} onSelect={() => (user.is_active ? setTarget(user) : setActive(user, true))} />
  );

  return (
    <AdminShell title="Pengguna" staggered>
      <header data-load className="flex flex-col items-start gap-3 md:flex-row md:justify-between">
        <div>
          <h1 className="text-h1 leading-tight font-bold tracking-tight">Pengguna</h1>
          <p className="mt-1 text-sm text-text-secondary">Daftar terbatas: email, tanggal daftar, status verifikasi, dan status aktif.</p>
        </div>
        <Button type="button" className="rounded-full! px-5 text-sm" onClick={() => setCreateOpen(true)}>
          Tambah admin
        </Button>
      </header>

      <div data-load className="mt-6 flex flex-col-reverse gap-2 md:flex-row md:items-center md:justify-between md:border-b md:border-border md:pb-4">
        <div role="group" aria-label="Saring status" className="flex gap-1 overflow-x-auto">
          {FILTERS.map(({ value, label }) => (
            <button
              key={value}
              type="button"
              aria-pressed={filter === value}
              onClick={() => setFilter(value)}
              className="min-h-9 shrink-0 rounded-full px-4 text-sm font-medium text-text-secondary aria-pressed:bg-soft-lavender aria-pressed:font-bold aria-pressed:text-text"
            >
              {label}
            </button>
          ))}
        </div>
        <form role="search" onSubmit={submitSearch} className="flex items-center gap-2">
          {search !== '' ? (
            <Link href="/admin/pengguna" className="shrink-0 text-xs text-text-secondary underline underline-offset-4">
              Hapus pencarian
            </Link>
          ) : null}
          <Input
            type="search"
            aria-label="Cari email"
            placeholder="Cari email"
            maxLength={100}
            className="text-sm md:w-72"
            value={query}
            onChange={(event) => setQuery(event.target.value)}
          />
        </form>
      </div>

      <div data-load className="mt-6">
        {errors.user_status ? (
          <p role="alert" className="mb-3 text-sm text-destructive">
            {errors.user_status}
          </p>
        ) : null}

        <div className="hidden rounded-xl border border-border md:block">
          <table className="w-full border-separate border-spacing-0 text-sm">
            <caption className="sr-only">Daftar akun pengguna</caption>
            <thead>
              <tr>
                <th scope="col" className={TH}>Email</th>
                <th scope="col" className={TH}>Terdaftar</th>
                <th scope="col" className={TH}>Verifikasi</th>
                <th scope="col" className={TH}>Status</th>
                <th scope="col" className={TH}>
                  <span className="sr-only">Aksi</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {rows.map((user) => (
                <tr key={user.id} className={cn('h-12', !user.is_active && 'text-text-secondary [&>*]:bg-surface-alt/50')}>
                  <th scope="row" className={cn(TD, 'text-left font-normal')}>
                    <Email user={user} />
                  </th>
                  <td className={cn(TD, 'whitespace-nowrap text-text-secondary')}>{formatDate(user.registered_on)}</td>
                  <td className={TD}>
                    <Verified user={user} />
                  </td>
                  <td className={TD}>
                    <Active user={user} />
                  </td>
                  <td className={cn(TD, 'text-right')}>{menu(user)}</td>
                </tr>
              ))}
              {rows.length === 0 ? (
                <tr>
                  <td colSpan={5} className="border-t border-border px-4 py-8 text-center text-text-secondary">
                    {emptyText}
                  </td>
                </tr>
              ) : null}
            </tbody>
          </table>
        </div>

        <ul className="divide-y divide-border rounded-xl border border-border md:hidden">
          {rows.map((user) => (
            <li
              key={user.id}
              className={cn('flex items-center justify-between gap-2 px-4 py-2 first:rounded-t-xl last:rounded-b-xl', !user.is_active && 'bg-surface-alt/50')}
            >
              <div className="min-w-0">
                <p className="text-sm font-semibold">
                  <Email user={user} />
                </p>
                <p className="flex flex-wrap gap-x-2 text-xs text-text-secondary">
                  <span>{formatDate(user.registered_on)}</span>
                  <Verified user={user} />
                  <Active user={user} />
                </p>
              </div>
              {menu(user)}
            </li>
          ))}
          {rows.length === 0 ? <li className="px-4 py-8 text-center text-sm text-text-secondary">{emptyText}</li> : null}
        </ul>

        {users.length > 0 ? (
          <nav aria-label="Halaman pengguna" className="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p className="text-xs text-text-secondary">{users.length} di halaman ini</p>
            <div className="flex gap-2">
              <PageLink href={prev_page_url} label="Sebelumnya" />
              <PageLink href={next_page_url} label="Berikutnya" />
            </div>
          </nav>
        ) : null}

        <p className="mt-4 text-xs text-text-secondary">
          Hanya data terbatas yang tampil, dan akun nonaktif tidak bisa masuk tetapi datanya tidak dihapus.
        </p>
      </div>

      <DeactivateDialog
        user={target}
        busy={busyId !== null}
        onCancel={() => setTarget(null)}
        onConfirm={() => {
          if (target) {
            setActive(target, false);
          }
        }}
      />
      <CreateAdminDialog open={createOpen} onClose={() => setCreateOpen(false)} />
    </AdminShell>
  );
}
