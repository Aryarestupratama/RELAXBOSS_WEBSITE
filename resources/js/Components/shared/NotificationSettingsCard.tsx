import { useState } from 'react';
import { router } from '@inertiajs/react';
import { NativeSelect } from '@/Components/ui/native-select';
import { Switch } from '@/Components/ui/switch';
import type { NotificationPreferences } from '@/lib/notification';

type Values = Pick<NotificationPreferences, 'mood_reminder_enabled' | 'mood_reminder_hour' | 'nudges_enabled'>;

const ROWS = [
  {
    key: 'mood_reminder_enabled',
    id: 'notif-mood',
    label: 'Pengingat catat mood',
    hint: 'Muncul setelah jam pilihanmu bila hari ini belum ada catatan.',
  },
  {
    key: 'nudges_enabled',
    id: 'notif-ajakan',
    label: 'Ajakan lembut',
    hint: 'Sesekali mengajak mencoba Asesmen atau RelaxMate, dan memberi tahu ada artikel baru. Bisa kamu tutup kapan saja.',
  },
] as const;

/** Bagian Notifikasi di Akun (SCR-018, FR-036): dua Switch dan pilihan jam WIB, tersimpan saat diubah. */
export default function NotificationSettingsCard({ preferences }: { preferences: NotificationPreferences }) {
  const saved: Values = {
    mood_reminder_enabled: preferences.mood_reminder_enabled,
    mood_reminder_hour: preferences.mood_reminder_hour,
    nudges_enabled: preferences.nudges_enabled,
  };
  const [values, setValues] = useState(saved);
  const [status, setStatus] = useState('');
  const [error, setError] = useState<string | null>(null);

  const hours = Array.from(
    { length: Math.max(0, preferences.hour_max - preferences.hour_min + 1) },
    (_, index) => preferences.hour_min + index,
  );

  const save = (change: Partial<Values>) => {
    const next = { ...values, ...change };
    setValues(next);
    setError(null);
    router.patch('/app/akun/notifikasi', next, {
      preserveScroll: true,
      preserveState: true,
      onStart: () => setStatus('Menyimpan...'),
      onSuccess: () => setStatus('Tersimpan'),
      // Gagal: kembalikan ke nilai yang tersimpan di server.
      onError: (errors) => {
        setValues(saved);
        setStatus('');
        setError(Object.values(errors)[0] ?? 'Pengaturan belum tersimpan. Coba lagi.');
      },
    });
  };

  return (
    <section data-load aria-labelledby="judul-notifikasi" className="border-t border-border py-8 md:py-10">
      <div className="flex items-baseline justify-between gap-3">
        <h2 id="judul-notifikasi" className="text-xl font-bold text-text md:text-[1.375rem]">
          Notifikasi
        </h2>
        <p role="status" className="text-xs text-text-secondary">
          {status}
        </p>
      </div>
      <p className="mt-5 text-sm leading-relaxed text-text-secondary">
        Muncul di ikon lonceng saat kamu membuka RelaxBoss, tanpa email. Isinya umum dan tidak menyebut hasil atau catatanmu.
      </p>
      {error ? (
        <p role="alert" className="mt-3 text-sm text-destructive">
          {error}
        </p>
      ) : null}

      <ul className="mt-5 divide-y divide-border border-t border-border">
        {ROWS.map(({ key, id, label, hint }) => (
          <li key={key} className="py-5 last:pb-0">
            <div className="flex items-center justify-between gap-4">
              <div className="min-w-0">
                <label htmlFor={id} className="block cursor-pointer font-bold text-text">
                  {label}
                </label>
                <p id={`${id}-hint`} className="mt-1 text-xs leading-relaxed text-text-secondary">
                  {hint}
                </p>
              </div>
              <Switch id={id} checked={values[key]} onCheckedChange={(checked) => save({ [key]: checked })} aria-describedby={`${id}-hint`} />
            </div>
            {key === 'mood_reminder_enabled' ? (
              <div className="mt-5 flex items-center justify-between gap-4">
                <label htmlFor="notif-jam" className="text-sm text-text">
                  Jam pengingat (WIB)
                </label>
                <NativeSelect
                  id="notif-jam"
                  variant="pill"
                  disabled={!values.mood_reminder_enabled}
                  value={String(values.mood_reminder_hour)}
                  onChange={(event) => save({ mood_reminder_hour: Number(event.target.value) })}
                >
                  {hours.map((hour) => (
                    <option key={hour} value={hour}>
                      {String(hour).padStart(2, '0')}.00
                    </option>
                  ))}
                </NativeSelect>
              </div>
            ) : null}
          </li>
        ))}
      </ul>
    </section>
  );
}
