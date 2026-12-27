import { useEffect, useRef, useState, type FormEvent } from 'react';
import { Check } from 'lucide-react';
import { router, useForm, usePage } from '@inertiajs/react';
import AppShell from '@/Layouts/AppShell';
import DeleteAccountDialog from '@/Components/shared/DeleteAccountDialog';
import FormField from '@/Components/shared/FormField';
import NotificationSettingsCard from '@/Components/shared/NotificationSettingsCard';
import PasswordInput from '@/Components/shared/PasswordInput';
import { Avatar, AvatarFallback, AvatarImage } from '@/Components/ui/avatar';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { CONSENT_ERROR, type SharedConsentProps } from '@/lib/consent';
import type { NotificationPreferences } from '@/lib/notification';

type IndexProps = {
  profile: {
    name: string;
    email: string;
    major: string | null;
    institution_name: string | null;
  };
  avatar_url: string | null;
  is_only_admin: boolean;
  notification_preferences: NotificationPreferences;
};

const AVATAR_MAX_BYTES = 2 * 1024 * 1024;
const PILL = 'rounded-full! px-5 text-sm';
const SECTION = 'border-t border-border py-8 md:py-10';
const HEADING = 'text-xl font-bold text-text md:text-[1.375rem]';
const OUTLINE_PILL = 'min-h-11 shrink-0 rounded-full border border-text bg-card px-6 text-sm font-semibold text-text hover:bg-surface-alt';
const LINK = 'inline-flex min-h-9 items-center text-sm font-semibold underline underline-offset-4 disabled:opacity-60';

type Choice = 'granted' | 'denied';

const CHOICES: { value: Choice; label: string }[] = [
  { value: 'granted', label: 'Ya, boleh' },
  { value: 'denied', label: 'Tidak, terima kasih' },
];

function statusText(choice: Choice | null, answered: boolean): string {
  if (choice === null) {
    return 'Kamu belum memilih.';
  }
  if (!answered) {
    return 'Teks persetujuan sudah diperbarui. Pilih lagi, ya.';
  }
  return choice === 'granted' ? 'Pilihanmu saat ini: Ya, boleh.' : 'Pilihanmu saat ini: Tidak, terima kasih.';
}

