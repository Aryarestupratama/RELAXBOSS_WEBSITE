import { useEffect, useState, type FormEvent, type ReactNode } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ExternalLink } from 'lucide-react';
import FormField from '@/Components/shared/FormField';
import MarkdownEditor from '@/Components/shared/MarkdownEditor';
import PageHeader from '@/Components/shared/PageHeader';
import StickySaveBar from '@/Components/shared/StickySaveBar';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import { postJson } from '@/lib/http';
import {
  ARTICLE_PROSE_CLASS,
  type ArticleFormData,
  type ArticleFormValues,
  type FormErrors,
} from '@/lib/adminArticle';
import { SOFT_PILL } from '@/lib/adminTable';
import { cn } from '@/lib/utils';

type ArticleFormProps = {
  definition: ArticleFormData;
};

function Panel({ title, aside, children }: { title: string; aside?: ReactNode; children?: ReactNode }) {
  return (
    <section aria-label={title} className="space-y-3 py-6 first:pt-0">
      <div className="flex items-center justify-between gap-3">
        <h2 className="text-sm font-bold">{title}</h2>
        {aside}
      </div>
      {children}
    </section>
  );
}

/** SCR-026: formulir artikel (API-022 membuat, API-023 mengubah, API-024 pratinjau). Konten publik tanpa data pengguna. */
export default function ArticleForm({ definition }: ArticleFormProps) {
  const form = useForm<ArticleFormValues>(definition.values);
  const errors = form.errors as FormErrors;
  const errorCount = Object.keys(errors).length;
  const isCreate = definition.mode === 'create';
  const { data } = form;

  const [previewHtml, setPreviewHtml] = useState<string | null>(null);
  const [previewError, setPreviewError] = useState<string | null>(null);
  const [previewing, setPreviewing] = useState(false);
  const [tab, setTab] = useState<'write' | 'preview'>('write');
  const [seoOpen, setSeoOpen] = useState(false);

  // Galat harus terlihat: kembali ke tab Tulis atau buka panel SEO.
  const mode = errors.body_markdown ? 'write' : tab;
  const showSeo = seoOpen || Boolean(errors.meta_title || errors.meta_description);

  // Galat validasi: fokus pindah ke kolom pertama yang salah (Design bagian 5).
  useEffect(() => {
    if (errorCount > 0) {
      document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
    }
  }, [errors, errorCount]);

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();

    if (isCreate) {
      form.post('/admin/artikel');
    } else {
      form.put(`/admin/artikel/${definition.id}`);
    }
  };

  const text = (field: keyof ArticleFormValues) => (event: { target: { value: string } }) =>
    form.setData(field, event.target.value);

  const preview = async () => {
    setTab('preview');
    setPreviewing(true);
    setPreviewError(null);

    const result = await postJson<{ html: string }>('/admin/artikel/pratinjau', { body_markdown: data.body_markdown });

    if (result.ok) {
      setPreviewHtml(result.data.html);
    } else {
      setPreviewHtml(null);
      setPreviewError(result.status === 422 ? 'Isi artikel masih kosong atau terlalu panjang.' : result.message);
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
          ? 'Isi semua bagian, lalu buat artikel.'
          : 'Belum ada perubahan.';

  return (
    <>
      {isCreate ? (
        <div data-load className="mb-8 flex flex-wrap items-center justify-between gap-2 border-b border-border pb-4">
          <h1 className="sr-only">Artikel baru</h1>
          <Link href="/admin/artikel" className="inline-flex min-h-9 items-center gap-2 text-sm font-medium text-text-secondary hover:text-nav-hover">
            <ArrowLeft className="size-4" aria-hidden="true" />
            Semua Artikel
          </Link>
          <p className="text-xs text-text-secondary">Artikel baru{mode === 'preview' ? ' · Mode pratinjau' : ''}</p>
        </div>
      ) : (
        <PageHeader
          back={{ href: '/admin/artikel', label: 'Semua artikel' }}
          title="Ubah artikel"
          actions={
            definition.public_url ? (
              <Button asChild variant="outline" className={SOFT_PILL}>
                <a href={definition.public_url} target="_blank" rel="noopener">
                  Lihat di halaman Publik (tab baru)
                  <ExternalLink className="size-4!" aria-hidden="true" />
                </a>
              </Button>
            ) : undefined
          }
        />
      )}

      {definition.is_demo ? (
        <p data-load role="note" className="mb-8 rounded-r-lg border-l-4 border-warning bg-soft-peach/50 px-4 py-2.5 text-sm">
          Ini artikel contoh (slug berawalan demo-), jadi tidak tampil dan tidak boleh terbit di produksi.
        </p>
      ) : null}

      <form data-load onSubmit={submit} noValidate>
        <div className="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start lg:gap-16">
          <div className="min-w-0 space-y-6">
            <div>
              <label htmlFor="title" className="sr-only">
                Judul
              </label>
              <textarea
                id="title"
                rows={1}
                maxLength={150}
                placeholder="Judul artikel"
                aria-invalid={Boolean(errors.title)}
                aria-describedby={errors.title ? 'title-error' : undefined}
                className="field-sizing-content w-full resize-none border-b border-border pb-2 text-h1 leading-tight font-bold tracking-tight placeholder:text-text-muted aria-invalid:border-destructive"
                value={data.title}
                onChange={(event) => form.setData('title', event.target.value.replace(/\n/g, ' '))}
              />
              {errors.title ? (
                <p id="title-error" className="mt-1 text-sm text-destructive">
                  {errors.title}
                </p>
              ) : null}
            </div>

            <div>
              <div className="mb-1.5 flex justify-between gap-3">
                <label htmlFor="excerpt" className="text-sm font-semibold">
                  Ringkasan
                </label>
                <span className="text-xs text-text-secondary tabular-nums">{data.excerpt.length} / 300 karakter</span>
              </div>
              <Textarea
                id="excerpt"
                maxLength={300}
                className="min-h-16! text-sm!"
                aria-invalid={Boolean(errors.excerpt)}
                aria-describedby={errors.excerpt ? 'excerpt-error' : undefined}
                value={data.excerpt}
                onChange={text('excerpt')}
              />
              {errors.excerpt ? (
                <p id="excerpt-error" className="mt-1 text-sm text-destructive">
                  {errors.excerpt}
                </p>
              ) : null}
            </div>

            <div className="space-y-2">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <label htmlFor="body_markdown" className="text-sm font-semibold">
                  Isi (Markdown)
                </label>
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
              ) : (
                <p className="text-xs text-text-secondary">Gunakan ## untuk subjudul. HTML mentah dibuang saat ditampilkan.</p>
              )}
            </div>
          </div>

          <div className="min-w-0 divide-y divide-border">
            <Panel title="Penerbitan">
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
                hint="Kosong berarti terbit saat disimpan; tanggal mendatang menjadwalkan."
                error={errors.published_at}
              >
                {(control) => (
                  <Input {...control} type="datetime-local" value={data.published_at} onChange={text('published_at')} />
                )}
              </FormField>
            </Panel>

            <Panel title="Info">
              {isCreate ? (
                <FormField
                id="slug"
                label="Slug"
                hint="Huruf kecil, angka, dan tanda hubung. Dipakai di alamat halaman dan tidak bisa diubah setelah dibuat."
                error={errors.slug}
              >
                {(control) => <Input {...control} maxLength={120} value={data.slug} onChange={text('slug')} />}
              </FormField>
              ) : (
                <FormField id="slug" label="Slug (hanya baca)" hint="Slug tidak dapat diubah setelah artikel dibuat.">
                  {(control) => <Input {...control} readOnly className="bg-surface-alt" value={data.slug} />}
                </FormField>
              )}

              <FormField id="category" label="Kategori" error={errors.category}>
                {(control) => (
                  <NativeSelect {...control} value={data.category} onChange={text('category')}>
                    {definition.categories.map((category) => (
                      <option key={category.value} value={category.value}>
                        {category.label}
                      </option>
                    ))}
                  </NativeSelect>
                )}
              </FormField>

              <FormField id="author_name" label="Nama penulis" error={errors.author_name}>
                {(control) => (
                  <Input {...control} maxLength={100} value={data.author_name} onChange={text('author_name')} />
                )}
              </FormField>

              <FormField
              id="related_assessment_slug"
              label="Asesmen terkait (opsional)"
              hint="Tampil sebagai tautan di bawah artikel, hanya bila Asesmennya aktif dan boleh tampil Publik."
              error={errors.related_assessment_slug}
            >
              {(control) => (
                <NativeSelect
                  {...control}
                  value={data.related_assessment_slug}
                  onChange={text('related_assessment_slug')}
                >
                  <option value="">Tidak ada</option>
                  {definition.assessments.map((assessment) => (
                    <option key={assessment.slug} value={assessment.slug}>
                      {assessment.name}
                    </option>
                  ))}
                </NativeSelect>
              )}
            </FormField>
            </Panel>

            <Panel
              title="SEO"
              aside={
                <button
                  type="button"
                  aria-expanded={showSeo}
                  onClick={() => setSeoOpen(!showSeo)}
                  className="min-h-9 px-1 text-xs text-text-secondary hover:text-nav-hover"
                >
                  {showSeo ? 'Tutup' : 'Buka'}
                </button>
              }
            >
              {showSeo ? (
                <>
                  <FormField
              id="meta_title"
              label="Judul SEO"
              hint={`Maksimal 60 karakter. ${data.meta_title.length}/60.`}
              error={errors.meta_title}
            >
              {(control) => <Input {...control} maxLength={60} value={data.meta_title} onChange={text('meta_title')} />}
            </FormField>

                  <FormField
              id="meta_description"
              label="Deskripsi SEO"
              hint={`Maksimal 160 karakter. ${data.meta_description.length}/160.`}
              error={errors.meta_description}
            >
              {(control) => (
                <Textarea
                  {...control}
                  maxLength={160}
                  value={data.meta_description}
                  onChange={text('meta_description')}
                />
              )}
            </FormField>

                  <div className="rounded-lg border border-border bg-surface-alt p-2 text-xs">
                    <p className="text-text-secondary">Pratinjau hasil pencarian</p>
                    <p className="mt-1 truncate text-success">/artikel/{data.slug}</p>
                    <p className="mt-1 text-sm font-semibold">{data.meta_title || data.title || 'Judul artikel'}</p>
                    <p className="mt-1 text-text-secondary">{data.meta_description || data.excerpt}</p>
                  </div>
                </>
              ) : null}
            </Panel>
          </div>
        </div>

        <StickySaveBar
          statusText={statusText}
          hasErrors={errorCount > 0}
          isDirty={form.isDirty && !isCreate}
          processing={form.processing}
          cancelHref="/admin/artikel"
          submitLabel={isCreate ? 'Buat artikel' : 'Simpan perubahan'}
        />
      </form>
    </>
  );
}
