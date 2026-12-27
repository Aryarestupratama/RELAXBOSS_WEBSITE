import { useEffect, useState, type FormEvent, type ReactNode } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { Check, TriangleAlert } from 'lucide-react';
import AssessmentOptionsEditor from '@/Components/shared/AssessmentOptionsEditor';
import AssessmentQuestionsEditor from '@/Components/shared/AssessmentQuestionsEditor';
import AssessmentRulesEditor from '@/Components/shared/AssessmentRulesEditor';
import FormField from '@/Components/shared/FormField';
import PageHeader from '@/Components/shared/PageHeader';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Switch } from '@/Components/ui/switch';
import { Textarea } from '@/Components/ui/textarea';
import {
  analyzeCoverage,
  scoreRange,
  subScalesOf,
  toNumberOrEmpty,
  type AssessmentFormData,
  type AssessmentFormValues,
  type FormErrors,
} from '@/lib/adminAssessment';
import { SOFT_PILL } from '@/lib/adminTable';
import { cn } from '@/lib/utils';

type AssessmentFormProps = {
  definition: AssessmentFormData;
};

const SECTIONS = [
  { id: 'sec-info', label: 'Info Asesmen' },
  { id: 'sec-options', label: 'Skala jawaban' },
  { id: 'sec-questions', label: 'Butir' },
  { id: 'sec-rules', label: 'Aturan skor' },
  { id: 'sec-source', label: 'Sumber dan validasi' },
];

const SOURCE_FIELDS = ['source_reference', 'creator_name', 'creator_institution', 'validator_name', 'validator_credential', 'validated_at'];

/** Bagian pemilik sebuah kunci galat server. */
function sectionOf(key: string): string {
  if (key.startsWith('options') || key === 'score_multiplier') return 'sec-options';
  if (key.startsWith('questions')) return 'sec-questions';
  if (key.startsWith('rules')) return 'sec-rules';
  return SOURCE_FIELDS.includes(key) ? 'sec-source' : 'sec-info';
}

type SectionStatus = 'error' | 'done' | 'empty';

const STATUS_LABEL: Record<SectionStatus, string> = { error: 'Perlu perbaikan', done: 'Lengkap', empty: 'Belum lengkap' };

function StatusMark({ status }: { status: SectionStatus }) {
  return (
    <span className="grid size-4 place-items-center">
      {status === 'done' ? <Check className="size-4 text-success" aria-hidden="true" /> : null}
      {status === 'error' ? <span className="text-sm font-bold text-destructive" aria-hidden="true">!</span> : null}
      {status === 'empty' ? <span className="size-1.5 rounded-full border border-text-secondary" aria-hidden="true" /> : null}
      <span className="sr-only">{STATUS_LABEL[status]}</span>
    </span>
  );
}

type SectionProps = { id: string; title: string; intro: string; aside?: ReactNode; children: ReactNode };

/** Bagian datar dipisah garis, tanpa kartu. */
function Section({ id, title, intro, aside, children }: SectionProps) {
  return (
    <section id={id} aria-labelledby={`${id}-title`} className="scroll-mt-20 space-y-4 py-6 first:pt-0">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="min-w-0 flex-1">
          <h2 id={`${id}-title`} className="text-h3 leading-snug font-bold tracking-tight">
            {title}
          </h2>
          <p className="text-xs text-text-secondary">{intro}</p>
        </div>
        {aside}
      </div>
      {children}
    </section>
  );
}

/**
 * SCR-020: formulir Instrumen (API-017 membuat, API-018 mengubah). Admin hanya mengelola definisi Instrumen,
 * tidak pernah melihat jawaban atau hasil pengguna (RULE-042).
 */