/** SCR-018 */
export default function Index({ profile, avatar_url, is_only_admin, notification_preferences }: IndexProps) {
  const { consent } = usePage<SharedConsentProps>().props;
  const [saving, setSaving] = useState(false);
  const [saved, setSaved] = useState(false);
  const [failed, setFailed] = useState(false);
  const [deleteOpen, setDeleteOpen] = useState(false);
  const [avatarBusy, setAvatarBusy] = useState(false);
  const fileRef = useRef<HTMLInputElement>(null);
  const { errors: pageErrors } = usePage().props as { errors: Partial<Record<string, string>> };
  const [avatarError, setAvatarError] = useState<string | null>(null);
  const [editingProfile, setEditingProfile] = useState(false);
  const [editingPassword, setEditingPassword] = useState(false);
  const prevEditingProfile = useRef(false);
  const prevEditingPassword = useRef(false);

  const profileForm = useForm({
    name: profile.name,
    major: profile.major ?? '',
    institution_name: profile.institution_name ?? '',
  });
  const profileErrors = profileForm.errors as Partial<Record<string, string>>;

  const passwordForm = useForm({ current_password: '', password: '', password_confirmation: '' });
  const passwordErrors = passwordForm.errors as Partial<Record<string, string>>;

  const submitProfile = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    profileForm.patch('/app/akun/profil', {
      preserveScroll: true,
      onSuccess: () => setEditingProfile(false),
    });
  };

  const cancelProfile = () => {
    profileForm.reset();
    profileForm.clearErrors();
    setEditingProfile(false);
  };

  const cancelPassword = () => {
    passwordForm.reset();
    passwordForm.clearErrors();
    setEditingPassword(false);
  };

  const submitPassword = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    passwordForm.put('/app/akun/sandi', {
      preserveScroll: true,
      onSuccess: () => {
        passwordForm.reset();
        setEditingPassword(false);
      },
      onError: () => passwordForm.reset('password', 'password_confirmation'),
    });
  };

  const pickAvatar = (file: File | undefined) => {
    setAvatarError(null);
    if (!file) {
      return;
    }
    if (file.size > AVATAR_MAX_BYTES) {
      setAvatarError('Ukuran foto maksimal 2 MB.');
      return;
    }
    router.post(
      '/app/akun/foto',
      { avatar: file },
      {
        forceFormData: true,
        preserveScroll: true,
        onStart: () => setAvatarBusy(true),
        onFinish: () => {
          setAvatarBusy(false);
          if (fileRef.current) {
            fileRef.current.value = '';
          }
        },
      },
    );
  };

  const removeAvatar = () => {
    setAvatarError(null);
    router.delete('/app/akun/foto', {
      preserveScroll: true,
      onStart: () => setAvatarBusy(true),
      onFinish: () => setAvatarBusy(false),
    });
  };

  const choice = consent?.training_choice ?? null;
  const answered = consent?.training_answered ?? false;

  const saveChoice = (value: Choice) => {
    setSaved(false);
    setFailed(false);
    router.post(
      '/app/akun/persetujuan-pelatihan',
      { choice: value },
      {
        preserveScroll: true,
        onStart: () => setSaving(true),
        onSuccess: () => setSaved(true),
        onError: () => setFailed(true),
        onFinish: () => setSaving(false),
      },
    );
  };

  const initial = profile.name.trim().charAt(0).toUpperCase() || '?';

  // Fokus mengikuti mode: ke kolom pertama saat mulai mengubah, kembali ke tombol saat selesai.
  // Membandingkan dengan nilai sebelumnya agar tidak memindahkan fokus saat halaman pertama dimuat.
  useEffect(() => {
    if (prevEditingProfile.current !== editingProfile) {
      prevEditingProfile.current = editingProfile;
      document.getElementById(editingProfile ? 'akun-nama' : 'tombol-ubah-profil')?.focus();
    }
  }, [editingProfile]);

  useEffect(() => {
    if (prevEditingPassword.current !== editingPassword) {
      prevEditingPassword.current = editingPassword;
      document.getElementById(editingPassword ? 'sandi-sekarang' : 'tombol-ubah-sandi')?.focus();
    }
  }, [editingPassword]);

  return (
    <AppShell title="Akun" staggered>
      <div className="mx-auto w-full max-w-[42rem] min-w-0 md:pt-8">
        <header data-load className="pb-8 md:pb-10">
          <h1 className="text-[2.375rem] leading-tight font-extrabold tracking-tight text-text md:text-[3.125rem]">Akunmu</h1>
          <p className="mt-2 text-text-secondary md:mt-3">Data dan privasimu, kamu yang atur.</p>
        </header>

        <section data-load aria-labelledby="judul-profil" className={SECTION}>
          <h2 id="judul-profil" className={HEADING}>Profil</h2>
          <div className="mt-6 flex items-center gap-4 md:gap-5">
            <Avatar aria-hidden="true" className="size-14 md:size-16">
              {avatar_url ? <AvatarImage src={avatar_url} /> : <AvatarFallback className="bg-soft-lavender">{initial}</AvatarFallback>}
            </Avatar>
            <div className="min-w-0 flex-1">
              <input
                ref={fileRef}
                id="foto-profil"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                className="sr-only"
                tabIndex={-1}
                aria-label="Pilih foto profil"
                onChange={(event) => pickAvatar(event.target.files?.[0])}
              />
              <div className="flex flex-wrap gap-x-5">
                <button type="button" className={`${LINK} text-text`} disabled={avatarBusy} onClick={() => fileRef.current?.click()}>
                  {avatarBusy ? 'Memproses...' : avatar_url ? 'Ganti foto' : 'Unggah foto'}
                </button>
                {avatar_url ? (
                  <button type="button" className={`${LINK} text-text-secondary`} disabled={avatarBusy} onClick={removeAvatar}>
                    Hapus foto
                  </button>
                ) : null}
              </div>
              <p className="text-xs leading-relaxed text-text-secondary">
                Fotomu hanya terlihat olehmu. JPG, PNG, atau WebP, maksimal 2 MB.
              </p>
            </div>
          </div>
          {avatarError || pageErrors.avatar ? (
            <p role="alert" className="mt-3 text-sm text-destructive">{avatarError ?? pageErrors.avatar}</p>
          ) : null}

          {editingProfile ? (
              <form onSubmit={submitProfile} noValidate className="mt-6 flex flex-col gap-5">
                <div className="grid gap-4 sm:grid-cols-2">
                  <FormField id="akun-nama" label="Nama" required error={profileErrors.name}>
                    {(control) => (
                      <Input
                        {...control}
                        name="name"
                        autoComplete="name"
                        maxLength={100}
                        value={profileForm.data.name}
                        onChange={(event) => profileForm.setData('name', event.target.value)}
                      />
                    )}
                  </FormField>
                  <div className="min-w-0">
                    <p className="mb-1.5 text-sm font-medium">Email</p>
                    <p className="min-h-11 rounded-lg border border-border/60 bg-card px-3.5 py-2.5 text-sm break-all text-text-secondary">
                      {profile.email}
                    </p>
                    <p className="mt-1.5 text-xs text-text-secondary">Email belum bisa diubah.</p>
                  </div>
                  <FormField id="akun-jurusan" label="Jurusan" error={profileErrors.major}>
                    {(control) => (
                      <Input
                        {...control}
                        name="major"
                        maxLength={100}
                        value={profileForm.data.major}
                        onChange={(event) => profileForm.setData('major', event.target.value)}
                      />
                    )}
                  </FormField>
                  <FormField id="akun-kampus" label="Kampus" error={profileErrors.institution_name}>
                    {(control) => (
                      <Input
                        {...control}
                        name="institution_name"
                        maxLength={150}
                        value={profileForm.data.institution_name}
                        onChange={(event) => profileForm.setData('institution_name', event.target.value)}
                      />
                    )}
                  </FormField>
                </div>
                <div className="flex justify-end gap-2">
                  <Button type="button" variant="outline" className={PILL} disabled={profileForm.processing} onClick={cancelProfile}>
                    Batal
                  </Button>
                  <Button type="submit" className={PILL} disabled={profileForm.processing || !profileForm.isDirty}>
                    {profileForm.processing ? 'Menyimpan...' : 'Simpan'}
                  </Button>
                </div>
              </form>
          ) : (
            <>
              <dl className="mt-6 divide-y divide-border border-y border-border">
                {(
                  [
                    ['Nama', profile.name],
                    ['Email', profile.email],
                    ['Jurusan', profile.major],
                    ['Kampus', profile.institution_name],
                  ] as const
                ).map(([label, value]) => (
                  <div key={label} className="py-4 md:flex md:items-center md:justify-between md:gap-4">
                    <dt className="text-xs text-text-secondary md:text-sm">{label}</dt>
                    <dd className={`mt-1 min-w-0 break-words md:mt-0 md:text-right ${value ? 'font-medium text-text' : 'text-text-secondary'}`}>
                      {value || 'Belum diisi'}
                    </dd>
                  </div>
                ))}
              </dl>
              <button id="tombol-ubah-profil" type="button" className={`${OUTLINE_PILL} mt-6 md:mt-7`} onClick={() => setEditingProfile(true)}>
                Ubah profil
              </button>
            </>
          )}
        </section>

        <section data-load aria-labelledby="judul-sandi" className={SECTION}>
          <h2 id="judul-sandi" className={HEADING}>Keamanan</h2>
          <div className="mt-5 flex items-center justify-between gap-4">
            <div className="min-w-0">
              <p className="font-bold text-text">Kata sandi</p>
              <p className="mt-1 text-xs leading-relaxed text-text-secondary">Setelah diganti, perangkat lain akan keluar otomatis.</p>
            </div>
            {editingPassword ? null : (
              <button id="tombol-ubah-sandi" type="button" className={OUTLINE_PILL} onClick={() => setEditingPassword(true)}>
                Ganti
              </button>
            )}
          </div>
          {editingPassword ? (
              <form onSubmit={submitPassword} noValidate className="mt-6 flex flex-col gap-5">
                <div className="grid gap-4">
                  <FormField id="sandi-sekarang" label="Kata sandi saat ini" required error={passwordErrors.current_password}>
                    {(control) => (
                      <PasswordInput
                        {...control}
                        name="current_password"
                        autoComplete="current-password"
                        value={passwordForm.data.current_password}
                        onChange={(event) => passwordForm.setData('current_password', event.target.value)}
                      />
                    )}
                  </FormField>
                  <FormField id="sandi-baru" label="Kata sandi baru" required error={passwordErrors.password}>
                    {(control) => (
                      <PasswordInput
                        {...control}
                        name="password"
                        autoComplete="new-password"
                        value={passwordForm.data.password}
                        onChange={(event) => passwordForm.setData('password', event.target.value)}
                      />
                    )}
                  </FormField>
                  <FormField id="sandi-konfirmasi" label="Ulangi kata sandi baru" required>
                    {(control) => (
                      <PasswordInput
                        {...control}
                        name="password_confirmation"
                        autoComplete="new-password"
                        value={passwordForm.data.password_confirmation}
                        onChange={(event) => passwordForm.setData('password_confirmation', event.target.value)}
                      />
                    )}
                  </FormField>
                </div>
                <div className="flex justify-end gap-2">
                  <Button type="button" variant="outline" className={PILL} disabled={passwordForm.processing} onClick={cancelPassword}>
                    Batal
                  </Button>
                  <Button type="submit" className={PILL} disabled={passwordForm.processing}>
                    {passwordForm.processing ? 'Menyimpan...' : 'Simpan'}
                  </Button>
                </div>
              </form>
          ) : null}
        </section>

        <NotificationSettingsCard preferences={notification_preferences} />

        <section data-load aria-labelledby="judul-persetujuan" className={SECTION}>
          <h2 id="judul-persetujuan" className={HEADING}>Persetujuan pelatihan</h2>
          <p className="mt-5 font-bold leading-relaxed text-text">{consent?.texts.training_question}</p>
          <p className="mt-4 text-sm leading-relaxed text-text-secondary">{consent?.texts.training_text}</p>
          {answered && choice !== null ? null : (
            <p className="mt-4 text-sm font-semibold text-text">{statusText(choice, answered)}</p>
          )}
          <div className="mt-6 flex flex-col gap-3 sm:flex-row">
            {CHOICES.map(({ value, label }) => {
              const selected = answered && choice === value;
              return (
                <button
                  key={value}
                  type="button"
                  aria-pressed={selected}
                  disabled={saving}
                  onClick={() => saveChoice(value)}
                  className="flex min-h-12 flex-1 items-center justify-center gap-2 rounded-full border border-border bg-card px-5 text-sm font-semibold text-text hover:bg-surface-alt disabled:opacity-60 aria-pressed:border-text aria-pressed:bg-soft-lavender"
                >
                  {selected ? <Check className="size-4" aria-hidden="true" /> : null}
                  {label}
                </button>
              );
            })}
          </div>
          <p role="status" className={`mt-3 text-sm ${failed ? 'text-destructive' : 'text-text-secondary'}`}>
            {failed ? CONSENT_ERROR : saved ? 'Pilihanmu tersimpan.' : ''}
          </p>
        </section>

        <section data-load aria-labelledby="judul-hapus-akun" className={SECTION}>
          <h2 id="judul-hapus-akun" className={HEADING}>Hapus akun</h2>
          <p className="mt-3 text-sm leading-relaxed text-text-secondary">
            Semua datamu akan dihapus permanen dan tidak bisa dikembalikan. Data yang sudah diekspor untuk pelatihan model
            (bila kamu menyetujuinya) tidak ikut terhapus, dan salinan cadangan hilang otomatis sesuai masa simpannya.
          </p>
          {is_only_admin ? (
            <p className="mt-4 text-sm leading-relaxed text-text-secondary">
              Kamu satu-satunya admin, jadi akun ini belum bisa dihapus. Jadikan orang lain admin lebih dulu.
            </p>
          ) : null}
          <button
            type="button"
            className="mt-3 inline-flex min-h-11 items-center text-sm font-bold text-destructive hover:underline disabled:opacity-40 disabled:hover:no-underline"
            disabled={is_only_admin}
            onClick={() => setDeleteOpen(true)}
          >
            Hapus akun
          </button>
        </section>
      </div>

      <DeleteAccountDialog open={deleteOpen} onClose={() => setDeleteOpen(false)} />
    </AppShell>
  );
}
