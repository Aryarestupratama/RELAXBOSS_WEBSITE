import { useEffect, type FormEvent } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { CircleAlert, CircleCheck } from 'lucide-react';
import GuestLayout from '@/Layouts/GuestLayout';
import AuthSubmitButton from '@/Components/shared/AuthSubmitButton';
import FormField from '@/Components/shared/FormField';
import PasswordInput from '@/Components/shared/PasswordInput';
import { Alert, AlertDescription } from '@/Components/ui/alert';
import { Input } from '@/Components/ui/input';
import { AUTH_INPUT, AUTH_LINK } from '@/lib/authStyles';

type MasukProps = {
  status: string | null;
};

/** SCR-008 */
export default function Masuk({ status }: MasukProps) {
  const form = useForm({ email: '', password: '' });
  const errors = form.errors as Partial<Record<string, string>>;

  useEffect(() => {
    if (Object.keys(form.errors).length > 0) {
      document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
    }
  }, [form.errors]);

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    form.post('/masuk', { onFinish: () => form.reset('password') });
  };

  return (
    <GuestLayout title="Masuk" variant="masuk">
      <div data-m-enter>
        <h1 className="text-[2rem] leading-tight font-extrabold tracking-tight lg:text-[2.5rem]">Masuk</h1>
      </div>

      <form data-m-enter onSubmit={submit} noValidate className="mt-6 space-y-4">
        {status === 'password-reset' ? (
          <Alert className="px-3 py-2.5 text-[0.8125rem]">
            <CircleCheck className="text-success!" aria-hidden="true" />
            <AlertDescription className="text-[0.8125rem]">
              Kata sandimu sudah diganti. Silakan masuk dengan kata sandi yang baru.
            </AlertDescription>
          </Alert>
        ) : null}

        {status === 'email-verified' ? (
          <Alert className="px-3 py-2.5 text-[0.8125rem]">
            <CircleCheck className="text-success!" aria-hidden="true" />
            <AlertDescription className="text-[0.8125rem]">
              Emailmu sudah terverifikasi. Kembali ke aplikasi RelaxMate, atau masuk di sini.
            </AlertDescription>
          </Alert>
        ) : null}

        {errors.login ? (
          <Alert variant="destructive" className="px-3 py-2.5 text-[0.8125rem]">
            <CircleAlert aria-hidden="true" />
            <AlertDescription className="text-[0.8125rem]">{errors.login}</AlertDescription>
          </Alert>
        ) : null}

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

        <FormField id="password" label="Kata sandi" compact error={errors.password}>
          {(control) => (
            <PasswordInput
              {...control}
              compact
              name="password"
              autoComplete="current-password"
              required
              value={form.data.password}
              onChange={(event) => form.setData('password', event.target.value)}
            />
          )}
        </FormField>

        <div className="text-right text-sm">
          <Link href="/lupa-sandi" className={AUTH_LINK}>
            Lupa kata sandi?
          </Link>
        </div>

        <AuthSubmitButton processing={form.processing}>Masuk</AuthSubmitButton>
      </form>
    </GuestLayout>
  );
}
