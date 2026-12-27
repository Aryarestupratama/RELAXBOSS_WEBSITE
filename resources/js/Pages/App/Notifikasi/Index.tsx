import { useEffect, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import AppShell from '@/Layouts/AppShell';
import NotificationList from '@/Components/shared/NotificationList';
import PageHeader from '@/Components/shared/PageHeader';
import { Alert, AlertDescription } from '@/Components/ui/alert';
import { Card } from '@/Components/ui/card';
import type { ActionNotification, AnnouncementNotification, NotificationItem } from '@/lib/notification';

type IndexProps = {
  items: NotificationItem[];
};

/** SCR-027. Dihitung saat dibuka (ADR-019); pengingat dan ajakan lebih dulu, lalu pengumuman. */
export default function Index({ items }: IndexProps) {
  const announcements = items.filter((item): item is AnnouncementNotification => item.kind === 'announcement');

  // Penanda belum dibaca diambil saat halaman dibuka; setelah ditandai dibaca di server, kartu tetap menampilkannya
  // selama halaman ini terbuka agar pengguna tidak kehilangan petunjuk.
  const [freshKeys] = useState(() => new Set(announcements.filter((item) => item.unread).map((item) => item.key)));
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState('');

  useEffect(() => {
    if (freshKeys.size === 0) {
      return;
    }
    router.post('/app/notifikasi/dibaca', {}, { preserveState: true, preserveScroll: true, replace: true });
  }, [freshKeys]);

  const dismiss = (item: ActionNotification) => {
    router.post(
      '/app/notifikasi/tutup',
      { kind: item.kind },
      {
        preserveState: true,
        preserveScroll: true,
        onStart: () => {
          setError(null);
          setNotice('');
        },
        onSuccess: () => setNotice('Notifikasi ditutup untuk hari ini.'),
        onError: () => setError('Belum bisa menutup notifikasi ini. Coba lagi sebentar lagi.'),
      },
    );
  };

  return (
    <AppShell title="Notifikasi" staggered>
      <div className="mx-auto w-full max-w-2xl min-w-0">
        <PageHeader title="Notifikasi" />

        <p role="status" className="sr-only">
          {notice}
        </p>
        {error ? (
          <Alert variant="destructive" className="mb-4">
            <CircleAlert aria-hidden="true" />
            <AlertDescription>{error}</AlertDescription>
          </Alert>
        ) : null}

        <Card data-load className="gap-0 overflow-hidden p-0">
          <NotificationList items={items} freshKeys={freshKeys} onDismiss={dismiss} />
        </Card>
      </div>
    </AppShell>
  );
}