export default function AssessmentForm({ definition }: AssessmentFormProps) {
  const form = useForm<AssessmentFormValues>(definition.values);
  const errors = form.errors as FormErrors;
  const errorCount = Object.keys(errors).length;
  const isCreate = definition.mode === 'create';
  const { data } = form;

  // Galat validasi: fokus pindah ke kolom pertama yang salah (Design bagian 5).
  useEffect(() => {
    if (errorCount > 0) {
      document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
    }
  }, [errors, errorCount]);

  const subScales = subScalesOf(data.questions);
  const ranges = Object.fromEntries(
    subScales.map((name) => [name, scoreRange(data.questions, data.options, data.score_multiplier, name)]),
  );

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();

    if (isCreate) {
      form.post('/admin/asesmen');
    } else {
      form.put(`/admin/asesmen/${definition.id}`);
    }
  };

  const text = (field: keyof AssessmentFormValues) => (event: { target: { value: string } }) =>
    form.setData(field, event.target.value as never);

  const [current, setCurrent] = useState('sec-info');

  const errorSections = new Set(Object.keys(errors).map(sectionOf));
  const complete: Record<string, boolean> = {
    'sec-info': [data.name, data.slug, data.description, String(data.estimated_minutes)].every((value) => value.trim() !== ''),
    'sec-options': data.options.length >= 2 && data.options.every((option) => option.value !== '' && option.label.trim() !== ''),
    'sec-questions':
      data.questions.length > 0 && data.questions.every((question) => question.text.trim() !== '' && question.sub_scale.trim() !== ''),
    'sec-rules':
      subScales.length > 0 &&
      data.rules.every((rule) => rule.interpretation.trim() !== '') &&
      subScales.every((name) => {
        const range = ranges[name];
        return range !== null && analyzeCoverage(data.rules.filter((rule) => rule.sub_scale === name), range).complete;
      }),
    'sec-source': data.source_reference.trim() !== '',
  };
  const statusOf = (id: string): SectionStatus => (errorSections.has(id) ? 'error' : complete[id] ? 'done' : 'empty');

  const errorLabels = SECTIONS.filter((section) => errorSections.has(section.id)).map((section) => section.label);
  const statusText = form.processing
    ? 'Menyimpan...'
    : errorCount > 0
      ? `Periksa kembali kesalahan pada ${errorLabels.join(', ')} sebelum menyimpan.`
      : form.isDirty
        ? 'Ada perubahan belum disimpan'
        : isCreate
          ? 'Lengkapi semua bagian sebelum menyimpan Instrumen baru.'
          : 'Belum ada perubahan.';

  const jumpTo = (id: string) => {
    setCurrent(id);
    document.getElementById(id)?.scrollIntoView();
  };

  return (
    <>
      <PageHeader
        back={{ href: '/admin/asesmen', label: isCreate ? 'Daftar Asesmen' : 'Semua Asesmen' }}
        title={
          isCreate ? (
            'Asesmen baru'
          ) : (
            <span className="flex flex-wrap items-center gap-2">
              Ubah Asesmen
              <Badge variant={definition.values.is_active ? 'mint' : 'secondary'}>
                {definition.values.is_active ? 'Aktif' : 'Nonaktif'}
              </Badge>
            </span>
          )
        }
        description={
          isCreate
            ? 'Susun info dasar, skala jawaban, butir pertanyaan, dan aturan skor.'
            : `${definition.values.name} · ${definition.values.questions.length} butir · ${definition.values.rules.length} aturan skor`
        }
      />

      {definition.has_attempts ? (
        <div data-load role="note" className="mb-6 flex items-start gap-3 rounded-xl bg-soft-peach px-4 py-3 text-sm">
          <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
          <p>
            Instrumen ini sudah dikerjakan {definition.attempts} kali. Mengubah skala jawaban, pengali, butir, atau aturan skor dapat
            memengaruhi perbandingan hasil sebelumnya.
          </p>
        </div>
      ) : null}

      <form data-load onSubmit={submit} noValidate>
        <div className="grid gap-6 lg:grid-cols-[13rem_minmax(0,1fr)] lg:items-start lg:gap-10">
          <nav aria-label="Bagian formulir" className="hidden lg:sticky lg:top-22 lg:block">
            <ul>
              {SECTIONS.map(({ id, label }) => (
                <li key={id}>
                  <a
                    href={`#${id}`}
                    onClick={() => setCurrent(id)}
                    aria-current={current === id ? 'location' : undefined}
                    className="flex min-h-9 items-center justify-between gap-2 rounded-lg px-3 text-sm font-medium text-text-secondary transition-colors hover:text-nav-hover aria-[current=location]:bg-surface-alt aria-[current=location]:font-bold aria-[current=location]:text-text"
                  >
                    {label}
                    <StatusMark status={statusOf(id)} />
                  </a>
                </li>
              ))}
            </ul>
          </nav>

          <div className="lg:hidden">
            <label htmlFor="lompat" className="mb-1.5 block text-xs font-semibold">
              Lompat ke bagian
            </label>
            <NativeSelect id="lompat" value={current} onChange={(event) => jumpTo(event.target.value)}>
              {SECTIONS.map(({ id, label }) => (
                <option key={id} value={id}>
                  {label} ({STATUS_LABEL[statusOf(id)]})
                </option>
              ))}
            </NativeSelect>
          </div>

          <div className="min-w-0 divide-y divide-border">
          <Section
            id="sec-info"
            title="Info Asesmen"
            intro="Identitas instrumen yang tampil di daftar dan halaman pengenalan."
            aside={
              <label htmlFor="is_active" className="flex min-h-11 cursor-pointer items-center gap-2 text-sm font-medium">
                <Switch
                  id="is_active"
                  checked={data.is_active}
                  onCheckedChange={(checked) => form.setData('is_active', checked)}
                  aria-invalid={Boolean(errors.is_active)}
                />
                Aktif
              </label>
            }
          >
            {errors.is_active ? <p className="text-sm text-destructive">{errors.is_active}</p> : null}

            <div className="grid gap-4 sm:grid-cols-2 sm:items-start">
              <FormField id="name" label="Nama resmi" error={errors.name}>
              {(control) => <Input {...control} maxLength={150} value={data.name} onChange={text('name')} />}
            </FormField>

              {isCreate ? (
                <FormField
                id="slug"
                label="Slug"
                hint="Huruf kecil, angka, dan tanda hubung. Dipakai di alamat halaman dan tidak bisa diubah setelah dibuat."
                error={errors.slug}
              >
                {(control) => <Input {...control} maxLength={80} value={data.slug} onChange={text('slug')} />}
              </FormField>
              ) : (
                <FormField id="slug" label="Slug (hanya baca)" hint="Slug tidak dapat diubah setelah instrumen dibuat">
                  {(control) => <Input {...control} readOnly className="bg-surface-alt" value={data.slug} />}
                </FormField>
              )}

              <FormField
              id="display_name"
              label="Nama ramah (opsional)"
              hint="Nama yang dilihat pengguna. Bila kosong, nama resmi yang dipakai."
              error={errors.display_name}
            >
              {(control) => (
                <Input {...control} maxLength={150} value={data.display_name} onChange={text('display_name')} />
              )}
            </FormField>

              <FormField id="estimated_minutes" label="Perkiraan durasi (menit)" error={errors.estimated_minutes}>
                {(control) => (
                  <Input
                    {...control}
                    type="number"
                    inputMode="numeric"
                    min={1}
                    value={data.estimated_minutes}
                    onChange={(event) => form.setData('estimated_minutes', toNumberOrEmpty(event.target.value))}
                  />
                )}
              </FormField>

              <FormField
                id="sort_order"
                label="Urutan tampil"
                hint="Angka kecil tampil lebih dulu."
                error={errors.sort_order}
              >
                {(control) => (
                  <Input
                    {...control}
                    type="number"
                    inputMode="numeric"
                    min={0}
                    value={data.sort_order}
                    onChange={(event) => form.setData('sort_order', toNumberOrEmpty(event.target.value))}
                  />
                )}
              </FormField>
            </div>

            <FormField id="description" label="Deskripsi" hint="Ditampilkan di kartu ringkasan dan halaman detail asesmen." error={errors.description}>
              {(control) => (
                <Textarea {...control} maxLength={2000} value={data.description} onChange={text('description')} />
              )}
            </FormField>

            <FormField id="instructions" label="Petunjuk pengerjaan (opsional)" error={errors.instructions}>
              {(control) => (
                <Textarea {...control} maxLength={2000} value={data.instructions} onChange={text('instructions')} />
              )}
            </FormField>
          </Section>

          <Section
            id="sec-options"
            title="Skala jawaban"
            intro="Pilihan jawaban yang berlaku untuk semua butir pada instrumen ini."
            aside={
              <label htmlFor="score_multiplier" className="flex items-center gap-2 text-sm font-medium">
                Pengali skor
                <Input
                  id="score_multiplier"
                  type="number"
                  inputMode="decimal"
                  step="0.01"
                  min={0.01}
                  max={99.99}
                  className="w-20 text-right"
                  aria-invalid={Boolean(errors.score_multiplier)}
                  value={data.score_multiplier}
                  onChange={text('score_multiplier')}
                />
              </label>
            }
          >
            {errors.score_multiplier ? <p className="text-sm text-destructive">{errors.score_multiplier}</p> : null}

            <AssessmentOptionsEditor
              options={data.options}
              maxOptions={definition.limits.max_options}
              errors={errors}
              onChange={(options) => form.setData('options', options)}
            />
          </Section>

          <Section
            id="sec-questions"
            title={data.questions.length > 0 ? `Butir (${data.questions.length})` : 'Butir'}
            intro="Urutan butir menentukan tampilan saat pengguna mengisi asesmen."
          >
            <AssessmentQuestionsEditor
              questions={data.questions}
              subScales={subScales}
              maxQuestions={definition.limits.max_questions}
              errors={errors}
              onChange={(questions) => form.setData('questions', questions)}
            />
          </Section>

          <Section
            id="sec-rules"
            title={data.rules.length > 0 ? `Aturan skor (${data.rules.length})` : 'Aturan skor'}
            intro="Interpretasi hasil per subskala. Rentang bersifat inklusif, tanpa celah atau tumpang tindih."
          >
            <AssessmentRulesEditor
              rules={data.rules}
              subScales={subScales}
              ranges={ranges}
              severityLevels={definition.severity_levels}
              maxRules={definition.limits.max_rules}
              errors={errors}
              onChange={(rules) => form.setData('rules', rules)}
            />
          </Section>

          <Section
            id="sec-source"
            title="Sumber dan validasi"
            intro="Isi hanya yang sudah terkonfirmasi. Status tervalidasi tampil bila tanggal validasi terisi."
          >
            <div className="grid gap-4 sm:grid-cols-2 sm:items-start">
              <FormField id="source_reference" label="Sumber dan izin (opsional)" error={errors.source_reference}>
              {(control) => (
                <Input {...control} maxLength={255} value={data.source_reference} onChange={text('source_reference')} />
              )}
            </FormField>

              <FormField id="creator_name" label="Nama pembuat (opsional)" error={errors.creator_name}>
                {(control) => (
                  <Input {...control} maxLength={150} value={data.creator_name} onChange={text('creator_name')} />
                )}
              </FormField>

              <FormField id="creator_institution" label="Institusi pembuat (opsional)" error={errors.creator_institution}>
                {(control) => (
                  <Input
                    {...control}
                    maxLength={150}
                    value={data.creator_institution}
                    onChange={text('creator_institution')}
                  />
                )}
              </FormField>

              <FormField id="validator_name" label="Nama validator (opsional)" error={errors.validator_name}>
                {(control) => (
                  <Input {...control} maxLength={150} value={data.validator_name} onChange={text('validator_name')} />
                )}
              </FormField>

              <FormField
                id="validator_credential"
                label="Kredensial validator (opsional)"
                error={errors.validator_credential}
              >
                {(control) => (
                  <Input
                    {...control}
                    maxLength={150}
                    value={data.validator_credential}
                    onChange={text('validator_credential')}
                  />
                )}
              </FormField>

              <FormField id="validated_at" label="Tanggal validasi (opsional)" error={errors.validated_at}>
              {(control) => <Input {...control} type="date" value={data.validated_at} onChange={text('validated_at')} />}
            </FormField>
            </div>
          </Section>
          </div>
        </div>

        {/* border-image melebarkan latar bar selebar layar tanpa gulir samping. */}
        <div className="sticky bottom-0 z-30 flex flex-wrap items-center justify-between gap-3 py-3 [border-image:linear-gradient(var(--border)_1px,var(--card)_1px)_fill_0//0_100vmax]">
          <p aria-live="polite" className={cn('flex items-center gap-2 text-xs', errorCount > 0 ? 'text-destructive' : 'text-text-secondary')}>
            {form.isDirty && errorCount === 0 ? <span className="size-1.5 rounded-full bg-warning" aria-hidden="true" /> : null}
            {statusText}
          </p>
          <div className="ml-auto flex gap-2">
            <Button asChild variant="outline" className={SOFT_PILL}>
              <Link href="/admin/asesmen">Batal</Link>
            </Button>
            <Button type="submit" disabled={form.processing} className="min-h-11 rounded-full! px-5 py-1.5 text-sm md:min-h-9">
              {isCreate ? 'Buat Asesmen' : 'Simpan perubahan'}
            </Button>
          </div>
        </div>
      </form>
    </>
  );
}
