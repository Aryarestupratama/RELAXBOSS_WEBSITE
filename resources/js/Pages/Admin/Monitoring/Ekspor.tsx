import { useEffect, useRef, useState, type FormEvent } from 'react';
import AdminShell from '@/Layouts/AdminShell';
import FormField from '@/Components/shared/FormField';
import MonitoringHeader from '@/Components/shared/MonitoringHeader';
import { Button } from '@/Components/ui/button';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import {
  EXPORT_NOTE,
  EXPORT_WARNING,
  datasetHint,
  datasetLabel,
  describeCounts,
  type ExportDataset,
  type ExportRange,
} from '@/lib/adminExport';
import { SOFT_PILL } from '@/lib/adminTable';
import { postForFile, saveBlob } from '@/lib/http';
import { SHEET_DIALOG, SHEET_HANDLE } from '@/lib/sheet';
import { toast } from '@/lib/toast';

type EksporProps = {
  /** Fitur yang mendukung Excel, mis. `chat` dan `assessment`. */
  datasets: string[];
  /** Jumlah pengguna yang menyetujui pelatihan, sudah disamarkan bila kelompok kecil. */
  consented_users: string;
  /** Tanggal hari ini (WIB, Y-m-d): batas atas pemilih tanggal. */
  today: string;
};

const ALL = 'all';

type ChoiceProps = {
  name: string;
  value: string;
  checked: boolean;
  onSelect: (value: string) => void;
  title: string;
  hint?: string | null;
  disabled: boolean;
};

/** Satu baris pilihan radio di dalam kotak berbingkai. */
function Choice({ name, value, checked, onSelect, title, hint, disabled }: ChoiceProps) {
  return (
    <label className="flex min-h-12 cursor-pointer items-center gap-2 px-4 py-2 text-sm has-disabled:cursor-not-allowed has-disabled:opacity-60">
      <input
        type="radio"
        className="size-4 shrink-0 accent-primary"
        name={name}
        value={value}
        checked={checked}
        disabled={disabled}
        onChange={() => onSelect(value)}
      />
      <span className="min-w-0">
        <span className="block font-medium">{title}</span>
        {hint ? <span className="block text-xs text-text-secondary">{hint}</span> : null}
      </span>
    </label>
  );
}

type ConfirmDownloadProps = { open: boolean; onCancel: () => void; onConfirm: () => void };

