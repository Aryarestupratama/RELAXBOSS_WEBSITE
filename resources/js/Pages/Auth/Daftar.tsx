import { useEffect, useState, type FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import GuestLayout from '@/Layouts/GuestLayout';
import AuthSubmitButton from '@/Components/shared/AuthSubmitButton';
import AuthCheckbox from '@/Components/shared/AuthCheckbox';
import FormField from '@/Components/shared/FormField';
import PasswordInput from '@/Components/shared/PasswordInput';
import { Alert, AlertDescription } from '@/Components/ui/alert';
import { Input } from '@/Components/ui/input';
import { AUTH_INPUT, AUTH_LINK } from '@/lib/authStyles';

type DaftarProps = {
  minPasswordLength: number;
};

/** SCR-007 */
export default function Daftar({ minPasswordLength }: DaftarProps) {
  const form = useForm({
    name: '',
    email: '',
    password: '',
    major: '',
    institution_name: '',
    terms: false,
  });
  const errors = form.errors as Partial<Record<string, string>>;
  const [open, setOpen] = useState(false);
  // Galat di kolom opsional membuka lipatannya supaya pesannya terlihat.
  const showOptional = open || Boolean(errors.major || errors.institution_name);

  // Galat validasi: fokus pindah ke kolom pertama yang salah (Design bagian 5).
  useEffect(() => {
    if (Object.keys(form.errors).length > 0) {
      document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
    }
  }, [form.errors]);

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    form.post('/daftar', { onFinish: () => form.reset('password') });
  };

  return (
    <GuestLayout title="Daftar" variant="daftar">
      <div data-m-enter>
        <h1 className="text-[2rem] leading-tight font-extrabold tracking-tight lg:text-[2.5rem]">Buat akunmu</h1>
        <p className="mt-2 text-base leading-relaxed text-text-secondary">Setelah daftar, cek emailmu untuk tautan verifikasi.</p>
      </div>

      <form data-m-enter onSubmit={submit} noValidate className="mt-6 space-y-4">
        {errors.register ? (
          <Alert variant="destructive" className="px-3 py-2.5 text-[0.8125rem]">
            <CircleAlert aria-hidden="true" />
            <AlertDescription className="text-[0.8125rem]">{errors.register}</AlertDescription>
          </Alert>
        ) : null}

        <div className="space-y-4">
          <FormField id="name" label="Nama" compact error={errors.name}>
            {(control) => (
              <Input
                {...control}
                name="name"
                autoComplete="name"
                required
                className={AUTH_INPUT}
                value={form.data.name}
                onChange={(event) => form.setData('name', event.target.value)}
              />
            )}
          </FormField>

          <FormField id="email" label="Email" compact error={errors.email}>
            {(control) => (
              <Input
                {...control}
                name="email"
                type="email"
                autoComplete="email"
                required
                className={AUTH_INPUT}
                value={form.data.email}
                onChange={(event) => form.setData('email', event.target.value)}
              />
            )}
          </FormField>
        </div>

        <FormField
          id="password"
          label="Kata sandi"
          compact
          hint={`Minimal ${minPasswordLength} karakter.`}
          error={errors.password}
        >
          {(control) => (
            <PasswordInput
              {...control}
              compact
              name="password"
              autoComplete="new-password"
              required
              value={form.data.password}
              onChange={(event) => form.setData('password', event.target.value)}
            />
          )}
        </FormField>

        <button
          type="button"
          className="inline-flex min-h-11 items-center text-sm font-medium text-primary hover:text-nav-hover"
          aria-expanded={showOptional}
          aria-controls="opsional"
          onClick={() => setOpen((current) => !current)}
        >
          {showOptional ? '−' : '+'} Tambah jurusan dan kampus (opsional)
        </button>

        <div id="opsional" className="space-y-4" hidden={!showOptional}>
          <FormField
            id="major"
            label="Jurusan"
            compact
            hint="Untuk konteks RelaxMate."
            error={errors.major}
          >
            {(control) => (
              <Input
                {...control}
                name="major"
                autoComplete="off"
                className={AUTH_INPUT}
                value={form.data.major}
                onChange={(event) => form.setData('major', event.target.value)}
              />
            )}
          </FormField>

          <FormField
            id="institution_name"
            label="Kampus"
            compact
            hint="Tidak dikirim ke AI."
            error={errors.institution_name}
          >
            {(control) => (
              <Input
                {...control}
                name="institution_name"
                autoComplete="organization"
                className={AUTH_INPUT}
                value={form.data.institution_name}
                onChange={(event) => form.setData('institution_name', event.target.value)}
              />
            )}
          </FormField>
        </div>

        <AuthCheckbox
          id="terms"
          required
          checked={form.data.terms}
          onChange={(checked) => form.setData('terms', checked)}
          error={errors.terms}
          label={
            <span className="text-sm leading-snug text-text-secondary">
              Saya telah membaca{' '}
              <a href="/ketentuan" target="_blank" rel="noopener noreferrer" className={AUTH_LINK}>
                Ketentuan
              </a>{' '}
              dan{' '}
              <span className="whitespace-nowrap">
                <a href="/privasi" target="_blank" rel="noopener noreferrer" className={AUTH_LINK}>
                  Kebijakan privasi
                </a>
                .
              </span>
            </span>
          }
        />

        <AuthSubmitButton processing={form.processing} disabled={!form.data.terms}>
          Daftar
        </AuthSubmitButton>
      </form>
    </GuestLayout>
  );
}
