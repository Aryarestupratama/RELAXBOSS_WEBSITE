import { Link } from '@inertiajs/react';
import AppShell from '@/Layouts/AppShell';

type AssessmentCard = {
  slug: string;
  name: string;
  headline: string | null;
  estimated_minutes: number;
  question_count: number;
};

type IndexProps = {
  assessments: AssessmentCard[];
};

/** Warna kartu bergiliran; teks di atasnya `--text` (RULE-052). */
const TONES = ['bg-mood-2/35', 'bg-soft-lavender/70', 'bg-mood-4/30', 'bg-mood-3/25'];

const PILL =
  'inline-flex min-h-12 shrink-0 items-center justify-center rounded-full bg-primary font-semibold text-on-primary transition-colors hover:bg-nav-hover';
const TEXT_LINK = 'inline-flex min-h-11 items-center font-semibold text-text underline underline-offset-4 hover:text-nav-hover';

/** SCR-012 */
export default function Index({ assessments }: IndexProps) {
  const empty = assessments.length === 0;

  return (
    <AppShell title="Asesmen" wide staggered>
      <div className="mx-auto max-w-[57rem] md:pt-10">
        <header data-load>
          <h1 className="text-[2.25rem] leading-tight font-extrabold tracking-tight md:text-[3.125rem]">Lagi ngerasain yang mana?</h1>
          {empty ? null : (
            <div className="mt-3 flex flex-col items-start gap-1 md:flex-row md:items-center md:justify-between md:gap-6">
              <p className="text-base leading-relaxed text-text-secondary md:text-xl">
                Jawab sesuai dua minggu terakhirmu. Nggak ada jawaban benar atau salah.
              </p>
              <Link href="/app/riwayat" className={`${TEXT_LINK} shrink-0`}>
                Riwayat asesmen
              </Link>
            </div>
          )}
        </header>

        {empty ? (
          <section data-load className="flex flex-col items-center pt-14 text-center md:pt-24" aria-labelledby="judul-kosong">
            <img src="/images/mood/blob-tidur.webp" width={512} height={496} alt="" className="h-auto w-35 md:w-50" />
            <h2 id="judul-kosong" className="mt-8 text-2xl leading-tight font-extrabold tracking-tight md:text-[2.375rem]">
              Asesmennya lagi disiapkan.
            </h2>
            <p className="mt-3 text-text-secondary md:text-lg">Sementara itu, kamu bisa catat dulu perasaanmu hari ini.</p>
            <Link href="/app/mood" className={`${PILL} mt-8 px-8 shadow-lift`}>
              Catat perasaan
            </Link>
            <Link href="/dashboard" className={`${TEXT_LINK} mt-2`}>
              Kembali ke beranda
            </Link>
          </section>
        ) : (
          <>
            <ul className="mt-5 flex flex-col gap-4 md:mt-11 md:gap-6">
              {assessments.map((item, index) => (
                <li
                  key={item.slug}
                  data-load
                  className={`flex flex-col items-start gap-6 rounded-3xl p-6 md:flex-row md:items-center md:justify-between md:p-10 ${TONES[index % TONES.length]}`}
                >
                  <div className="min-w-0">
                    {item.headline ? <p className="text-[0.8125rem] font-semibold text-text-secondary md:text-sm">{item.name}</p> : null}
                    <h2 className="mt-2 text-[1.375rem]! leading-snug font-extrabold! tracking-tight md:text-[1.75rem]!">
                      {item.headline ?? item.name}
                    </h2>
                    <p className="mt-2 text-sm text-text-secondary md:mt-3 md:text-base">
                      {item.question_count} pertanyaan · sekitar {item.estimated_minutes} menit
                    </p>
                  </div>
                  <Link href={`/app/asesmen/${item.slug}`} className={`${PILL} px-6 md:px-7`} aria-label={`Lihat asesmen ${item.name}`}>
                    Lihat asesmen
                  </Link>
                </li>
              ))}
            </ul>
            <p className="mt-8 text-sm text-text-secondary md:mt-12">Hasilnya gambaran awal, bukan diagnosis.</p>
          </>
        )}
      </div>
    </AppShell>
  );
}
