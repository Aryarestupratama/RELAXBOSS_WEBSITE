import { usePage } from '@inertiajs/react';
import { CRISIS_DUMMY_LABEL, CRISIS_NO_CONTACTS, telHref, type CrisisContact } from '@/lib/crisis';

/**
 * Kartu bantuan di dalam obrolan (SCR-017). Kontak pertama yang bernomor telepon dari prop bersama `crisisContacts`
 * (config `crisis_contacts`, tidak pernah ditulis di sini). Tidak bisa ditutup.
 */
export default function CrisisCard() {
  const { crisisContacts = [] } = usePage<{ crisisContacts?: CrisisContact[] }>().props;
  const contact = crisisContacts.find((item) => item.phone);

  return (
    <div data-no-motion role="alert" className="rounded-2xl bg-soft-peach p-5 text-text md:p-7">
      <p className="text-base font-bold">Kamu nggak harus hadapi ini sendirian.</p>
      {contact ? (
        <p className="mt-1">
          {contact.name.replace(/\s*\(.*\)$/, '')} · {contact.phone}
        </p>
      ) : (
        <p className="mt-1">{CRISIS_NO_CONTACTS}</p>
      )}
      {contact?.dummy ? <p className="mt-1 text-xs">{CRISIS_DUMMY_LABEL}</p> : null}
      <div className="mt-4 flex flex-wrap items-center gap-4">
        {contact?.phone ? (
          <a href={telHref(contact.phone)} className="inline-flex min-h-11 items-center rounded-full bg-primary px-6 text-sm font-semibold text-on-primary hover:bg-nav-hover">
            Telepon sekarang
          </a>
        ) : null}
        {/* <a> biasa: Konsultasi adalah halaman Blade */}
        <a href="/konsultasi" className="inline-flex min-h-11 items-center text-sm font-semibold underline underline-offset-4">
          Lihat kontak lain
        </a>
      </div>
      <p className="mt-4 text-sm text-text-secondary">Kalau bisa, minta seseorang menemanimu.</p>
    </div>
  );
}
