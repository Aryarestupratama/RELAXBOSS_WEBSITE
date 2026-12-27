import { useEffect, useState, type FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import FormField from '@/Components/shared/FormField';
import MarkdownEditor from '@/Components/shared/MarkdownEditor';
import PageHeader from '@/Components/shared/PageHeader';
import StickySaveBar from '@/Components/shared/StickySaveBar';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { ARTICLE_PROSE_CLASS, type FormErrors } from '@/lib/adminArticle';
import type { AnnouncementFormData, AnnouncementFormValues } from '@/lib/adminAnnouncement';
import { postJson } from '@/lib/http';

type AnnouncementFormProps = {
  definition: AnnouncementFormData;
};

/** Cuplikan teks polos dari Markdown untuk contoh tampilan di lonceng. */
function plainText(markdown: string): string {
  return markdown
    .replace(/\[([^\]]*)\]\([^)]*\)/g, '$1')
    .replace(/<[^>]*>/g, '')
    .replace(/^\s*(#{1,6}|>|-)\s+/gm, '')
    .replace(/[*_`]/g, '')
    .replace(/\s+/g, ' ')
    .trim();
}

/** Nilai `datetime-local` menjadi "dd/mm/yyyy hh:mm" tanpa konversi zona (sudah WIB). */
function dateLabel(value: string): string {
  const match = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}:\d{2})/.exec(value);
  return match ? `${match[3]}/${match[2]}/${match[1]} ${match[4]}` : 'Baru saja';
}

/** SCR-028: formulir pengumuman (FR-038). Konten global tanpa data pengguna. */
export default function AnnouncementForm({ definition }: AnnouncementFormProps) {
  const form = useForm<AnnouncementFormValues>(definition.values);
  const errors = form.errors as FormErrors;
  const errorCount = Object.keys(errors).length;
  const isCreate = definition.mode === 'create';
  const { data } = form;

  const [previewHtml, setPreviewHtml] = useState<string | null>(null);
  const [previewError, setPreviewError] = useState<string | null>(null);
  const [previewing, setPreviewing] = useState(false);
  const [tab, setTab] = useState<'write' | 'preview'>('write');
  // Galat isi harus terlihat di kotak tulis.
  const mode = errors.body_markdown ? 'write' : tab;

  // Galat validasi: fokus pindah ke kolom pertama yang salah (Design bagian 5).
  useEffect(() => {
    if (errorCount > 0) {
      document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
    }
  }, [errors, errorCount]);

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();

    if (isCreate) {
      form.post('/admin/pengumuman');
    } else {
      form.put(`/admin/pengumuman/${definition.id}`);
    }
  };

  const text = (field: keyof AnnouncementFormValues) => (event: { target: { value: string } }) =>
    form.setData(field, event.target.value);

  const preview = async () => {
    setTab('preview');
    setPreviewing(true);
    setPreviewError(null);

    const result = await postJson<{ html: string }>('/admin/pengumuman/pratinjau', {
      body_markdown: data.body_markdown,
    });

    if (result.ok) {
      setPreviewHtml(result.data.html);
    } else {
      setPreviewHtml(null);
      setPreviewError(result.status === 422 ? 'Isi pengumuman masih kosong atau terlalu panjang.' : result.message);
    }

    setPreviewing(false);
  };

  const statusText = form.processing
    ? 'Menyimpan...'
    : errorCount > 0
      ? `${errorCount} isian perlu diperbaiki.`
      : form.isDirty && !isCreate
        ? 'Ada perubahan belum disimpan'
        : isCreate
          ? 'Isi semua bagian, lalu buat pengumuman.'
          : 'Belum ada perubahan.';

  return (
    <>
      <PageHeader
        back={{ href: '/admin/pengumuman', label: 'Semua pengumuman' }}
        title={isCreate ? 'Pengumuman baru' : 'Ubah pengumuman'}
        className="mb-8"
      />

      <form data-load onSubmit={submit} noValidate>
        <div className="grid gap-8 lg:grid-cols-[minmax(0,45rem)_20rem] lg:items-start lg:justify-between">
          <div className="min-w-0 space-y-6">
            <FormField id="title" label="Judul" error={errors.title}>
              {(control) => <Input {...control} maxLength={120} value={data.title} onChange={text('title')} />}
            </FormField>

            <div className="space-y-2">
              <div className="flex flex-wrap items-center gap-2">
                <label htmlFor="body_markdown" className="mr-auto text-sm font-semibold">
                  Isi (Markdown)
                </label>
                <span className="mr-2 text-xs text-text-secondary tabular-nums">
                  {data.body_markdown.length.toLocaleString('id-ID')}/{definition.body_max_chars.toLocaleString('id-ID')}
                </span>
                <div role="group" aria-label="Tampilan isi" className="flex gap-1 rounded-full border border-border bg-surface-alt p-1">
                  {(
                    [
                      ['write', 'Tulis', () => setTab('write')],
                      ['preview', 'Pratinjau', preview],
                    ] as const
                  ).map(([value, label, select]) => (
                    <button
                      key={value}
                      type="button"
                      aria-pressed={mode === value}
                      onClick={select}
                      className="min-h-9 rounded-full px-4 text-xs font-semibold text-text-secondary aria-pressed:bg-card aria-pressed:text-text aria-pressed:shadow-card md:min-h-7"
                    >
                      {label}
                    </button>
                  ))}
                </div>
              </div>

              {mode === 'write' ? (
                <MarkdownEditor
                  id="body_markdown"
                  value={data.body_markdown}
                  error={errors.body_markdown}
                  maxLength={definition.body_max_chars}
                  showCount={false}
                  onChange={(value) => form.setData('body_markdown', value)}
                />
              ) : (
                <div aria-live="polite" className="rounded-xl border border-border p-6">
                  {previewing ? <p className="text-sm text-text-secondary">Memuat pratinjau...</p> : null}
                  {!previewing && previewError ? <p className="text-sm text-destructive">{previewError}</p> : null}
                  {!previewing && previewHtml !== null ? (
                    <div className={ARTICLE_PROSE_CLASS} dangerouslySetInnerHTML={{ __html: previewHtml }} />
                  ) : null}
                </div>
              )}

              {errors.body_markdown ? (
                <p id="body_markdown-error" className="text-sm text-destructive">
                  {errors.body_markdown}
                </p>
              ) : null}
            </div>
          </div>

          <div className="min-w-0 divide-y divide-border border-t border-border lg:border-t-0">
            <section aria-labelledby="terbit-judul" className="space-y-3 py-6 lg:pt-0">
              <h2 id="terbit-judul" className="text-sm font-bold">
                Penerbitan
              </h2>
              <FormField id="status" label="Status" error={errors.status}>
                {(control) => (
                  <NativeSelect {...control} value={data.status} onChange={text('status')}>
                    {definition.statuses.map((option) => (
                      <option key={option.value} value={option.value}>
                        {option.label}
                      </option>
                    ))}
                  </NativeSelect>
                )}
              </FormField>

              <FormField
                id="published_at"
                label="Tanggal terbit (WIB)"
                hint="Kosongkan untuk terbit langsung saat status Terbit."
                error={errors.published_at}
              >
                {(control) => (
                  <Input {...control} type="datetime-local" value={data.published_at} onChange={text('published_at')} />
                )}
              </FormField>
            </section>

            <section aria-labelledby="lonceng-judul" className="space-y-3 py-6">
              <h2 id="lonceng-judul" className="text-sm font-bold">
                Tampilan di lonceng
              </h2>
              <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
                <p className="border-b border-border px-4 py-2 text-sm font-bold">Notifikasi</p>
                <div className="flex gap-2 p-4">
                  <span className="mt-1.5 size-2 shrink-0 rounded-full bg-primary" aria-hidden="true" />
                  <div className="min-w-0">
                    <p className="text-sm font-semibold break-words">{data.title.trim() || 'Judul pengumuman'}</p>
                    <p className="mt-1 line-clamp-2 text-xs break-words text-text-secondary">
                      {plainText(data.body_markdown) || 'Isi pengumuman tampil di sini.'}
                    </p>
                    <p className="mt-1 text-xs text-text-secondary">{dateLabel(data.published_at)}</p>
                  </div>
                </div>
              </div>
            </section>
          </div>
        </div>

        <StickySaveBar
          statusText={statusText}
          hasErrors={errorCount > 0}
          isDirty={form.isDirty && !isCreate}
          processing={form.processing}
          cancelHref="/admin/pengumuman"
          submitLabel={isCreate ? 'Buat pengumuman' : 'Simpan perubahan'}
        />
      </form>
    </>
  );
}
