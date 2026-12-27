import { useEffect, useRef, type FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import FormField from '@/Components/shared/FormField';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { SOFT_PILL } from '@/lib/adminTable';
import { SHEET_DIALOG, SHEET_HANDLE } from '@/lib/sheet';

type CreateAdminDialogProps = {
  open: boolean;
  onClose: () => void;
};

/**
 * Tambah admin baru (API-023, FR-035). Tanpa kata sandi: admin baru menerima tautan atur sandi lewat email.
 * Memakai elemen <dialog> bawaan, sama seperti DeleteAccountDialog.
 */
export default function CreateAdminDialog({ open, onClose }: CreateAdminDialogProps) {
  const ref = useRef<HTMLDialogElement>(null);
  const form = useForm({ name: '', email: '' });
  const errors = form.errors as Partial<Record<string, string>>;

  useEffect(() => {
    const dialog = ref.current;
    if (!dialog) {
      return;
    }
    if (open && !dialog.open) {
      dialog.showModal();
      dialog.querySelector<HTMLInputElement>('input')?.focus();
    }
    if (!open && dialog.open) {
      dialog.close();
      form.reset();
      form.clearErrors();
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [open]);

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    form.post('/admin/pengguna/admin', {
      preserveScroll: true,
      onSuccess: onClose,
    });
  };

  return (
    <Dialog
      ref={ref}
      className={SHEET_DIALOG}
      aria-labelledby="create-admin-title"
      aria-describedby="create-admin-desc"
      onCancel={(event) => {
        event.preventDefault();
        if (!form.processing) {
          onClose();
        }
      }}
    >
      <span className={SHEET_HANDLE} aria-hidden="true" />
      <DialogHeader>
        <DialogTitle id="create-admin-title">Tambah admin</DialogTitle>
        <DialogDescription id="create-admin-desc">
          Kirim tautan undangan ke email baru untuk membuat akun admin. Tautan berlaku 60 menit.
        </DialogDescription>
      </DialogHeader>

      <form onSubmit={submit} noValidate className="mt-4 space-y-4">
        <FormField id="admin-baru-nama" label="Nama" error={errors.name}>
          {(control) => (
            <Input
              {...control}
              name="name"
              autoComplete="off"
              maxLength={100}
              value={form.data.name}
              onChange={(event) => form.setData('name', event.target.value)}
            />
          )}
        </FormField>
        <FormField id="admin-baru-email" label="Email" error={errors.email}>
          {(control) => (
            <Input
              {...control}
              type="email"
              name="email"
              autoComplete="off"
              maxLength={255}
              value={form.data.email}
              onChange={(event) => form.setData('email', event.target.value)}
            />
          )}
        </FormField>

        <DialogFooter className="mt-0">
          <Button type="button" variant="outline" className={SOFT_PILL} onClick={onClose} disabled={form.processing}>
            Batal
          </Button>
          <Button type="submit" className="min-h-11 rounded-full! px-5 py-1.5 text-sm md:min-h-9" disabled={form.processing}>
            {form.processing ? 'Memproses...' : 'Buat dan kirim tautan'}
          </Button>
        </DialogFooter>
      </form>
    </Dialog>
  );
}