/** Persetujuan singkat sebelum berkas sensitif diunduh. */
function ConfirmDownload({ open, onCancel, onConfirm }: ConfirmDownloadProps) {
  const ref = useRef<HTMLDialogElement>(null);
  const [agreed, setAgreed] = useState(false);

  useEffect(() => {
    const dialog = ref.current;
    if (open && dialog && !dialog.open) {
      setAgreed(false);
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
      aria-labelledby="unduh-judul"
      aria-describedby="unduh-isi"
      onCancel={(event) => {
        event.preventDefault();
        onCancel();
      }}
    >
      <span className={SHEET_HANDLE} aria-hidden="true" />
      <DialogHeader>
        <DialogTitle id="unduh-judul">Konfirmasi unduh berkas sensitif</DialogTitle>
        <DialogDescription id="unduh-isi">
          Berkas Excel akan dibuat saat itu juga dan diunduh ke perangkatmu. Pastikan perangkat dalam kondisi aman.
        </DialogDescription>
      </DialogHeader>
      <label className="mt-4 flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-border bg-surface-alt px-4 py-2 text-sm">
        <input type="checkbox" className="size-4 shrink-0 accent-primary" checked={agreed} onChange={(event) => setAgreed(event.target.checked)} />
        Saya akan menyimpan berkas ini di tempat aman.
      </label>
      <DialogFooter>
        <Button type="button" variant="outline" className={SOFT_PILL} onClick={onCancel}>
          Batal
        </Button>
        <Button type="button" className="min-h-11 rounded-full! px-5 py-1.5 text-sm md:min-h-9" disabled={!agreed} onClick={onConfirm}>
          Unduh sekarang
        </Button>
      </DialogFooter>
    </Dialog>
  );
}

/** SCR-022 (TASK-057, FR-030): ekspor dataset AI ke Excel. Pilihan waktu hanya semua data atau rentang tanggal. */
export default function Ekspor({ datasets, consented_users, today }: EksporProps) {
  const [dataset, setDataset] = useState<ExportDataset>(ALL);
  const [range, setRange] = useState<ExportRange>('all');
  const [from, setFrom] = useState('');
  const [to, setTo] = useState('');
  const [processing, setProcessing] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [confirming, setConfirming] = useState(false);

  const options = datasets.length > 1 ? [ALL, ...datasets] : datasets;

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (processing) {
      return;
    }

    const errors: Record<string, string> = {};
    if (range === 'custom') {
      if (!from) {
        errors.from = 'Isi tanggal mulai.';
      }
      if (!to) {
        errors.to = 'Isi tanggal akhir.';
      } else if (from && to < from) {
        errors.to = 'Tanggal akhir tidak boleh sebelum tanggal mulai.';
      }
    }
    setFieldErrors(errors);
    setFormError(null);
    if (Object.keys(errors).length > 0) {
      return;
    }

    setConfirming(true);
  };

  const download = async () => {
    setConfirming(false);
    setProcessing(true);
    const result = await postForFile('/admin/monitoring/ekspor', { dataset, range, from: from || null, to: to || null });
    setProcessing(false);

    if (!result.ok) {
      setFieldErrors(result.fieldErrors);
      setFormError(result.message);
      return;
    }

    saveBlob(result.blob, result.filename);
    const summary = describeCounts(result.headers.get('X-Export-Counts'));
    toast.success(summary ? `Berkas diunduh: ${summary}.` : 'Berkas diunduh.');
  };

  return (
    <AdminShell title="Ekspor data" staggered>
      <MonitoringHeader current="ekspor" />

      <div data-load className="max-w-[45rem] space-y-6">
        <p role="note" className="rounded-xl border border-l-4 border-border border-l-warning bg-surface-alt px-4 py-2 text-sm">
          {EXPORT_WARNING}
        </p>

        <section aria-labelledby="ekspor-title">
          <h2 id="ekspor-title" className="text-h3 leading-snug font-bold tracking-tight">
            Ekspor ke Excel
          </h2>
          <p className="mt-1 text-sm text-text-secondary">
            Pengguna yang menyetujui pelatihan: {consented_users}. {EXPORT_NOTE}
          </p>
        </section>

        <form onSubmit={submit} noValidate className="space-y-6">
          <fieldset disabled={processing}>
            <legend className="mb-1 text-sm font-bold">Dataset</legend>
            <div className="divide-y divide-border rounded-xl border border-border">
              {options.map((value) => (
                <Choice
                  key={value}
                  name="dataset"
                  value={value}
                  checked={dataset === value}
                  onSelect={(next) => {
                    setDataset(next);
                    setFormError(null);
                  }}
                  title={value === ALL ? 'Semua dataset' : datasetLabel(value)}
                  hint={value === ALL ? 'Chatbot dan Asesmen dalam satu berkas.' : datasetHint(value)}
                  disabled={processing}
                />
              ))}
            </div>
            {fieldErrors.dataset ? <p className="mt-1 text-sm text-destructive">{fieldErrors.dataset}</p> : null}
          </fieldset>

          <fieldset disabled={processing}>
            <legend className="mb-1 text-sm font-bold">Rentang waktu</legend>
            <div className="divide-y divide-border rounded-xl border border-border">
              {(
                [
                  ['all', 'Semua data', 'Seluruh data yang tersedia hingga saat ini.'],
                  ['custom', 'Rentang tanggal', 'Tanggal WIB, termasuk tanggal akhir.'],
                ] as const
              ).map(([value, title, hint]) => (
                <Choice
                  key={value}
                  name="range"
                  value={value}
                  checked={range === value}
                  onSelect={() => {
                    setRange(value);
                    setFormError(null);
                  }}
                  title={title}
                  hint={hint}
                  disabled={processing}
                />
              ))}
            </div>

            {range === 'custom' ? (
              <div className="mt-3 grid gap-4 sm:grid-cols-2">
                <FormField id="ekspor-from" label="Tanggal mulai" error={fieldErrors.from}>
                  {(control) => (
                    <Input {...control} type="date" name="from" value={from} max={to || today} onChange={(event) => { setFrom(event.target.value); setFormError(null); }} />
                  )}
                </FormField>
                <FormField id="ekspor-to" label="Tanggal akhir" error={fieldErrors.to}>
                  {(control) => (
                    <Input {...control} type="date" name="to" value={to} min={from || undefined} max={today} onChange={(event) => { setTo(event.target.value); setFormError(null); }} />
                  )}
                </FormField>
              </div>
            ) : null}
          </fieldset>

          <div className="border-t border-border pt-1">
            {formError ? (
              <p role="alert" className="py-2 text-sm text-text-secondary">
                {formError}
              </p>
            ) : null}
            <div className="flex flex-wrap items-center gap-4 pt-1">
              <Button type="submit" disabled={processing} className="rounded-full! px-6 text-sm">
                {processing ? 'Menyiapkan...' : 'Unduh Excel'}
              </Button>
              <p aria-live="polite" className="text-xs text-text-secondary">
                {processing ? 'Menyiapkan berkas. Ini bisa memakan waktu bila datanya banyak.' : 'Berkas dibuat saat itu juga dan tidak disimpan di server.'}
              </p>
            </div>
          </div>
        </form>
      </div>

      <ConfirmDownload open={confirming} onCancel={() => setConfirming(false)} onConfirm={() => void download()} />
    </AdminShell>
  );
}
